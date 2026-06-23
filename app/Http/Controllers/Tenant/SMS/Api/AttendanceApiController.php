<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Events\StudentMarkedAbsent;
use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Models\StudentAttendanceModel;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/attendance
     * - Student: returns their own attendance records
     * - Parent:  returns attendance for each of their children
     * - Teacher/Admin: requires ?class_id= (optionally ?section_id=)
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Date filters — default to current month
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to   = $request->input('to',   now()->endOfMonth()->toDateString());

        // Parent with ?student_id= → single-child view (same as student view)
        if ((int) $user->user_type === 4 && $request->filled('student_id')) {
            return $this->studentAttendance((int) $request->input('student_id'), $from, $to);
        }

        return match ((int) $user->user_type) {
            3       => $this->studentAttendance($user->id, $from, $to),
            4       => $this->parentAttendance($user, $from, $to),
            1, 2    => $this->staffAttendance($request, $from, $to),
            default => $this->error('Attendance not available for your role.', 403),
        };
    }

    /**
     * GET /api/v1/attendance/summary
     * Returns attendance percentage and breakdown counts for a student.
     */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $studentId = match ((int) $user->user_type) {
            3       => $user->id,
            default => (int) $request->input('student_id', 0),
        };

        if (! $studentId) {
            return $this->error('student_id is required.', 422);
        }

        $records = StudentAttendanceModel::where('student_id', $studentId)->get();

        $total   = $records->count();
        $present = $records->where('attendance_type', 1)->count();
        $absent  = $records->where('attendance_type', 2)->count();
        $late    = $records->where('attendance_type', 3)->count();
        $halfDay = $records->where('attendance_type', 4)->count();

        return $this->success([
            'student_id'            => $studentId,
            'total_days'            => $total,
            'present'               => $present,
            'absent'                => $absent,
            'late'                  => $late,
            'half_day'              => $halfDay,
            'attendance_percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
        ]);
    }

    /**
     * POST /api/v1/attendance/mark
     * Teacher / Admin marks attendance for their class.
     * Body: { class_id, section_id, date, attendance: [{student_id, type}] }
     * `type` accepts integer (1-4) or string (present/absent/late/half_day).
     */
    public function mark(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('You do not have permission to mark attendance.', 403);
        }

        $request->validate([
            'class_id'                => ['required', 'integer'],
            'section_id'              => ['nullable', 'integer'],
            'date'                    => ['required', 'date'],
            'attendance'              => ['required', 'array', 'min:1'],
            'attendance.*.student_id'    => ['required', 'integer'],
            'attendance.*.type'          => ['required'],
            'attendance.*.check_in_time' => ['nullable', 'string'],
        ]);

        // 'auto' lets a time-aware client (mobile/biometric check-in) defer the
        // Present-vs-Late decision to the school's cutoff + grace settings.
        $typeMap   = ['present' => 1, 'absent' => 2, 'late' => 3, 'half_day' => 4, 'auto' => 1];
        $date      = $request->input('date');
        $classId   = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $records   = $request->input('attendance');
        $policy    = app(\App\Services\Attendance\AttendancePolicy::class);

        $saved = 0;
        foreach ($records as $record) {
            $type = $record['type'];
            if (! is_int($type)) {
                $type = $typeMap[strtolower((string) $type)] ?? 1;
            }

            // When a check-in time is supplied for a present-type mark, let the
            // school's cutoff_time + late_threshold decide Present vs Late.
            if (! empty($record['check_in_time']) && in_array($type, [1, 3], true)) {
                try {
                    $type = $policy->statusForCheckIn(\Carbon\Carbon::parse($record['check_in_time']));
                } catch (\Throwable) {
                    // unparseable time — keep the client-supplied type
                }
            }

            StudentAttendanceModel::updateOrCreate(
                [
                    'student_id'      => $record['student_id'],
                    'class_id'        => $classId,
                    'attendance_date' => $date,
                ],
                [
                    'tenant_id'       => tenant('id'),
                    'attendance_type' => $type,
                    'created_by'      => $user->id,
                ]
            );

            // Fire parent notification when student is marked Absent (type 2)
            // Reuses the same event + listener as the web controller — parents get
            // push regardless of whether the teacher used the web or mobile app.
            if ($type === 2) {
                $student = User::find($record['student_id']);
                if ($student) {
                    event(new StudentMarkedAbsent($student, $date));
                }
            }

            $saved++;
        }

        return $this->success(['marked' => $saved], "Attendance saved for {$saved} student(s).");
    }

    /**
     * GET /api/v1/attendance/overview
     * Admin / Principal — school-wide attendance for a given date (default: today).
     * Does NOT require class_id. Returns totals + per-class breakdown + recent records.
     */
    public function overview(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            if (! in_array((int) $user->user_type, [1, 2]) &&
                ! in_array($user->designation ?? '', ['principal', 'vice_principal'])) {
                return $this->error('Not authorised.', 403);
            }

            $date = $request->input('date', now()->toDateString());

            // Join attendance with users + classes + sections
            // section_id lives on the student (users.section_id), not on the attendance row
            $records = StudentAttendanceModel::join('users',         'users.id',          '=', 'student_attendances.student_id')
                ->join('classes',         'classes.id',         '=', 'student_attendances.class_id')
                ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
                ->where('student_attendances.attendance_date', $date)
                ->where('users.is_delete', 0)
                ->select(
                    'student_attendances.student_id',
                    'student_attendances.attendance_type',
                    'student_attendances.class_id',
                    'users.section_id',
                    'users.name',
                    'users.last_name',
                    'users.roll_number',
                    'classes.name as class_name',
                    'class_sections.name as section_name'
                )
                ->get();

            $total   = $records->count();
            $present = $records->where('attendance_type', 1)->count();
            $absent  = $records->where('attendance_type', 2)->count();
            $late    = $records->where('attendance_type', 3)->count();

            // Per-class summary
            $byClass = $records->groupBy('class_id')->map(function ($gr) {
                $first = $gr->first();
                return [
                    'class_id'   => $first->class_id,
                    'class_name' => $first->class_name,
                    'total'      => $gr->count(),
                    'present'    => $gr->where('attendance_type', 1)->count(),
                    'absent'     => $gr->where('attendance_type', 2)->count(),
                    'late'       => $gr->where('attendance_type', 3)->count(),
                ];
            })->values();

            // Recent records (first 60 for display)
            $typeLabels = [1 => 'present', 2 => 'absent', 3 => 'late', 4 => 'half_day'];
            $recent = $records->take(60)->map(fn ($r) => [
                'student_id'   => $r->student_id,
                'name'         => trim($r->name . ' ' . ($r->last_name ?? '')),
                'roll_number'  => $r->roll_number,
                'class_name'   => $r->class_name,
                'section_name' => $r->section_name,
                'status'       => $typeLabels[(int) $r->attendance_type] ?? 'unknown',
            ]);

            return $this->success([
                'date'           => $date,
                'total'          => $total,
                'present'        => $present,
                'absent'         => $absent,
                'late'           => $late,
                'percentage'     => $total > 0 ? round(($present / $total) * 100, 1) : 0,
                'by_class'       => $byClass,
                'recent_records' => $recent,
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch attendance overview: ' . $e->getMessage(), 500);
        }
    }

    // ── Private helpers ──────────────────────────────────────────────

    private function studentAttendance(int $studentId, string $from, string $to): JsonResponse
    {
        $records = StudentAttendanceModel::where('student_id', $studentId)
            ->whereBetween('attendance_date', [$from, $to])
            ->orderBy('attendance_date')
            ->get();

        return $this->success([
            'student_id' => $studentId,
            'from'       => $from,
            'to'         => $to,
            'records'    => AttendanceResource::collection($records),
        ]);
    }

    private function parentAttendance(object $user, string $from, string $to): JsonResponse
    {
        $children = User::getMyStudent($user->id);

        $data = $children->map(function ($child) use ($from, $to) {
            $records = StudentAttendanceModel::where('student_id', $child->id)
                ->whereBetween('attendance_date', [$from, $to])
                ->orderBy('attendance_date')
                ->get();

            $total   = $records->count();
            $present = $records->where('attendance_type', 1)->count();

            return [
                'student_id'            => $child->id,
                'student_name'          => trim($child->name . ' ' . ($child->last_name ?? '')),
                'class_name'            => $child->class_name ?? null,
                'attendance_percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
                'records'               => AttendanceResource::collection($records),
            ];
        });

        return $this->success(['from' => $from, 'to' => $to, 'children' => $data]);
    }

    private function staffAttendance(Request $request, string $from, string $to): JsonResponse
    {
        $request->validate(['class_id' => ['required', 'integer']]);

        $query = StudentAttendanceModel::where('class_id', $request->input('class_id'))
            ->whereBetween('attendance_date', [$from, $to])
            ->orderBy('attendance_date');

        if ($request->filled('section_id')) {
            $query->where('section_id', $request->input('section_id'));
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->input('student_id'));
        }

        return $this->success(AttendanceResource::collection($query->get()));
    }
}
