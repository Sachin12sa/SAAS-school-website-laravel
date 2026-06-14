<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\ClassSubjectTimetableModel;
use App\Models\HigherEd\HEAdhocLecture;
use App\Models\SchoolOperatingDay;
use App\Models\SubstituteAssignment;
use App\Models\TeacherWorkloadAdjustment;
use App\Models\TimeSlot;
use App\Models\TimetableChange;
use App\Models\User;
use App\Models\WeekModel;
use App\Services\TimetableConflictService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SmartTimetableController extends Controller
{
    public function __construct(private TimetableConflictService $conflicts) {}

    public function setup()
    {
        $classrooms = Classroom::orderBy('type')->orderBy('name')->get();
        $weeks = WeekModel::getRecord();
        $operatingDays = SchoolOperatingDay::with('week')->get()->keyBy('week_id');
        $timeSlots = TimeSlot::orderByRaw("FIELD(day_type, 'normal', 'friday', 'exam')")
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get();

        return view('tenant.sms.admin.smart_timetable.setup', compact(
            'classrooms',
            'weeks',
            'operatingDays',
            'timeSlots'
        ));
    }

    public function storeClassroom(Request $request)
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:120',
                Rule::unique('classrooms', 'name')->where('tenant_id', tenant('id')),
            ],
            'code' => 'nullable|string|max:40',
            'type' => 'required|in:regular,lab,library,av_room,sports,other',
            'capacity' => 'nullable|integer|min:1|max:500',
            'is_shared' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        Classroom::create($data + [
            'is_shared' => $request->boolean('is_shared'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Classroom added.');
    }

    public function updateClassroom(Request $request, Classroom $classroom)
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:120',
                Rule::unique('classrooms', 'name')->where('tenant_id', tenant('id'))->ignore($classroom->id),
            ],
            'code' => 'nullable|string|max:40',
            'type' => 'required|in:regular,lab,library,av_room,sports,other',
            'capacity' => 'nullable|integer|min:1|max:500',
            'is_shared' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $classroom->update($data + [
            'is_shared' => $request->boolean('is_shared'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Classroom updated.');
    }

    public function destroyClassroom(Classroom $classroom)
    {
        $classroom->update(['is_active' => false]);

        return back()->with('success', 'Classroom disabled.');
    }

    public function saveOperatingDays(Request $request)
    {
        $data = $request->validate([
            'days' => 'required|array',
            'days.*.week_id' => 'required|exists:weeks,id',
            'days.*.is_active' => 'nullable|boolean',
            'days.*.start_time' => 'nullable|date_format:H:i',
            'days.*.end_time' => 'nullable|date_format:H:i',
            'days.*.label' => 'nullable|string|max:80',
        ]);

        foreach ($data['days'] as $day) {
            SchoolOperatingDay::updateOrCreate(
                ['week_id' => $day['week_id']],
                [
                    'is_active' => ! empty($day['is_active']),
                    'start_time' => $day['start_time'] ?? null,
                    'end_time' => $day['end_time'] ?? null,
                    'label' => $day['label'] ?? null,
                ]
            );
        }

        return back()->with('success', 'Operating days saved.');
    }

    public function storeTimeSlot(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'day_type' => 'required|in:normal,friday,exam',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_break' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
        ]);

        TimeSlot::create($data + [
            'is_break' => $request->boolean('is_break'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Time slot added.']);
        }

        return back()->with('success', 'Time slot added.');
    }

    /**
     * One-click "normal Nepali school day" period generator. Reads the saved
     * operating hours (most-common active day, else 09:00–16:00) and lays out
     * 45-minute periods with two short (10') breaks and a 30' Tiffin break.
     * Idempotent: re-running updates the same-named 'normal' periods.
     */
    public function generateTimeSlots(Request $request)
    {
        $active = SchoolOperatingDay::where('is_active', 1)
            ->whereNotNull('start_time')->whereNotNull('end_time')->get();

        $start = '09:00';
        $end = '16:00';
        if ($active->isNotEmpty()) {
            $pair = $active
                ->groupBy(fn ($d) => substr($d->start_time, 0, 5).'|'.substr($d->end_time, 0, 5))
                ->sortByDesc(fn ($g) => $g->count())->keys()->first();
            [$start, $end] = explode('|', $pair);
        }

        $periodLen = 45;
        $toMin = fn ($t) => ((int) substr($t, 0, 2)) * 60 + (int) substr($t, 3, 2);
        $toStr = fn ($m) => sprintf('%02d:%02d', intdiv($m, 60), $m % 60);

        $startMin = $toMin($start);
        $endMin = $toMin($end);
        if ($endMin <= $startMin) {
            $endMin = $startMin + 420; // default 7-hour day
        }

        // Breaks after specific period numbers: two short (10') + one Tiffin (30').
        $breaksAfter = [
            2 => ['Short Break 1', 10],
            4 => ['Tiffin Break', 30],
            6 => ['Short Break 2', 10],
        ];

        $cursor = $startMin;
        $periodNo = 0;
        $rows = [];

        while ($cursor + $periodLen <= $endMin) {
            $periodNo++;
            $rows[] = ['name' => "Period {$periodNo}", 'start' => $cursor, 'end' => $cursor + $periodLen, 'break' => false];
            $cursor += $periodLen;

            if (isset($breaksAfter[$periodNo])) {
                [$bName, $bLen] = $breaksAfter[$periodNo];
                // Only drop in the break if at least one more period still fits after it.
                if ($cursor + $bLen + $periodLen <= $endMin) {
                    $rows[] = ['name' => $bName, 'start' => $cursor, 'end' => $cursor + $bLen, 'break' => true];
                    $cursor += $bLen;
                }
            }
        }

        if (empty($rows)) {
            return back()->with('error', 'Could not generate periods — check your operating day start/end times.');
        }

        DB::transaction(function () use ($rows, $toStr) {
            foreach ($rows as $i => $r) {
                TimeSlot::updateOrCreate(
                    ['name' => $r['name'], 'day_type' => 'normal'],
                    [
                        'start_time' => $toStr($r['start']),
                        'end_time'   => $toStr($r['end']),
                        'is_break'   => $r['break'],
                        'sort_order' => $i,
                        'is_active'  => true,
                    ]
                );
            }
        });

        $periods = collect($rows)->where('break', false)->count();
        $breaks = collect($rows)->where('break', true)->count();

        return back()->with('success', "Generated {$periods} periods + {$breaks} breaks (two short + a Tiffin) for a normal day ({$start}–{$end}). Adjust any row below if needed.");
    }

    public function updateTimeSlot(Request $request, TimeSlot $timeSlot)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'day_type' => 'required|in:normal,friday,exam',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_break' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
        ]);

        $shifted = 0;
        DB::transaction(function () use ($timeSlot, $data, $request, &$shifted) {
            $timeSlot->update($data + [
                'is_break' => $request->boolean('is_break'),
                'is_active' => $request->boolean('is_active'),
            ]);

            // Cascade: move every following period of the same day type so the day
            // stays contiguous (each starts when the previous ends, duration kept).
            $shifted = $this->cascadeFollowingSlots($timeSlot->fresh());
        });

        $message = $shifted > 0
            ? "Time slot updated; {$shifted} following period(s) shifted to stay contiguous."
            : 'Time slot updated.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }

    /**
     * Re-chain the periods that come after $edited (same day type) so each one
     * begins where the previous ends, keeping each slot's own duration.
     * Returns how many slots were moved.
     */
    private function cascadeFollowingSlots(TimeSlot $edited): int
    {
        $toMin = fn ($t) => ((int) substr((string) $t, 0, 2)) * 60 + (int) substr((string) $t, 3, 2);
        $toStr = fn ($m) => sprintf('%02d:%02d', intdiv($m, 60) % 24, $m % 60);

        $all = TimeSlot::where('day_type', $edited->day_type)
            ->orderBy('sort_order')->orderBy('start_time')->orderBy('id')->get();

        $idx = $all->search(fn ($s) => (int) $s->id === (int) $edited->id);
        if ($idx === false) {
            return 0;
        }

        $cursor = $toMin($edited->end_time);
        $moved = 0;

        foreach ($all->slice($idx + 1) as $slot) {
            $duration = max(5, $toMin($slot->end_time) - $toMin($slot->start_time));
            $newStart = $toStr($cursor);
            $newEnd = $toStr($cursor + $duration);

            if (substr((string) $slot->start_time, 0, 5) !== $newStart || substr((string) $slot->end_time, 0, 5) !== $newEnd) {
                $slot->start_time = $newStart;
                $slot->end_time = $newEnd;
                $slot->saveQuietly();
                $moved++;
            }

            $cursor += $duration;
        }

        return $moved;
    }

    public function destroyTimeSlot(TimeSlot $timeSlot)
    {
        $timeSlot->update(['is_active' => ! $timeSlot->is_active]);

        return back()->with('success', $timeSlot->is_active ? 'Time slot activated.' : 'Time slot disabled.');
    }

    public function substitutions(Request $request)
    {
        $date = $request->date ?: today()->toDateString();
        $weekId = $request->week_id ?: WeekModel::where('name', Carbon::parse($date)->format('l'))->value('id');
        $teachers = User::where('user_type', 2)->where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
        $slots = collect();

        if ($weekId) {
            $slots = ClassSubjectTimetableModel::with(['teacher', 'subject', 'classRoom', 'section'])
                ->where('week_id', $weekId)
                ->where('is_break', 0)
                ->orderBy('start_time')
                ->get();
        }

        $assignments = SubstituteAssignment::with(['teacher', 'classSlot.subject'])
            ->where('assignment_date', $date)
            ->orderByDesc('id')
            ->get();

        return view('tenant.sms.admin.smart_timetable.substitutions', compact(
            'date',
            'weekId',
            'teachers',
            'slots',
            'assignments'
        ));
    }

    public function freeTeachers(Request $request)
    {
        $data = $request->validate([
            'week_id' => 'required|exists:weeks,id',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'subject_id' => 'nullable|exists:subjects,id',
        ]);

        return response()->json([
            'teachers' => $this->conflicts
                ->freeTeachers((int) $data['week_id'], $data['start_time'], $data['end_time'], $data['subject_id'] ?? null)
                ->map(fn ($teacher) => [
                    'id' => $teacher->id,
                    'name' => trim($teacher->name.' '.$teacher->last_name),
                ])
                ->values(),
        ]);
    }

    public function storeSubstitution(Request $request)
    {
        Gate::authorize('manage-substitutions');

        $data = $request->validate([
            'class_subject_timetable_id' => 'required|exists:class_subject_timetables,id',
            'substitute_teacher_id' => 'required|exists:users,id',
            'assignment_date' => 'required|date',
            'pay_amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string|max:500',
        ]);

        $slot = ClassSubjectTimetableModel::findOrFail($data['class_subject_timetable_id']);

        DB::transaction(function () use ($data, $slot) {
            $assignment = SubstituteAssignment::create([
                'class_subject_timetable_id' => $slot->id,
                'absent_teacher_id' => $slot->teacher_id,
                'substitute_teacher_id' => $data['substitute_teacher_id'],
                'assignment_date' => $data['assignment_date'],
                'pay_amount' => $data['pay_amount'] ?? 0,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => auth()->id(),
                'approved_by' => auth()->user()?->can('approve-payroll') ? auth()->id() : null,
                'approved_at' => auth()->user()?->can('approve-payroll') ? now() : null,
            ]);

            if ((float) ($data['pay_amount'] ?? 0) > 0) {
                TeacherWorkloadAdjustment::create([
                    'teacher_id' => $data['substitute_teacher_id'],
                    'type' => 'substitute_extra',
                    'work_date' => $data['assignment_date'],
                    'periods' => 1,
                    'amount' => $data['pay_amount'],
                    'source_type' => SubstituteAssignment::class,
                    'source_id' => $assignment->id,
                    'remarks' => 'Substitute class payment',
                    'created_by' => auth()->id(),
                ]);
            }
        });

        return back()->with('success', 'Substitute teacher assigned.');
    }

    public function exchanges(Request $request)
    {
        $weekId = $request->week_id ?: WeekModel::orderBy('sort_order')->value('id');
        $weeks = WeekModel::getRecord();
        $slots = ClassSubjectTimetableModel::with(['teacher', 'subject', 'classRoom', 'section', 'physicalRoom'])
            ->where('is_break', 0)
            ->when($weekId, fn ($q) => $q->where('week_id', $weekId))
            ->orderBy('week_id')
            ->orderBy('start_time')
            ->get();
        $changes = TimetableChange::with(['classSlot.subject', 'classSlot.classRoom', 'requester', 'approver'])
            ->where('change_type', 'exchange')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return view('tenant.sms.admin.smart_timetable.exchanges', compact('weeks', 'weekId', 'slots', 'changes'));
    }

    public function storeExchange(Request $request)
    {
        $data = $request->validate([
            'from_slot_id' => 'required|exists:class_subject_timetables,id|different:to_slot_id',
            'to_slot_id' => 'required|exists:class_subject_timetables,id',
            'starts_on' => 'required|date',
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'exchange_mode' => 'required|in:temporary,permanent',
            'apply_now' => 'nullable|boolean',
            'remarks' => 'nullable|string|max:500',
        ]);

        $from = ClassSubjectTimetableModel::findOrFail($data['from_slot_id']);
        $to = ClassSubjectTimetableModel::findOrFail($data['to_slot_id']);

        DB::transaction(function () use ($data, $from, $to) {
            $old = [
                'from' => $this->slotSnapshot($from),
                'to' => $this->slotSnapshot($to),
                'remarks' => $data['remarks'] ?? null,
            ];
            $new = [
                'from' => $this->slotSnapshot($to),
                'to' => $this->slotSnapshot($from),
                'mode' => $data['exchange_mode'],
            ];

            $change = TimetableChange::create([
                'class_subject_timetable_id' => $from->id,
                'change_type' => 'exchange',
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['exchange_mode'] === 'permanent' ? null : ($data['ends_on'] ?? $data['starts_on']),
                'old_value' => $old,
                'new_value' => $new,
                'status' => $requestStatus = ($data['apply_now'] ?? true) ? 'applied' : 'pending',
                'requested_by' => auth()->id(),
                'approved_by' => ($data['apply_now'] ?? true) ? auth()->id() : null,
            ]);

            if (($data['apply_now'] ?? true) && $data['exchange_mode'] === 'permanent') {
                $this->swapSlotAssignments($from, $to);
            }
        });

        return back()->with('success', 'Schedule exchange saved.');
    }

    public function workload(Request $request)
    {
        $from = $request->from ?: now()->startOfMonth()->toDateString();
        $to   = $request->to   ?: now()->endOfMonth()->toDateString();

        $heEnabled = tenant()->hasFeature('higher_education');

        $teachers = User::with('designation')
            ->where('user_type', 2)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $regularCounts = ClassSubjectTimetableModel::where('is_break', 0)
            ->whereNotNull('teacher_id')
            ->selectRaw('teacher_id, COUNT(*) as periods')
            ->groupBy('teacher_id')
            ->pluck('periods', 'teacher_id');

        $substituteCounts = SubstituteAssignment::whereBetween('assignment_date', [$from, $to])
            ->selectRaw('substitute_teacher_id, COUNT(*) as periods, SUM(pay_amount) as amount')
            ->groupBy('substitute_teacher_id')
            ->get()
            ->keyBy('substitute_teacher_id');

        $adjustments = TeacherWorkloadAdjustment::whereBetween('work_date', [$from, $to])
            ->get()
            ->groupBy('teacher_id');

        // HE ad-hoc lectures per teacher in date range
        $heLectureCounts = collect();
        if ($heEnabled) {
            $heLectureCounts = HEAdhocLecture::whereBetween('date', [$from, $to])
                ->where('status', 'conducted')
                ->selectRaw('teacher_id, COUNT(*) as lectures, SUM(TIMESTAMPDIFF(MINUTE, start_time, end_time)) as total_minutes')
                ->groupBy('teacher_id')
                ->get()
                ->keyBy('teacher_id');
        }

        $rows = $teachers->map(function ($teacher) use ($regularCounts, $substituteCounts, $adjustments, $heLectureCounts) {
            $teacherAdjustments = $adjustments->get($teacher->id, collect());
            $sub  = $substituteCounts->get($teacher->id);
            $he   = $heLectureCounts->get($teacher->id);

            return [
                'teacher'            => $teacher,
                'regular_periods'    => (float) ($regularCounts[$teacher->id] ?? 0),
                'substitute_periods' => (float) ($sub->periods ?? 0),
                'he_lectures'        => (int)   ($he->lectures ?? 0),
                'he_minutes'         => (int)   ($he->total_minutes ?? 0),
                'extra_amount'       => (float) $teacherAdjustments->whereIn('type', ['substitute_extra', 'manual_adjustment'])->sum('amount'),
                'deduction_amount'   => (float) $teacherAdjustments->where('type', 'leave_deduction')->sum('amount'),
                'net_adjustment'     => (float) $teacherAdjustments->whereIn('type', ['substitute_extra', 'manual_adjustment'])->sum('amount')
                                      - (float) $teacherAdjustments->where('type', 'leave_deduction')->sum('amount'),
            ];
        });

        return view('tenant.sms.admin.smart_timetable.workload', compact('from', 'to', 'rows', 'teachers', 'heEnabled'));
    }

    public function storeWorkloadAdjustment(Request $request)
    {
        Gate::authorize('approve-payroll');

        $data = $request->validate([
            'teacher_id' => 'required|exists:users,id',
            'type' => 'required|in:substitute_extra,leave_deduction,manual_adjustment',
            'work_date' => 'required|date',
            'periods' => 'nullable|numeric|min:0|max:999',
            'amount' => 'required|numeric|min:0|max:999999999',
            'remarks' => 'nullable|string|max:500',
        ]);

        TeacherWorkloadAdjustment::create($data + ['created_by' => auth()->id()]);

        return back()->with('success', 'Workload adjustment saved.');
    }

    private function slotSnapshot(ClassSubjectTimetableModel $slot): array
    {
        return [
            'id' => $slot->id,
            'class_id' => $slot->class_id,
            'section_id' => $slot->section_id,
            'subject_id' => $slot->subject_id,
            'teacher_id' => $slot->teacher_id,
            'classroom_id' => $slot->classroom_id,
            'room_number' => $slot->room_number,
            'week_id' => $slot->week_id,
            'start_time' => $slot->start_time,
            'end_time' => $slot->end_time,
        ];
    }

    private function swapSlotAssignments(ClassSubjectTimetableModel $from, ClassSubjectTimetableModel $to): void
    {
        $fromData = $from->only(['subject_id', 'teacher_id', 'classroom_id', 'room_number']);
        $toData = $to->only(['subject_id', 'teacher_id', 'classroom_id', 'room_number']);

        $from->update($toData + ['schedule_type' => 'exchange']);
        $to->update($fromData + ['schedule_type' => 'exchange']);
    }
}
