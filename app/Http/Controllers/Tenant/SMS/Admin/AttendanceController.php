<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Events\StudentMarkedAbsent;
use App\Helpers\ExportHelper;
use App\Http\Controllers\Controller;
use App\Services\Notifications\SchoolNotificationService;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\HESubjectAttendance;
use App\Models\HigherEd\Batch as HEBatch;
use App\Models\HigherEd\Program as HEProgram;
use App\Models\HigherEd\ProgramLevel;
use App\Models\StudentAttendanceModel;
use App\Models\Subject;
use App\Models\TeacherAttendanceModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    private const TYPES = [1, 2, 3, 4];

    // ══════════════════════════════════════════════════════════════════════════
    // STUDENT ATTENDANCE MARKING
    // ══════════════════════════════════════════════════════════════════════════

    public function studentAttendance(Request $request)
    {
        $request->validate([
            'class_id'        => ['nullable', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))],
            'section_id'      => ['nullable', 'integer', Rule::exists('class_sections', 'id')->where('tenant_id', tenant('id'))],
            'attendance_date' => ['nullable', 'date'],
        ]);

        $user = auth()->user();
        if ($user->user_type === 2) {
            $scope    = $user->teacherScope();
            $classIds = $scope->assignedClassIds();
            $getClass = ClassModel::with('activeSections')->whereIn('id', $classIds)->orderBy('name')->get();
        } else {
            $getClass = ClassModel::getClass();
        }

        $selectedClass    = $request->filled('class_id') ? $getClass->firstWhere('id', (int) $request->class_id) : null;
        $classHasSections = (bool) ($selectedClass?->activeSections?->count());
        $isHE             = $request->input('he_mode') === 'higher_ed';

        $getStudent = collect();
        if ($isHE && $request->filled('program_id') && $request->filled('attendance_date')) {
            $programId  = (int) $request->program_id;
            $batchId    = $request->filled('batch_id') ? (int) $request->batch_id : null;
            $getStudent = User::where('user_type', 3)->where('status', 1)->where('is_delete', 0)
                ->whereHas('programEnrollments', fn ($q) => $q
                    ->where('program_id', $programId)->where('status', 'active')
                    ->when($batchId, fn ($q2) => $q2->where('batch_id', $batchId))
                )->orderBy('name')->get();
        } elseif ($request->filled(['class_id', 'attendance_date'])) {
            if ($user->user_type === 2 && ! in_array((int) $request->class_id, $scope->assignedClassIds())) {
                abort(403, 'You are not assigned to this class.');
            }
            if (! $classHasSections || $request->filled('section_id')) {
                $getStudent = User::getStudentClass((int) $request->class_id, $request->filled('section_id') ? (int) $request->section_id : null)
                    ->where('status', 1)->values();
            }
        }

        $summary = $this->studentDailySummary($request);

        return view('tenant.sms.admin.attendance.student_attendance', [
            'getClass'         => $getClass,
            'getStudent'       => $getStudent,
            'summary'          => $summary,
            'attendanceTypes'  => StudentAttendanceModel::TYPES,
            'selectedClass'    => $selectedClass,
            'classHasSections' => $classHasSections,
            'programs'         => HEProgram::getActive(),
            'heBatches'        => $request->filled('batch_id') ? HEBatch::forProgram((int) $request->program_id) : collect(),
            'isHE'             => $isHE,
            'heEnabled'        => tenant()->hasFeature('higher_education'),
            'attendanceCutoff' => app(\App\Services\Attendance\AttendancePolicy::class)->cutoffSummary(),
        ]);
    }

    public function saveStudentAttendance(Request $request): JsonResponse
    {
        $isHE = $request->input('he_mode') === 'higher_ed';

        $rules = [
            'student_id'      => ['required', 'integer', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))->where('user_type', 3)->where('status', 1)->where('is_delete', 0)],
            'attendance_date' => ['required', 'date'],
            'attendance_type' => ['required', 'integer', Rule::in(self::TYPES)],
            'remarks'         => ['nullable', 'string', 'max:500'],
        ];

        if (! $isHE) {
            $rules['class_id']   = ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))];
            $rules['section_id'] = ['nullable', 'integer', Rule::exists('class_sections', 'id')->where('tenant_id', tenant('id'))];
        } else {
            $rules['program_id'] = ['nullable', 'integer'];
        }

        $data = $request->validate($rules);

        $user = auth()->user();
        if ($user->user_type === 2 && ! $user->teacherScope()->canAccessStudent((int) $data['student_id'])) {
            return response()->json(['error' => 'Forbidden — student not in your assigned sections.'], 403);
        }

        if (! $isHE) {
            $studentQuery = User::where('id', $data['student_id'])->where('class_id', $data['class_id'])
                ->where('user_type', 3)->where('status', 1)->where('is_delete', 0);
            if (! empty($data['section_id'])) {
                $studentQuery->where('section_id', $data['section_id']);
            }
            if (! $studentQuery->exists()) {
                throw ValidationException::withMessages(['student_id' => 'Student does not belong to the selected class or section.']);
            }
        }

        $student = User::find($data['student_id']);
        $classId = $isHE ? ($student->class_id ?? null) : $data['class_id'];

        // Detect whether this is a real change (new record or a different status),
        // so we only notify parents/admins when something actually changed.
        $existing = StudentAttendanceModel::where('tenant_id', tenant('id'))
            ->where('student_id', $data['student_id'])
            ->where('class_id', $classId ?? 0)
            ->where('attendance_date', $data['attendance_date'])
            ->first();

        $previousType = $existing?->attendance_type;
        $statusChanged = (int) $previousType !== (int) $data['attendance_type'];

        // Preserve the original created_by; record updated_by on edits.
        $values = [
            'attendance_type' => $data['attendance_type'],
            'remarks'         => $data['remarks'] ?? null,
        ];
        $values[$existing ? 'updated_by' : 'created_by'] = Auth::id();

        StudentAttendanceModel::updateOrCreate(
            [
                'tenant_id'       => tenant('id'),
                'student_id'      => $data['student_id'],
                'class_id'        => $classId ?? 0,
                'attendance_date' => $data['attendance_date'],
            ],
            $values
        );

        $holidayNotice = $this->holidayNotice($data['attendance_date']);

        // Nothing changed → don't re-notify anyone.
        if (! $statusChanged) {
            return response()->json([
                'message' => 'No change.',
                'notice'  => $holidayNotice,
                'summary' => $this->studentDailySummary($request),
            ]);
        }

        // Fire parent notification only when NEWLY marked Absent.
        if ((int) $data['attendance_type'] === 2) {
            event(new StudentMarkedAbsent($student, $data['attendance_date'], $data['remarks'] ?? null));
        }

        // ── Bell notification → admins (only on a real status change) ─
        try {
            $typeLabels = [1 => 'Present', 2 => 'Absent', 3 => 'Late', 4 => 'Leave'];
            $typeLabel  = $typeLabels[$data['attendance_type']] ?? 'Marked';
            $className  = isset($data['class_id'])
                ? (ClassModel::find($data['class_id'])?->name ?? 'Class')
                : 'Class';
            $admins = User::where('user_type', 1)->where('is_delete', 0)->get();
            app(SchoolNotificationService::class)->alert(
                recipients: $admins,
                category:   'attendance',
                title:      '📅 Attendance: ' . $student->name . ' ' . $student->last_name . ' — ' . $typeLabel,
                body:       $className . ' · ' . Carbon::parse($data['attendance_date'])->format('d M Y'),
                url:        route('admin.attendance.student', ['subdomain' => tenant('subdomain') ?? tenant('id')]),
                icon:       'bi-calendar-check-fill',
                tone:       (int) $data['attendance_type'] === 2 ? 'warning' : 'info',
            );
        } catch (\Throwable) {}

        return response()->json([
            'message' => 'Attendance saved.',
            'notice'  => $holidayNotice,
            'summary' => $this->studentDailySummary($request),
        ]);
    }

    /**
     * Bulk save a whole class's attendance in ONE request.
     * Only newly-absent students notify their parents, and admins receive a
     * single digest bell instead of one per student.
     */
    public function saveBulkStudentAttendance(Request $request): JsonResponse
    {
        $data = $request->validate([
            'class_id'             => ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))],
            'section_id'           => ['nullable', 'integer', Rule::exists('class_sections', 'id')->where('tenant_id', tenant('id'))],
            'attendance_date'      => ['required', 'date'],
            'entries'              => ['required', 'array', 'min:1'],
            'entries.*.student_id' => ['required', 'integer'],
            'entries.*.attendance_type' => ['required', 'integer', Rule::in(self::TYPES)],
            'entries.*.remarks'    => ['nullable', 'string', 'max:500'],
        ]);

        $classId = (int) $data['class_id'];
        $date    = $data['attendance_date'];
        $user    = auth()->user();

        // Valid students for this class/section (prevents cross-class injection).
        $validStudents = User::where('user_type', 3)->where('status', 1)->where('is_delete', 0)
            ->where('class_id', $classId)
            ->when(! empty($data['section_id']), fn ($q) => $q->where('section_id', $data['section_id']))
            ->get(['id', 'name', 'last_name'])->keyBy('id');

        // Preload existing attendance for this class+date (one query, no N+1).
        $existing = StudentAttendanceModel::where('tenant_id', tenant('id'))
            ->where('class_id', $classId)
            ->where('attendance_date', $date)
            ->get()->keyBy('student_id');

        $saved = 0;
        $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $newlyAbsent = [];

        \Illuminate\Support\Facades\DB::transaction(function () use (
            $data, $classId, $date, $validStudents, $existing, $user,
            &$saved, &$counts, &$newlyAbsent
        ) {
            foreach ($data['entries'] as $entry) {
                $sid  = (int) $entry['student_id'];
                $type = (int) $entry['attendance_type'];

                if (! $validStudents->has($sid)) {
                    continue; // skip students not in this class/section
                }
                // Teacher scope: skip students this teacher can't access.
                if ($user->user_type === 2 && ! $user->teacherScope()->canAccessStudent($sid)) {
                    continue;
                }

                $alreadyExists = $existing->has($sid);
                $prevType = $existing->get($sid)?->attendance_type;
                $changed  = (int) $prevType !== $type;

                $vals = ['attendance_type' => $type, 'remarks' => $entry['remarks'] ?? null];
                $vals[$alreadyExists ? 'updated_by' : 'created_by'] = Auth::id();

                StudentAttendanceModel::updateOrCreate(
                    ['tenant_id' => tenant('id'), 'student_id' => $sid, 'class_id' => $classId, 'attendance_date' => $date],
                    $vals
                );

                $saved++;
                $counts[$type] = ($counts[$type] ?? 0) + 1;

                // Notify parents only for students NEWLY marked absent.
                if ($changed && $type === 2 && $validStudents->has($sid)) {
                    $newlyAbsent[] = $validStudents->get($sid);
                }
            }
        });

        // Parent notifications for the newly-absent only.
        foreach ($newlyAbsent as $stu) {
            try {
                event(new StudentMarkedAbsent(User::find($stu->id), $date, null));
            } catch (\Throwable) {}
        }

        // ONE digest bell to admins (instead of one per student).
        try {
            $className = ClassModel::find($classId)?->name ?? 'Class';
            $admins = User::where('user_type', 1)->where('is_delete', 0)->get();
            app(SchoolNotificationService::class)->alert(
                recipients: $admins,
                category:   'attendance',
                title:      "📅 Attendance recorded — {$className}",
                body:       Carbon::parse($date)->format('d M Y')
                            . " · {$counts[1]} present, {$counts[2]} absent, {$counts[3]} late, {$counts[4]} leave",
                url:        route('admin.attendance.student', ['subdomain' => tenant('subdomain') ?? tenant('id')]),
                icon:       'bi-calendar-check-fill',
                tone:       $counts[2] > 0 ? 'warning' : 'info',
            );
        } catch (\Throwable) {}

        return response()->json([
            'message' => "Saved attendance for {$saved} student(s).",
            'counts'  => $counts,
            'notice'  => $this->holidayNotice($date),
            'summary' => $this->studentDailySummary($request),
        ]);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // STUDENT REPORT
    // ══════════════════════════════════════════════════════════════════════════

    public function studentReport(Request $request)
    {
        $user = auth()->user();

        if ($user->user_type === 2) {
            $scope    = $user->teacherScope();
            $classIds = $scope->assignedClassIds();
            $getClass = ClassModel::with('activeSections')->whereIn('id', $classIds)->orderBy('name')->get();
        } else {
            $getClass = ClassModel::getClass();
        }

        $query   = $this->studentReportQuery($request, $user->user_type === 2 ? ($scope ?? null) : null);
        $summary = $this->summaryFromQuery(clone $query);

        return view('tenant.sms.admin.attendance.attendance_report', [
            'getClass'        => $getClass,
            'getSections'     => $request->filled('class_id') ? ClassSectionModel::getSectionsByClass((int) $request->class_id) : collect(),
            'getRecord'       => $query->orderByDesc('student_attendances.attendance_date')->orderByDesc('student_attendances.id')->paginate(20),
            'summary'         => $summary,
            'attendanceTypes' => StudentAttendanceModel::TYPES,
        ]);
    }

    public function exportStudentReport(Request $request)
    {
        $user  = auth()->user();
        $scope = $user->user_type === 2 ? $user->teacherScope() : null;

        $rows = $this->studentReportQuery($request, $scope)
            ->orderByDesc('student_attendances.attendance_date')->orderByDesc('student_attendances.id')
            ->get()
            ->map(fn ($row) => [
                trim($row->student_name . ' ' . $row->student_last_name),
                $row->class_name,
                $row->section_name ?: '—',
                StudentAttendanceModel::typeMeta((int) $row->attendance_type)['label'],
                Carbon::parse($row->attendance_date)->format('Y-m-d'),
                $row->remarks ?: '—',
                trim(($row->created_name ?? '') . ' ' . ($row->created_last_name ?? '')) ?: '—',
                Carbon::parse($row->created_at)->format('Y-m-d H:i'),
            ]);

        return ExportHelper::download(
            $rows,
            ['Student', 'Class', 'Section', 'Status', 'Attendance Date', 'Remarks', 'Marked By', 'Recorded On'],
            'student-attendance-report',
            $request->get('format', 'csv')
        );
    }

    // ══════════════════════════════════════════════════════════════════════════
    // ATTENDANCE DASHBOARD (new)
    // ══════════════════════════════════════════════════════════════════════════

    public function dashboard(Request $request)
    {
        $month = $request->filled('month') ? $request->month : now()->format('Y-m');
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) $month = now()->format('Y-m');
        [$year, $mon] = explode('-', $month);

        $from = Carbon::createFromDate((int)$year, (int)$mon, 1)->startOfMonth()->toDateString();
        $to   = Carbon::createFromDate((int)$year, (int)$mon, 1)->endOfMonth()->toDateString();

        // ── Overall student stats for this month ──────────────────────────
        $totalStudents = User::where('user_type', 3)->where('is_delete', 0)->where('status', 1)->count();

        $typeBreakdown = StudentAttendanceModel::selectRaw('attendance_type, COUNT(*) as cnt')
            ->whereBetween('attendance_date', [$from, $to])
            ->groupBy('attendance_type')
            ->pluck('cnt', 'attendance_type');

        $presentCount = (int) ($typeBreakdown[1] ?? 0);
        $absentCount  = (int) ($typeBreakdown[2] ?? 0);
        $lateCount    = (int) ($typeBreakdown[3] ?? 0);
        $halfDayCount = (int) ($typeBreakdown[4] ?? 0);
        $totalMarked  = $presentCount + $absentCount + $lateCount + $halfDayCount;
        $overallRate  = $totalMarked > 0 ? round(($presentCount + $lateCount) / $totalMarked * 100, 1) : 0;

        // ── Daily heatmap data: attendance_date => present_pct ────────────
        $dailyData = StudentAttendanceModel::selectRaw(
            'attendance_date, '
            . 'SUM(attendance_type IN (1,3)) as attended, '
            . 'COUNT(*) as total'
        )
            ->whereBetween('attendance_date', [$from, $to])
            ->groupBy('attendance_date')
            ->get()
            ->mapWithKeys(fn ($r) => [
                Carbon::parse($r->attendance_date)->toDateString() => $r->total > 0 ? round(($r->attended / $r->total) * 100) : 0,
            ]);

        // ── Class-wise breakdown ──────────────────────────────────────────
        $classWise = StudentAttendanceModel::selectRaw(
            'class_id, '
            . 'SUM(attendance_type IN (1,3)) as attended, '
            . 'COUNT(*) as total'
        )
            ->whereBetween('attendance_date', [$from, $to])
            ->groupBy('class_id')
            ->with('classRoom')
            ->get()
            ->map(fn ($r) => [
                'class_name' => $r->classRoom?->name ?? 'Unknown',
                'total'      => (int) $r->total,
                'attended'   => (int) $r->attended,
                'rate'       => $r->total > 0 ? round(($r->attended / $r->total) * 100, 1) : 0,
            ])
            ->sortByDesc('rate')
            ->values();

        // ── At-risk students: below 75% this month ────────────────────────
        $threshold = (int) $request->get('threshold', 75);
        $atRisk    = $this->atRiskStudents($from, $to, $threshold);

        return view('tenant.sms.admin.attendance.dashboard', compact(
            'month', 'from', 'to',
            'totalStudents', 'presentCount', 'absentCount', 'lateCount', 'halfDayCount',
            'overallRate', 'dailyData', 'classWise', 'atRisk', 'threshold'
        ));
    }

    /**
     * AJAX: calendar heatmap data for a given month (used by student portal).
     */
    public function calendarData(Request $request): JsonResponse
    {
        // Validate month format to prevent 500 crash on malformed input
        $month = $request->get('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }
        [$year, $mon] = explode('-', $month);
        $from = Carbon::createFromDate((int)$year, (int)$mon, 1)->startOfMonth()->toDateString();
        $to   = Carbon::createFromDate((int)$year, (int)$mon, 1)->endOfMonth()->toDateString();

        $user      = auth()->user();
        $studentId = (int) $request->get('student_id', $user->id);

        // Authorization: students can only see their own data
        if ((int) $user->user_type === 3 && $studentId !== (int) $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }
        // Parents can only see their linked children
        if ((int) $user->user_type === 4) {
            $owned = $user->students()->where('users.id', $studentId)->exists();
            if (! $owned) return response()->json(['error' => 'Forbidden'], 403);
        }
        // Always scope to current tenant
        if (! User::where('id', $studentId)->where('tenant_id', tenant('id'))->where('user_type', 3)->exists()) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $rows = StudentAttendanceModel::where('student_id', $studentId)
            ->whereBetween('attendance_date', [$from, $to])
            ->get(['attendance_date', 'attendance_type', 'remarks']);

        $calendar = $rows->mapWithKeys(fn ($r) => [
            Carbon::parse($r->attendance_date)->format('Y-m-d') => [
                'type'    => $r->attendance_type,
                'label'   => StudentAttendanceModel::typeMeta($r->attendance_type)['label'],
                'color'   => StudentAttendanceModel::typeMeta($r->attendance_type)['color'],
                'remarks' => $r->remarks,
            ],
        ]);

        return response()->json(['calendar' => $calendar, 'from' => $from, 'to' => $to]);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // EMPLOYEE ATTENDANCE
    // ══════════════════════════════════════════════════════════════════════════

    public function employeeAttendance(Request $request)
    {
        $request->validate(['attendance_date' => ['nullable', 'date']]);

        $getTeacher = collect();
        if ($request->filled('attendance_date')) {
            $getTeacher = User::with(['department', 'designation'])
                ->where('user_type', 2)->where('is_delete', 0)->where('status', 1)
                ->orderBy('name')->get();
        }

        return view('tenant.sms.admin.attendance.teacher_attendance', [
            'getTeacher'      => $getTeacher,
            'summary'         => $this->employeeDailySummary($request),
            'attendanceTypes' => TeacherAttendanceModel::TYPES,
        ]);
    }

    public function saveEmployeeAttendance(Request $request): JsonResponse
    {
        $data = $request->validate([
            'teacher_id'      => ['required', 'integer', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))->where('user_type', 2)->where('status', 1)->where('is_delete', 0)],
            'attendance_date' => ['required', 'date'],
            'attendance_type' => ['required', 'integer', Rule::in(self::TYPES)],
            'remarks'         => ['nullable', 'string', 'max:500'],
        ]);

        // ── Integrity: block edits to months whose payroll attendance is LOCKED ──
        // Staff attendance is the basis for salary; once a month is locked and
        // salaries are paid, its attendance must not change.
        if ($lockMonth = $this->lockedMonthFor($data['attendance_date'])) {
            return response()->json([
                'error' => "Attendance for {$lockMonth} is locked for payroll. Unlock it from Payroll → Attendance Locks before editing.",
            ], 422);
        }

        $exists = TeacherAttendanceModel::where('tenant_id', tenant('id'))
            ->where('teacher_id', $data['teacher_id'])
            ->where('attendance_date', $data['attendance_date'])
            ->exists();

        $values = ['attendance_type' => $data['attendance_type'], 'remarks' => $data['remarks'] ?? null];
        $values[$exists ? 'updated_by' : 'created_by'] = Auth::id();

        TeacherAttendanceModel::updateOrCreate(
            [
                'tenant_id'       => tenant('id'),
                'teacher_id'      => $data['teacher_id'],
                'attendance_date' => $data['attendance_date'],
            ],
            $values
        );

        return response()->json([
            'message' => 'Employee attendance saved.',
            'notice'  => $this->holidayNotice($data['attendance_date']),
            'summary' => $this->employeeDailySummary($request),
        ]);
    }

    /**
     * Returns the locked-month string (YYYY-MM) if the given date falls in a
     * month whose payroll attendance is locked, otherwise null.
     */
    private function lockedMonthFor(string $date): ?string
    {
        $month = Carbon::parse($date)->format('Y-m');
        $locked = \App\Models\PayrollAttendanceLock::locked()
            ->where('locked_month', $month)
            ->exists();

        return $locked ? $month : null;
    }

    /**
     * Non-blocking holiday notice: returns a warning string if the date is a
     * declared holiday (calendar_events.is_holiday), otherwise null.
     * Schools sometimes hold classes on holidays, so this informs but never blocks.
     */
    private function holidayNotice(string $date): ?string
    {
        $d = Carbon::parse($date)->toDateString();
        $holiday = \App\Models\CalendarEvent::where('is_holiday', 1)
            ->whereDate('start_date', '<=', $d)
            ->where(function ($q) use ($d) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $d);
            })
            ->first();

        return $holiday ? "Note: {$date} is a holiday ({$holiday->title}). Attendance saved anyway." : null;
    }

    public function employeeReport(Request $request)
    {
        $query   = $this->employeeReportQuery($request);
        $summary = $this->summaryFromQuery(clone $query);

        // Department list for filter dropdown
        $departments = \App\Models\Department::orderBy('name')->get(['id', 'name']);

        return view('tenant.sms.admin.attendance.teacher_attendance_report', [
            'getRecord'       => $query->orderByDesc('teacher_attendances.attendance_date')->orderByDesc('teacher_attendances.id')->paginate(20),
            'summary'         => $summary,
            'attendanceTypes' => TeacherAttendanceModel::TYPES,
            'departments'     => $departments,
        ]);
    }

    public function exportEmployeeReport(Request $request)
    {
        $rows = $this->employeeReportQuery($request)
            ->orderByDesc('teacher_attendances.attendance_date')->orderByDesc('teacher_attendances.id')
            ->get()
            ->map(fn ($row) => [
                trim($row->teacher_name . ' ' . $row->teacher_last_name),
                $row->teacher_email ?: '—',
                $row->dept_name ?: '—',
                TeacherAttendanceModel::typeMeta((int) $row->attendance_type)['label'],
                Carbon::parse($row->attendance_date)->format('Y-m-d'),
                $row->remarks ?: '—',
                trim(($row->created_name ?? '') . ' ' . ($row->created_last_name ?? '')) ?: '—',
                Carbon::parse($row->created_at)->format('Y-m-d H:i'),
            ]);

        return ExportHelper::download(
            $rows,
            ['Employee', 'Email', 'Department', 'Status', 'Attendance Date', 'Remarks', 'Marked By', 'Recorded On'],
            'employee-attendance-report',
            $request->get('format', 'csv')
        );
    }

    // ══════════════════════════════════════════════════════════════════════════
    // HE SUBJECT-WISE ATTENDANCE (new)
    // ══════════════════════════════════════════════════════════════════════════

    public function heSubjectAttendance(Request $request)
    {
        abort_unless(tenant()->hasFeature('higher_education'), 404);

        $programs = HEProgram::getActive();
        $batches  = $request->filled('program_id') ? HEBatch::forProgram((int) $request->program_id) : collect();
        $levels   = $request->filled('program_id') ? ProgramLevel::where('program_id', $request->program_id)->orderBy('level_number')->get() : collect();
        $subjects = $request->filled('level_id') ? Subject::where('program_level_id', $request->level_id)->where('is_delete', 0)->orderBy('name')->get() : collect();

        $students = collect();
        $existingAttendance = collect();

        if ($request->filled(['program_id', 'subject_id', 'attendance_date'])) {
            $programId = (int) $request->program_id;
            $batchId   = $request->filled('batch_id') ? (int) $request->batch_id : null;
            $students  = User::where('user_type', 3)->where('status', 1)->where('is_delete', 0)
                ->whereHas('programEnrollments', fn ($q) => $q
                    ->where('program_id', $programId)->where('status', 'active')
                    ->when($batchId, fn ($q2) => $q2->where('batch_id', $batchId))
                )->orderBy('name')->get();

            $existingAttendance = HESubjectAttendance::where('subject_id', $request->subject_id)
                ->whereDate('attendance_date', $request->attendance_date)
                ->get()
                ->keyBy('student_id');
        }

        return view('tenant.sms.admin.attendance.he_subject_attendance', compact(
            'programs', 'batches', 'levels', 'subjects', 'students', 'existingAttendance'
        ));
    }

    public function saveHeSubjectAttendance(Request $request): JsonResponse
    {
        abort_unless(tenant()->hasFeature('higher_education'), 404);

        $data = $request->validate([
            'student_id'      => ['required', 'integer', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))->where('user_type', 3)->where('status', 1)->where('is_delete', 0)],
            'subject_id'      => ['required', 'integer'],
            'program_id'      => ['required', 'integer'],
            'batch_id'        => ['nullable', 'integer'],
            'level_id'        => ['nullable', 'integer'],
            'attendance_date' => ['required', 'date'],
            'attendance_type' => ['required', 'integer', Rule::in(self::TYPES)],
            'remarks'         => ['nullable', 'string', 'max:500'],
        ]);

        HESubjectAttendance::updateOrCreate(
            [
                'tenant_id'       => tenant('id'),
                'student_id'      => $data['student_id'],
                'subject_id'      => $data['subject_id'],
                'attendance_date' => $data['attendance_date'],
            ],
            [
                'program_id'      => $data['program_id'],
                'batch_id'        => $data['batch_id'] ?? null,
                'level_id'        => $data['level_id'] ?? null,
                'attendance_type' => $data['attendance_type'],
                'remarks'         => $data['remarks'] ?? null,
                'created_by'      => Auth::id(),
            ]
        );

        // ── 75% rule — return updated rate for this student+subject ──────
        $rateFrom = Carbon::now()->startOfYear()->toDateString();
        $rate     = HESubjectAttendance::attendanceRate($data['student_id'], $data['subject_id'], $rateFrom);

        return response()->json([
            'message'         => 'Subject attendance saved.',
            'attendance_rate' => $rate,
            'at_risk'         => $rate < 75,
        ]);
    }

    /**
     * AJAX: per-subject attendance summary for a student (for student portal).
     */
    public function heStudentSubjectSummary(Request $request): JsonResponse
    {
        abort_unless(tenant()->hasFeature('higher_education'), 404);

        $user      = auth()->user();
        $studentId = (int) ($request->get('student_id', $user->id));

        // Authorization: same IDOR guard as calendarData
        if ((int) $user->user_type === 3 && $studentId !== (int) $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }
        if ((int) $user->user_type === 4) {
            $owned = $user->students()->where('users.id', $studentId)->exists();
            if (! $owned) return response()->json(['error' => 'Forbidden'], 403);
        }
        if (! User::where('id', $studentId)->where('tenant_id', tenant('id'))->where('user_type', 3)->exists()) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $programId = $request->filled('program_id') ? (int) $request->program_id : null;
        $from      = Carbon::now()->startOfYear()->toDateString();

        $summary = HESubjectAttendance::studentSubjectSummary($studentId, $programId, $from);

        $subjectIds = array_keys($summary);
        $subjects   = Subject::whereIn('id', $subjectIds)->get(['id', 'name', 'code'])->keyBy('id');

        $rows = [];
        foreach ($summary as $subjectId => $stat) {
            $rows[] = [
                'subject_id'   => $subjectId,
                'subject_name' => $subjects[$subjectId]?->name ?? 'Unknown',
                'subject_code' => $subjects[$subjectId]?->code ?? '',
                'total'        => $stat['total'],
                'attended'     => $stat['attended'],
                'rate'         => $stat['rate'],
                'at_risk'      => $stat['rate'] < 75,
            ];
        }

        return response()->json(['subjects' => $rows]);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // AT-RISK ATTENDANCE WIDGET (new)
    // ══════════════════════════════════════════════════════════════════════════

    public function atRiskAlert(Request $request)
    {
        $request->validate([
            'threshold' => ['nullable', 'integer', 'min:1', 'max:100'],
            'from'      => ['nullable', 'date', 'before_or_equal:today'],
            'to'        => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $threshold = (int) $request->get('threshold', 75);
        $from      = $request->get('from', now()->startOfMonth()->toDateString());
        $to        = $request->get('to', now()->toDateString());

        $atRisk    = $this->atRiskStudents($from, $to, $threshold);

        return view('tenant.sms.admin.attendance.at_risk', compact('atRisk', 'threshold', 'from', 'to'));
    }

    // ══════════════════════════════════════════════════════════════════════════
    // STUDENT / PARENT PORTAL
    // ══════════════════════════════════════════════════════════════════════════

    public function studentPortal(Request $request)
    {
        $user      = auth()->user();
        $studentId = $user->user_type === 4 ? (int) $request->get('student_id', 0) : $user->id;

        // Parent must own this student
        if ($user->user_type === 4 && $studentId) {
            $owned = $user->students()->where('users.id', $studentId)->exists();
            if (! $owned) abort(403);
        }

        $month = $request->get('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) $month = now()->format('Y-m');
        [$year, $mon] = explode('-', $month);
        $from = Carbon::createFromDate((int)$year, (int)$mon, 1)->startOfMonth()->toDateString();
        $to   = Carbon::createFromDate((int)$year, (int)$mon, 1)->endOfMonth()->toDateString();

        // Monthly summary
        $summary = StudentAttendanceModel::getSummary($studentId, $from, $to);
        $total   = array_sum($summary);
        $attended = ($summary['Present'] ?? 0) + ($summary['Late'] ?? 0);
        $rate    = $total > 0 ? round($attended / $total * 100, 1) : 0;

        // Calendar data
        $calendarRows = StudentAttendanceModel::where('student_id', $studentId)
            ->whereBetween('attendance_date', [$from, $to])
            ->get(['attendance_date', 'attendance_type', 'remarks'])
            ->mapWithKeys(fn ($r) => [
                Carbon::parse($r->attendance_date)->format('Y-m-d') => [
                    'type'    => (int) $r->attendance_type,
                    'color'   => StudentAttendanceModel::typeMeta($r->attendance_type)['color'],
                    'label'   => StudentAttendanceModel::typeMeta($r->attendance_type)['label'],
                    'remarks' => $r->remarks,
                ],
            ]);

        $students = $user->user_type === 4 ? $user->students()->where('is_delete', 0)->get() : collect();

        $heEnabled = tenant()->hasFeature('higher_education');

        return view('tenant.sms.admin.attendance.student_portal', compact(
            'studentId', 'month', 'from', 'to',
            'summary', 'total', 'attended', 'rate',
            'calendarRows', 'students', 'heEnabled'
        ));
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PRIVATE HELPERS
    // ══════════════════════════════════════════════════════════════════════════

    private function atRiskStudents(string $from, string $to, int $threshold = 75): \Illuminate\Support\Collection
    {
        // Per-student aggregate: total marked days + attended days
        // Using per-student total avoids the wrong-denominator bug for mid-period enrollees
        $statsMap = StudentAttendanceModel::selectRaw(
                'student_id,
                 COUNT(*) as total_days,
                 SUM(attendance_type IN (1,3)) as attended'
            )
            ->whereBetween('attendance_date', [$from, $to])
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        if ($statsMap->isEmpty()) return collect();

        return User::where('user_type', 3)->where('is_delete', 0)->where('status', 1)
            ->whereIn('id', $statsMap->keys())   // only students who have attendance records
            ->with('myClass')
            ->get()
            ->map(function ($student) use ($statsMap, $threshold) {
                $stat     = $statsMap[$student->id] ?? null;
                if (! $stat || (int) $stat->total_days === 0) return null;
                $attended = (int) $stat->attended;
                $total    = (int) $stat->total_days;
                $rate     = round($attended / $total * 100, 1);

                return [
                    'student'  => $student,
                    'attended' => $attended,
                    'total'    => $total,
                    'rate'     => $rate,
                ];
            })
            ->filter(fn ($r) => $r !== null && $r['rate'] < $threshold)
            ->sortBy('rate')
            ->values();
    }

    private function studentReportQuery(Request $request, ?\App\Services\TeacherScopeService $scope = null)
    {
        return StudentAttendanceModel::query()
            ->select(
                'student_attendances.*',
                'classes.name as class_name',
                'class_sections.name as section_name',
                'student.name as student_name',
                'student.last_name as student_last_name',
                'created_by.name as created_name',
                'created_by.last_name as created_last_name'
            )
            ->leftJoin('classes', 'classes.id', '=', 'student_attendances.class_id')   // LEFT: HE students may have class_id=0
            ->join('users as student', 'student.id', '=', 'student_attendances.student_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'student.section_id')
            ->leftJoin('users as created_by', 'created_by.id', '=', 'student_attendances.created_by')
            ->when($scope, function ($q) use ($scope) {
                $sectionIds = $scope->assignedSectionIds();
                $classIds   = $scope->assignedClassIds();
                $q->where(function ($q2) use ($sectionIds, $classIds) {
                    if ($sectionIds) $q2->orWhereIn('student.section_id', $sectionIds);
                    if ($classIds)   $q2->orWhere(fn ($q3) => $q3->whereIn('student_attendances.class_id', $classIds)->whereNull('student.section_id'));
                });
            })
            ->when($request->filled('class_id'), fn ($q) => $q->where('student_attendances.class_id', $request->class_id))
            ->when($request->filled('section_id'), fn ($q) => $q->where('student.section_id', $request->section_id))
            ->when($request->filled('student_name'), function ($q) use ($request) {
                $search = $request->student_name;
                $q->where(fn ($inner) => $inner
                    ->where('student.name', 'like', "%{$search}%")
                    ->orWhere('student.last_name', 'like', "%{$search}%"));
            })
            ->when($request->filled('start_attendance_date'), fn ($q) => $q->whereDate('student_attendances.attendance_date', '>=', $request->start_attendance_date))
            ->when($request->filled('end_attendance_date'), fn ($q) => $q->whereDate('student_attendances.attendance_date', '<=', $request->end_attendance_date))
            ->when($request->filled('attendance_type'), fn ($q) => $q->where('student_attendances.attendance_type', $request->attendance_type));
    }

    private function employeeReportQuery(Request $request)
    {
        return TeacherAttendanceModel::query()
            ->select(
                'teacher_attendances.*',
                'teacher.name as teacher_name',
                'teacher.last_name as teacher_last_name',
                'teacher.email as teacher_email',
                'dept.name as dept_name',
                'created_by.name as created_name',
                'created_by.last_name as created_last_name'
            )
            ->join('users as teacher', 'teacher.id', '=', 'teacher_attendances.teacher_id')
            ->leftJoin('departments as dept', 'dept.id', '=', 'teacher.department_id')
            ->leftJoin('users as created_by', 'created_by.id', '=', 'teacher_attendances.created_by')
            ->when($request->filled('department_id'), fn ($q) => $q->where('teacher.department_id', $request->department_id))
            ->when($request->filled('teacher_name'), function ($q) use ($request) {
                $search = $request->teacher_name;
                $q->where(fn ($inner) => $inner
                    ->where('teacher.name', 'like', "%{$search}%")
                    ->orWhere('teacher.last_name', 'like', "%{$search}%"));
            })
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('teacher_attendances.attendance_date', '>=', $request->start_date))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('teacher_attendances.attendance_date', '<=', $request->end_date))
            ->when($request->filled('attendance_date'), fn ($q) => $q->whereDate('teacher_attendances.attendance_date', $request->attendance_date))
            ->when($request->filled('attendance_type'), fn ($q) => $q->where('teacher_attendances.attendance_type', $request->attendance_type));
    }

    private function studentDailySummary(Request $request): array
    {
        if (! $request->filled(['class_id', 'attendance_date'])) {
            return $this->emptySummary();
        }

        $selectedClass = ClassModel::with('activeSections')->find($request->class_id);
        if ($selectedClass?->activeSections?->count() && ! $request->filled('section_id')) {
            return $this->emptySummary();
        }

        $total = User::where('user_type', 3)->where('class_id', $request->class_id)
            ->when($request->filled('section_id'), fn ($q) => $q->where('section_id', $request->section_id))
            ->where('is_delete', 0)->where('status', 1)->count();

        $attendanceQuery = StudentAttendanceModel::where('class_id', $request->class_id)
            ->whereDate('attendance_date', $request->attendance_date)
            ->when($request->filled('section_id'), function ($query) use ($request) {
                $query->whereHas('student', fn ($student) => $student->where('section_id', $request->section_id));
            });

        $summary = $this->summaryFromQuery($attendanceQuery);
        $summary['total_people'] = $total;
        $summary['unmarked'] = max(0, $total - $summary['marked']);

        return $summary;
    }

    private function employeeDailySummary(Request $request): array
    {
        if (! $request->filled('attendance_date')) {
            return $this->emptySummary();
        }

        $total = User::where('user_type', 2)->where('is_delete', 0)->where('status', 1)->count();

        $summary = $this->summaryFromQuery(
            TeacherAttendanceModel::whereDate('attendance_date', $request->attendance_date)
        );
        $summary['total_people'] = $total;
        $summary['unmarked'] = max(0, $total - $summary['marked']);

        return $summary;
    }

    private function summaryFromQuery($query): array
    {
        $countQuery = clone $query;
        $countQuery->getQuery()->columns = null;
        $countQuery->getQuery()->orders  = null;

        $counts = $countQuery
            ->selectRaw('attendance_type, count(*) as total')
            ->groupBy('attendance_type')
            ->pluck('total', 'attendance_type');

        $summary = $this->emptySummary();
        foreach (self::TYPES as $type) {
            $summary['types'][$type] = (int) ($counts[$type] ?? 0);
        }
        $summary['marked'] = array_sum($summary['types']);

        return $summary;
    }

    private function emptySummary(): array
    {
        return [
            'total_people' => 0,
            'marked'       => 0,
            'unmarked'     => 0,
            'types'        => array_fill_keys(self::TYPES, 0),
        ];
    }
}
