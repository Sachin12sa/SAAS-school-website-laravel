<?php

namespace App\Http\Controllers\Tenant\SMS\Employee;

use App\Http\Controllers\Controller;
use App\Models\StaffContract;
use App\Models\StaffLeaveApplication;
use App\Models\StaffPayslip;
use App\Models\TeacherAttendanceModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * EmployeeSelfServiceController
 *
 * Gives staff members read-only access to their own records:
 *   - My Payslips       (view + print)
 *   - My Attendance     (monthly calendar view)
 *   - My Salary/Contract (current grade + structure)
 *   - Leave cancellation (withdraw pending leave)
 *
 * Every method is scoped strictly to `Auth::id()`.
 * No employee can ever see another employee's data.
 */
class EmployeeSelfServiceController extends Controller
{
    // ── My Payslips ───────────────────────────────────────────────────────────

    public function payslips()
    {
        $payslips = StaffPayslip::with(['items'])
            ->where('employee_id', Auth::id())
            ->orderByDesc('salary_year')
            ->orderByDesc('salary_month')
            ->paginate(12);

        return view('tenant.sms.employee.self.payslips', compact('payslips'));
    }

    public function payslipShow(StaffPayslip $payslip)
    {
        // Strict ownership check — employee can only view their own
        abort_if($payslip->employee_id !== Auth::id(), 403, 'You can only view your own payslips.');

        $payslip->load(['earnings', 'deductions', 'employee']);

        return view('tenant.sms.employee.self.payslip_detail', compact('payslip'));
    }

    // ── My Attendance ─────────────────────────────────────────────────────────

    public function attendance(Request $request)
    {
        $year  = (int) $request->get('year',  now()->year);
        $month = (int) $request->get('month', now()->month);

        // Clamp to valid range
        $year  = max(2020, min($year, now()->year));
        $month = max(1, min($month, 12));

        $current  = Carbon::createFromDate($year, $month, 1);
        $previous = $current->copy()->subMonth();
        $next     = $current->copy()->addMonth();

        // Get all attendance records for this month
        $records = TeacherAttendanceModel::where('employee_id', Auth::id())
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->orderBy('attendance_date')
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->attendance_date)->day);

        // Monthly summary
        $summary = [
            'present' => $records->where('attendance_type', 1)->count(),
            'absent'  => $records->where('attendance_type', 2)->count(),
            'late'    => $records->where('attendance_type', 3)->count(),
            'leave'   => $records->where('attendance_type', 5)->count(),
            'total'   => $records->count(),
        ];

        // Calendar grid data
        $firstDayOfWeek = $current->copy()->startOfMonth()->dayOfWeek;
        $daysInMonth    = $current->daysInMonth;

        // Last 12 months attendance summary for chart
        $monthlySummary = collect(range(0, 5))->map(function ($i) {
            $m = now()->subMonthsNoOverflow($i);
            $present = TeacherAttendanceModel::where('employee_id', Auth::id())
                ->whereYear('attendance_date', $m->year)
                ->whereMonth('attendance_date', $m->month)
                ->where('attendance_type', 1)
                ->count();
            $total = TeacherAttendanceModel::where('employee_id', Auth::id())
                ->whereYear('attendance_date', $m->year)
                ->whereMonth('attendance_date', $m->month)
                ->count();
            return [
                'label'   => $m->format('M'),
                'present' => $present,
                'total'   => $total,
                'pct'     => $total > 0 ? round($present / $total * 100) : 0,
            ];
        })->reverse()->values();

        return view('tenant.sms.employee.self.attendance', compact(
            'records', 'summary', 'current', 'previous', 'next',
            'firstDayOfWeek', 'daysInMonth', 'year', 'month', 'monthlySummary'
        ));
    }

    // ── My Salary / Contract ──────────────────────────────────────────────────

    public function salary()
    {
        $user     = Auth::user();
        $contract = StaffContract::with(['template.items'])
            ->where('employee_id', $user->id)
            ->where('status', 'active')
            ->latest()
            ->first();

        // Latest payslip for comparison
        $lastPayslip = StaffPayslip::with(['earnings', 'deductions'])
            ->where('employee_id', $user->id)
            ->where('status', 'paid')
            ->latest('payment_date')
            ->first();

        // 6-month earning history for mini chart
        $earningHistory = collect(range(0, 5))->map(function ($i) use ($user) {
            $m = now()->subMonthsNoOverflow($i);
            $payslip = StaffPayslip::where('employee_id', $user->id)
                ->where('salary_year', $m->year)
                ->where('salary_month', $m->month)
                ->where('status', 'paid')
                ->first();
            return [
                'label' => $m->format('M Y'),
                'net'   => (float) ($payslip?->net_salary ?? 0),
            ];
        })->reverse()->values();

        return view('tenant.sms.employee.self.salary', compact('user', 'contract', 'lastPayslip', 'earningHistory'));
    }

    // ── Leave Cancellation (Fix S7) ───────────────────────────────────────────

    public function cancelLeave(Request $request, StaffLeaveApplication $leave)
    {
        // Ownership check
        abort_if($leave->employee_id !== Auth::id(), 403, 'You can only cancel your own leave.');

        // Can only cancel PENDING leave — approved/rejected cannot be undone
        if ($leave->status !== 'pending') {
            return back()->with('error',
                "Leave cannot be cancelled — it is already {$leave->status}. Contact your admin.");
        }

        // Can't cancel leave that has already started
        if (Carbon::parse($leave->start_date)->isPast()) {
            return back()->with('error', 'Cannot cancel a leave that has already started.');
        }

        $leave->update(['status' => 'cancelled']);

        return back()->with('success', 'Leave request cancelled successfully.');
    }

    // ── My Timetable (Fix S9) ─────────────────────────────────────────────────

    public function timetable()
    {
        $user    = Auth::user();
        $entries = DB::table('class_subject_timetables as cst')
            ->join('subjects as s',   's.id',  '=', 'cst.subject_id')
            ->join('classes as c',    'c.id',  '=', 'cst.class_id')
            ->leftJoin('class_sections as sec', 'sec.id', '=', 'cst.section_id')
            ->where('cst.teacher_id', $user->id)
            ->where('cst.tenant_id',  tenant('id'))
            ->select([
                'cst.id', 'cst.day_of_week', 'cst.start_time', 'cst.end_time',
                'cst.is_break', 'cst.break_label',
                's.name as subject_name',
                'c.name as class_name',
                'sec.name as section_name',
            ])
            ->orderByRaw("FIELD(cst.day_of_week, 'Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday')")
            ->orderBy('cst.start_time')
            ->get();

        // Group by day
        $byDay = $entries->groupBy('day_of_week');

        // Today's classes
        $today     = now()->format('l'); // e.g. "Monday"
        $todaySlots = $byDay->get($today, collect());

        return view('tenant.sms.employee.self.timetable', compact('byDay', 'todaySlots', 'today'));
    }
}
