<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Helpers\ExportHelper;
use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\HigherEd\Batch as HEBatch;
use App\Models\HigherEd\Program as HEProgram;
use App\Models\StudentAttendanceModel;
use App\Models\TeacherAttendanceModel;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    private const TYPES = [1, 2, 3, 4];

    public function studentAttendance(Request $request)
    {
        $request->validate([
            'class_id' => ['nullable', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))],
            'section_id' => ['nullable', 'integer', Rule::exists('class_sections', 'id')->where('tenant_id', tenant('id'))],
            'attendance_date' => ['nullable', 'date'],
        ]);

        // Employee scope — restrict class list to assigned classes only
        $user = auth()->user();
        if ($user->user_type === 2) {
            $scope    = $user->teacherScope();
            $classIds = $scope->assignedClassIds();
            $getClass = ClassModel::with('activeSections')
                ->whereIn('id', $classIds)
                ->orderBy('name')->get();
        } else {
            $getClass = ClassModel::getClass();
        }

        $selectedClass    = $request->filled('class_id') ? $getClass->firstWhere('id', (int) $request->class_id) : null;
        $classHasSections = (bool) ($selectedClass?->activeSections?->count());
        $isHE             = $request->input('he_mode') === 'higher_ed';

        $getStudent = collect();
        if ($isHE && $request->filled('program_id') && $request->filled('attendance_date')) {
            $programId = (int) $request->program_id;
            $batchId   = $request->filled('batch_id') ? (int) $request->batch_id : null;
            $getStudent = User::where('user_type', 3)
                ->where('status', 1)
                ->where('is_delete', 0)
                ->whereHas('programEnrollments', fn ($q) => $q
                    ->where('program_id', $programId)
                    ->where('status', 'active')
                    ->when($batchId, fn ($q2) => $q2->where('batch_id', $batchId))
                )
                ->orderBy('name')
                ->get();
        } elseif ($request->filled(['class_id', 'attendance_date'])) {
            // Employee: must own this class
            if ($user->user_type === 2 && ! in_array((int) $request->class_id, $scope->assignedClassIds())) {
                abort(403, 'You are not assigned to this class.');
            }
            if (! $classHasSections || $request->filled('section_id')) {
                $getStudent = User::getStudentClass((int) $request->class_id, $request->filled('section_id') ? (int) $request->section_id : null)
                    ->where('status', 1)
                    ->values();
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
        ]);
    }

    public function saveStudentAttendance(Request $request): JsonResponse
    {
        $isHE = $request->input('he_mode') === 'higher_ed';

        $rules = [
            'student_id'      => ['required', 'integer', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))->where('user_type', 3)->where('status', 1)->where('is_delete', 0)],
            'attendance_date' => ['required', 'date'],
            'attendance_type' => ['required', 'integer', Rule::in(self::TYPES)],
        ];

        if (! $isHE) {
            $rules['class_id']   = ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))];
            $rules['section_id'] = ['nullable', 'integer', Rule::exists('class_sections', 'id')->where('tenant_id', tenant('id'))];
        } else {
            $rules['program_id'] = ['nullable', 'integer'];
        }

        $data = $request->validate($rules);

        // Employee scope — verify this student is in an assigned section
        $user = auth()->user();
        if ($user->user_type === 2 && ! $user->teacherScope()->canAccessStudent((int) $data['student_id'])) {
            return response()->json(['error' => 'Forbidden — student not in your assigned sections.'], 403);
        }

        if (! $isHE) {
            $studentQuery = User::where('id', $data['student_id'])
                ->where('class_id', $data['class_id'])
                ->where('user_type', 3)
                ->where('status', 1)
                ->where('is_delete', 0);

            if (! empty($data['section_id'])) {
                $studentQuery->where('section_id', $data['section_id']);
            }

            if (! $studentQuery->exists()) {
                throw ValidationException::withMessages([
                    'student_id' => 'Student does not belong to the selected class or section.',
                ]);
            }
        }

        // For Higher Ed students, class_id stored as null — use student's own class_id (may be null)
        $student  = User::find($data['student_id']);
        $classId  = $isHE ? ($student->class_id ?? null) : $data['class_id'];

        StudentAttendanceModel::updateOrCreate(
            [
                'tenant_id'       => tenant('id'),
                'student_id'      => $data['student_id'],
                'class_id'        => $classId ?? 0,
                'attendance_date' => $data['attendance_date'],
            ],
            [
                'attendance_type' => $data['attendance_type'],
                'created_by'      => Auth::id(),
            ]
        );

        return response()->json([
            'message' => 'Attendance saved.',
            'summary' => $this->studentDailySummary($request),
        ]);
    }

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
            'getClass'         => $getClass,
            'getSections'      => $request->filled('class_id')
                ? ClassSectionModel::getSectionsByClass((int) $request->class_id)
                : collect(),
            'getRecord'        => $query->orderByDesc('student_attendances.attendance_date')
                ->orderByDesc('student_attendances.id')
                ->paginate(20),
            'summary'          => $summary,
            'attendanceTypes'  => StudentAttendanceModel::TYPES,
        ]);
    }

    public function exportStudentReport(Request $request)
    {
        $user  = auth()->user();
        $scope = $user->user_type === 2 ? $user->teacherScope() : null;

        $rows = $this->studentReportQuery($request, $scope)
            ->orderByDesc('student_attendances.attendance_date')
            ->orderByDesc('student_attendances.id')
            ->get()
            ->map(fn ($row) => [
                trim($row->student_name . ' ' . $row->student_last_name),
                $row->class_name,
                $row->section_name ?: '—',
                StudentAttendanceModel::typeMeta((int) $row->attendance_type)['label'],
                \Carbon\Carbon::parse($row->attendance_date)->format('Y-m-d'),
                trim(($row->created_name ?? '') . ' ' . ($row->created_last_name ?? '')) ?: '—',
                \Carbon\Carbon::parse($row->created_at)->format('Y-m-d H:i'),
            ]);

        return ExportHelper::download(
            $rows,
            ['Student', 'Class', 'Section', 'Status', 'Attendance Date', 'Marked By', 'Recorded On'],
            'student-attendance-report',
            $request->get('format', 'csv')
        );
    }

    public function employeeAttendance(Request $request)
    {
        $request->validate([
            'attendance_date' => ['nullable', 'date'],
        ]);

        $getTeacher = collect();
        if ($request->filled('attendance_date')) {
            $getTeacher = User::with(['department', 'designation'])
                ->where('user_type', 2)
                ->where('is_delete', 0)
                ->where('status', 1)
                ->orderBy('name')
                ->get();
        }

        return view('tenant.sms.admin.attendance.teacher_attendance', [
            'getTeacher' => $getTeacher,
            'summary' => $this->employeeDailySummary($request),
            'attendanceTypes' => TeacherAttendanceModel::TYPES,
        ]);
    }

    public function saveEmployeeAttendance(Request $request): JsonResponse
    {
        $data = $request->validate([
            'teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))->where('user_type', 2)->where('status', 1)->where('is_delete', 0)],
            'attendance_date' => ['required', 'date'],
            'attendance_type' => ['required', 'integer', Rule::in(self::TYPES)],
        ]);

        TeacherAttendanceModel::updateOrCreate(
            [
                'tenant_id' => tenant('id'),
                'teacher_id' => $data['teacher_id'],
                'attendance_date' => $data['attendance_date'],
            ],
            [
                'attendance_type' => $data['attendance_type'],
                'created_by' => Auth::id(),
            ]
        );

        return response()->json([
            'message' => 'Employee attendance saved.',
            'summary' => $this->employeeDailySummary($request),
        ]);
    }

    public function employeeReport(Request $request)
    {
        $query = $this->employeeReportQuery($request);
        $summary = $this->summaryFromQuery(clone $query);

        return view('tenant.sms.admin.attendance.teacher_attendance_report', [
            'getRecord' => $query->orderByDesc('teacher_attendances.attendance_date')
                ->orderByDesc('teacher_attendances.id')
                ->paginate(20),
            'summary' => $summary,
            'attendanceTypes' => TeacherAttendanceModel::TYPES,
        ]);
    }

    public function exportEmployeeReport(Request $request)
    {
        $rows = $this->employeeReportQuery($request)
            ->orderByDesc('teacher_attendances.attendance_date')
            ->orderByDesc('teacher_attendances.id')
            ->get()
            ->map(fn ($row) => [
                trim($row->teacher_name . ' ' . $row->teacher_last_name),
                $row->teacher_email ?: '—',
                TeacherAttendanceModel::typeMeta((int) $row->attendance_type)['label'],
                \Carbon\Carbon::parse($row->attendance_date)->format('Y-m-d'),
                trim(($row->created_name ?? '') . ' ' . ($row->created_last_name ?? '')) ?: '—',
                \Carbon\Carbon::parse($row->created_at)->format('Y-m-d H:i'),
            ]);

        return ExportHelper::download(
            $rows,
            ['Employee', 'Email', 'Status', 'Attendance Date', 'Marked By', 'Recorded On'],
            'employee-attendance-report',
            $request->get('format', 'csv')
        );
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
            ->join('classes', 'classes.id', '=', 'student_attendances.class_id')
            ->join('users as student', 'student.id', '=', 'student_attendances.student_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'student.section_id')
            ->leftJoin('users as created_by', 'created_by.id', '=', 'student_attendances.created_by')
            // Employee scope — restrict to assigned sections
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
                'created_by.name as created_name',
                'created_by.last_name as created_last_name'
            )
            ->join('users as teacher', 'teacher.id', '=', 'teacher_attendances.teacher_id')
            ->leftJoin('users as created_by', 'created_by.id', '=', 'teacher_attendances.created_by')
            ->when($request->filled('teacher_name'), function ($q) use ($request) {
                $search = $request->teacher_name;
                $q->where(fn ($inner) => $inner
                    ->where('teacher.name', 'like', "%{$search}%")
                    ->orWhere('teacher.last_name', 'like', "%{$search}%"));
            })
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

        $total = User::where('user_type', 3)
            ->where('class_id', $request->class_id)
            ->when($request->filled('section_id'), fn ($q) => $q->where('section_id', $request->section_id))
            ->where('is_delete', 0)
            ->where('status', 1)
            ->count();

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

        $total = User::where('user_type', 2)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->count();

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
        $countQuery->getQuery()->orders = null;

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
            'marked' => 0,
            'unmarked' => 0,
            'types' => array_fill_keys(self::TYPES, 0),
        ];
    }
}
