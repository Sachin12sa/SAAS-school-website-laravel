<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\StudentAttendanceModel;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/attendance
     * - Student: returns their own attendance records
     * - Parent:  returns attendance for their children
     * - Teacher/Admin: requires ?student_id= or ?class_id=&section_id=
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
            1, 2, 5 => $this->staffAttendance($request, $from, $to),
            default => $this->error('Attendance not available for your role.', 403),
        };
    }

    /**
     * GET /api/v1/attendance/summary
     * Returns attendance percentage and breakdown counts.
     */
    public function summary(Request $request): JsonResponse
    {
        $user     = $request->user();
        $studentId = match ((int) $user->user_type) {
            3 => $user->id,
            4 => (int) $request->input('student_id', 0),
            default => (int) $request->input('student_id', 0),
        };

        if (! $studentId) {
            return $this->error('student_id is required.', 422);
        }

        $records = StudentAttendanceModel::where('student_id', $studentId)->get();

        $total   = $records->count();
        $present = $records->where('attendance_type', 'present')->count();
        $absent  = $records->where('attendance_type', 'absent')->count();
        $late    = $records->where('attendance_type', 'late')->count();
        $holiday = $records->where('attendance_type', 'holiday')->count();

        return $this->success([
            'student_id'            => $studentId,
            'total_days'            => $total,
            'present'               => $present,
            'absent'                => $absent,
            'late'                  => $late,
            'holiday'               => $holiday,
            'attendance_percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
        ]);
    }

    /**
     * POST /api/v1/attendance/mark
     * Teacher marks attendance for their class.
     * Body: { class_id, section_id, date, attendance: [{student_id, type}] }
     */
    public function mark(Request $request): JsonResponse
    {
        $user = $request->user();

        // Only teachers and admins can mark attendance
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('You do not have permission to mark attendance.', 403);
        }

        $request->validate([
            'class_id'        => ['required', 'integer'],
            'section_id'      => ['nullable', 'integer'],
            'date'            => ['required', 'date'],
            'attendance'      => ['required', 'array', 'min:1'],
            'attendance.*.student_id' => ['required', 'integer'],
            'attendance.*.type'       => ['required', 'in:present,absent,late,holiday'],
        ]);

        $date      = $request->input('date');
        $classId   = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $records   = $request->input('attendance');

        $saved = 0;
        foreach ($records as $record) {
            StudentAttendanceModel::updateOrCreate(
                [
                    'student_id'      => $record['student_id'],
                    'class_id'        => $classId,
                    'attendance_date' => $date,
                ],
                [
                    'tenant_id'       => tenant('id'),
                    'attendance_type' => $record['type'],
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
            ->get(['id', 'attendance_date', 'attendance_type']);

        return $this->success([
            'student_id' => $studentId,
            'from'       => $from,
            'to'         => $to,
            'records'    => $records,
        ]);
    }

    private function parentAttendance($user, string $from, string $to): JsonResponse
    {
        $children = User::getMyStudent($user->id);

        $data = $children->map(function ($child) use ($from, $to) {
            $records = StudentAttendanceModel::where('student_id', $child->id)
                ->whereBetween('attendance_date', [$from, $to])
                ->orderBy('attendance_date')
                ->get(['id', 'attendance_date', 'attendance_type']);

            $total   = $records->count();
            $present = $records->where('attendance_type', 'present')->count();

            return [
                'student_id'            => $child->id,
                'student_name'          => trim($child->name . ' ' . ($child->last_name ?? '')),
                'class_name'            => $child->class_name ?? null,
                'attendance_percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
                'records'               => $records,
            ];
        });

        return $this->success(['from' => $from, 'to' => $to, 'children' => $data]);
    }

    private function staffAttendance(Request $request, string $from, string $to): JsonResponse
    {
        $request->validate([
            'class_id' => ['required', 'integer'],
        ]);

        $query = StudentAttendanceModel::where('class_id', $request->input('class_id'))
            ->whereBetween('attendance_date', [$from, $to])
            ->orderBy('attendance_date');

        if ($request->filled('section_id')) {
            // Join users to filter by section
            $query->whereHas('student', fn($q) => $q->where('section_id', $request->input('section_id')));
        }

        return $this->success($query->get());
    }
}
