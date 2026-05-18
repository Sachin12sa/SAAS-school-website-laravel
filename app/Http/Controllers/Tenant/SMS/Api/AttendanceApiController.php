<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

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
            'attendance.*.student_id' => ['required', 'integer'],
            'attendance.*.type'       => ['required'],
        ]);

        $typeMap   = ['present' => 1, 'absent' => 2, 'late' => 3, 'half_day' => 4];
        $date      = $request->input('date');
        $classId   = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $records   = $request->input('attendance');

        $saved = 0;
        foreach ($records as $record) {
            $type = $record['type'];
            if (! is_int($type)) {
                $type = $typeMap[$type] ?? 1;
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
                    'section_id'      => $sectionId,
                    'created_by'      => $user->id,
                ]
            );
            $saved++;
        }

        return $this->success(['marked' => $saved], "Attendance saved for {$saved} student(s).");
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
