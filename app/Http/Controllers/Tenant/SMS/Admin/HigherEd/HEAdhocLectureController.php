<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\Batch;
use App\Models\HigherEd\HEAdhocLecture;
use App\Models\HigherEd\HESection;
use App\Models\HigherEd\Program;
use App\Models\PayrollAdjustment;
use App\Models\StaffContract;
use App\Models\Subject;
use App\Models\User;
use App\Models\WeekModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HEAdhocLectureController extends Controller
{
    public function index(Request $request)
    {
        $teachers  = User::where('user_type', 2)->where('is_delete', 0)->where('status', 1)->orderBy('name')->get(['id', 'name', 'last_name']);
        $programs  = Program::where('is_delete', 0)->orderBy('name')->get();
        $batches   = Batch::orderBy('name')->get(['id', 'name', 'program_id']);
        $sections  = HESection::where('is_delete', 0)
            ->with(['programLevel:id,name', 'batch:id,name'])
            ->orderBy('program_id')
            ->orderBy('batch_id')
            ->orderBy('program_level_id')
            ->orderBy('name')
            ->get(['id', 'name', 'program_id', 'program_level_id', 'batch_id']);
        $subjects  = Subject::where('is_delete', 0)->orderBy('name')->get(['id', 'name', 'program_id', 'program_level_id']);

        $lectures = HEAdhocLecture::with(['teacher', 'subject', 'sections'])
            ->when($request->teacher_id, fn ($q) => $q->where('teacher_id', $request->teacher_id))
            ->when($request->status,     fn ($q) => $q->where('status', $request->status))
            ->when($request->date_from,  fn ($q) => $q->where('date', '>=', $request->date_from))
            ->when($request->date_to,    fn ($q) => $q->where('date', '<=', $request->date_to))
            ->orderByDesc('date')
            ->orderBy('start_time')
            ->paginate(25);

        return view('tenant.sms.admin.higher_ed.timetable.adhoc', compact(
            'teachers', 'programs', 'batches', 'sections', 'subjects', 'lectures'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date'          => 'required|date',
            'start_time'    => 'required|date_format:H:i',
            'end_time'      => 'required|date_format:H:i|after:start_time',
            'subject_id'    => 'required|exists:subjects,id',
            'teacher_id'    => 'required|exists:users,id',
            'room_number'   => 'nullable|string|max:80',
            'lecture_type'  => 'required|in:lecture,tutorial,lab,practical,seminar,combined,substitution,extra',
            'reason'        => 'required|in:extra_class,makeup_class,combined_sections,teacher_substitution,special_event,lab_session,other',
            'is_combined'   => 'boolean',
            'combine_label' => 'nullable|string|max:120',
            'section_ids'   => 'required|array|min:1',
            'section_ids.*' => 'exists:he_sections,id',
            'notes'         => 'nullable|string|max:500',
        ]);

        $isCombined = count($data['section_ids']) > 1 || ($data['is_combined'] ?? false);

        $lecture = HEAdhocLecture::create([
            'tenant_id'     => tenant('id'),
            'date'          => $data['date'],
            'start_time'    => $data['start_time'],
            'end_time'      => $data['end_time'],
            'subject_id'    => $data['subject_id'],
            'teacher_id'    => $data['teacher_id'],
            'room_number'   => $data['room_number'] ?? null,
            'lecture_type'  => $data['lecture_type'],
            'reason'        => $data['reason'],
            'is_combined'   => $isCombined,
            'combine_label' => $isCombined ? ($data['combine_label'] ?? $this->autoCombineLabel($data['section_ids'])) : null,
            'notes'         => $data['notes'] ?? null,
            'status'        => 'scheduled',
            'created_by'    => Auth::id(),
        ]);

        $lecture->sections()->sync($data['section_ids']);

        return back()->with('success', 'Ad-hoc lecture scheduled for ' . $lecture->date->format('d M Y') . '.');
    }

    public function markConducted(Request $request, HEAdhocLecture $adhocLecture)
    {
        if ($adhocLecture->status !== 'scheduled') {
            return back()->with('error', 'Lecture is not in scheduled state.');
        }

        $adhocLecture->update([
            'status'       => 'conducted',
            'conducted_at' => now(),
            'conducted_by' => Auth::id(),
        ]);

        return back()->with('success', 'Lecture marked as conducted.');
    }

    public function cancel(HEAdhocLecture $adhocLecture)
    {
        if ($adhocLecture->payroll_processed) {
            return back()->with('error', 'Cannot cancel a lecture whose payroll has been processed.');
        }
        $adhocLecture->update(['status' => 'cancelled']);
        return back()->with('success', 'Lecture cancelled.');
    }

    public function destroy(HEAdhocLecture $adhocLecture)
    {
        if ($adhocLecture->payroll_processed) {
            return back()->with('error', 'Cannot delete a lecture whose payroll has been processed.');
        }
        $adhocLecture->delete();
        return back()->with('success', 'Lecture removed.');
    }

    /**
     * Workload & Payroll page — per teacher, per period breakdown
     */
    public function workload(Request $request)
    {
        $teachers  = User::where('user_type', 2)->where('is_delete', 0)->where('status', 1)->orderBy('name')->get(['id', 'name', 'last_name']);
        $programs  = Program::where('is_delete', 0)->orderBy('name')->get(['id', 'name']);

        $from = $request->date_from ?? now()->startOfMonth()->toDateString();
        $to   = $request->date_to   ?? now()->toDateString();

        // Regular HE timetable: count distinct weeks × entries for the period
        $regularQuery = DB::table('class_subject_timetables as cst')
            ->join('users as t', 't.id', '=', 'cst.teacher_id')
            ->join('subjects as s', 's.id', '=', 'cst.subject_id')
            ->join('weeks as w', 'w.id', '=', 'cst.week_id')
            ->select([
                'cst.teacher_id',
                DB::raw("TRIM(CONCAT(t.name,' ',COALESCE(t.last_name,''))) as teacher_name"),
                DB::raw('COUNT(*) as regular_entries'),
                DB::raw('SUM(TIME_TO_SEC(TIMEDIFF(cst.end_time, cst.start_time))/60) as regular_minutes'),
            ])
            ->where('cst.timetable_type', 'higher_ed')
            ->where('cst.is_delete', 0)
            ->when($request->teacher_id, fn ($q) => $q->where('cst.teacher_id', $request->teacher_id))
            ->groupBy('cst.teacher_id', 'teacher_name');

        // Ad-hoc conducted lectures in the period
        $adhocQuery = DB::table('he_adhoc_lectures as al')
            ->join('users as t', 't.id', '=', 'al.teacher_id')
            ->select([
                'al.teacher_id',
                DB::raw("TRIM(CONCAT(t.name,' ',COALESCE(t.last_name,''))) as teacher_name"),
                DB::raw('COUNT(*) as adhoc_count'),
                DB::raw('SUM(TIME_TO_SEC(TIMEDIFF(al.end_time, al.start_time))/60) as adhoc_minutes'),
            ])
            ->where('al.status', 'conducted')
            ->whereBetween('al.date', [$from, $to])
            ->where('al.payroll_processed', false)
            ->when($request->teacher_id, fn ($q) => $q->where('al.teacher_id', $request->teacher_id))
            ->groupBy('al.teacher_id', 'teacher_name');

        $regularByTeacher = $regularQuery->get()->keyBy('teacher_id');
        $adhocByTeacher   = $adhocQuery->get()->keyBy('teacher_id');

        // Merge and attach contract info
        $allTeacherIds = $regularByTeacher->keys()->merge($adhocByTeacher->keys())->unique();

        $contracts = StaffContract::with('staff')
            ->whereIn('staff_id', $allTeacherIds)
            ->where('status', 'active')
            ->get()
            ->keyBy('staff_id');

        $workload = $allTeacherIds->map(function ($tid) use ($regularByTeacher, $adhocByTeacher, $contracts) {
            $reg     = $regularByTeacher->get($tid);
            $adhoc   = $adhocByTeacher->get($tid);
            $contract = $contracts->get($tid);

            $lectureCount  = ($reg->regular_entries ?? 0) + ($adhoc->adhoc_count ?? 0);
            $minutesTaught = ($reg->regular_minutes ?? 0) + ($adhoc->adhoc_minutes ?? 0);
            $pay           = $contract ? $contract->calculateTeachingPay($lectureCount, (int) $minutesTaught) : null;

            return (object) [
                'teacher_id'       => $tid,
                'teacher_name'     => $reg->teacher_name ?? $adhoc->teacher_name ?? 'Unknown',
                'regular_lectures' => (int) ($reg->regular_entries ?? 0),
                'regular_minutes'  => (int) ($reg->regular_minutes ?? 0),
                'adhoc_count'      => (int) ($adhoc->adhoc_count ?? 0),
                'adhoc_minutes'    => (int) ($adhoc->adhoc_minutes ?? 0),
                'total_lectures'   => $lectureCount,
                'total_minutes'    => (int) $minutesTaught,
                'contract'         => $contract,
                'pay'              => $pay,
                'payroll_pending'  => ($adhoc->adhoc_count ?? 0) > 0,
            ];
        })->values();

        return view('tenant.sms.admin.higher_ed.timetable.workload', compact(
            'teachers', 'workload', 'from', 'to', 'programs'
        ));
    }

    /**
     * Push a teacher's ad-hoc teaching to PayrollAdjustments
     */
    public function pushToPayroll(Request $request)
    {
        $data = $request->validate([
            'teacher_id' => 'required|exists:users,id',
            'date_from'  => 'required|date',
            'date_to'    => 'required|date|after_or_equal:date_from',
        ]);

        $contract = StaffContract::where('staff_id', $data['teacher_id'])
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if (! $contract) {
            return back()->with('error', 'No active contract found for this teacher.');
        }

        if ($contract->payment_basis === 'fixed') {
            return back()->with('error', 'Fixed-salary teachers do not need lecture-based payroll adjustments.');
        }

        // Fetch unprocessed conducted ad-hoc lectures
        $lectures = HEAdhocLecture::where('teacher_id', $data['teacher_id'])
            ->where('status', 'conducted')
            ->where('payroll_processed', false)
            ->whereBetween('date', [$data['date_from'], $data['date_to']])
            ->get();

        if ($lectures->isEmpty()) {
            return back()->with('error', 'No unprocessed conducted lectures found in this period.');
        }

        $lectureCount  = $lectures->count();
        $minutesTaught = $lectures->sum(fn ($l) => $l->durationMinutes());
        $creditHours   = $lectures->sum(fn ($l) => round($l->durationMinutes() / 60, 2));

        $payInfo = $contract->calculateTeachingPay($lectureCount, $minutesTaught, $creditHours);

        if ($payInfo['amount'] <= 0) {
            return back()->with('error', 'Calculated pay is 0. Check contract rates.');
        }

        // Create PayrollAdjustment (using manual source since lecture_based isn't in enum)
        $adj = DB::table('payroll_adjustments')->insertGetId([
            'tenant_id'        => tenant('id'),
            'staff_id'         => $data['teacher_id'],
            'staff_contract_id'=> $contract->id,
            'type'             => 'earning',
            'source'           => 'manual',
            'title'            => "Teaching Pay — {$lectureCount} lectures ({$contract->paymentBasisLabel()}) | {$data['date_from']} to {$data['date_to']}",
            'amount'           => $payInfo['amount'],
            'minutes'          => $minutesTaught,
            'period_start'     => $data['date_from'],
            'period_end'       => $data['date_to'],
            'status'           => 'pending',
            'approval_status'  => 'pending',
            'remarks'          => $payInfo['breakdown'],
            'created_by'       => Auth::id(),
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        // Mark all lectures as payroll processed
        $lectures->each(fn ($l) => $l->update([
            'payroll_processed'    => true,
            'payroll_adjustment_id'=> $adj,
        ]));

        return back()->with('success',
            "Payroll adjustment created: Rs " . number_format($payInfo['amount'], 0) .
            " for {$lectureCount} lectures. Pending finance approval."
        );
    }

    // ── Private Helpers ───────────────────────────────────────────

    private function autoCombineLabel(array $sectionIds): string
    {
        $names = HESection::whereIn('id', $sectionIds)->pluck('name')->implode(' + ');
        return "Combined: {$names}";
    }
}
