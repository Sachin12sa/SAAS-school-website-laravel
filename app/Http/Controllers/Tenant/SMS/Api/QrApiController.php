<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QrApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/qr/{code}
     * Look up a student by admission_number (printed on their QR card).
     * Returns profile + today's attendance status + fee summary.
     */
    public function lookup(Request $request, string $code): JsonResponse
    {
        $student = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->where(function ($q) use ($code) {
                $q->where('admission_number', $code)
                  ->orWhere('id', is_numeric($code) ? (int) $code : 0);
            })
            ->first();

        if (! $student) {
            return $this->error('Student not found for QR code: ' . $code, 404);
        }

        // Attendance percentage
        $total   = StudentAttendanceModel::where('student_id', $student->id)->count();
        $present = StudentAttendanceModel::where('student_id', $student->id)
            ->where('attendance_type', 1)->count();
        $attendancePct = $total > 0 ? round(($present / $total) * 100, 1) : 0;

        // Today's attendance status
        $todayRecord = StudentAttendanceModel::where('student_id', $student->id)
            ->whereDate('attendance_date', today())
            ->first();

        $todayStatus = null;
        if ($todayRecord) {
            $todayStatus = match ((int) $todayRecord->attendance_type) {
                1 => 'present',
                2 => 'absent',
                3 => 'late',
                4 => 'half_day',
                default => null,
            };
        }

        // Pending fees
        $pendingFeeTotal = StudentFee::where('student_id', $student->id)
            ->where('is_delete', 0)
            ->where('status', '!=', 'paid')
            ->sum('final_amount');

        return $this->success([
            'id'                   => $student->id,
            'name'                 => trim($student->name . ' ' . ($student->last_name ?? '')),
            'initials'             => strtoupper(substr($student->name, 0, 1) . substr($student->last_name ?? $student->name, 0, 1)),
            'admission_number'     => $student->admission_number,
            'roll_number'          => $student->roll_number,
            'class_name'           => $student->classModel?->name ?? null,
            'section_name'         => $student->sectionModel?->name ?? null,
            'avatar'               => $student->profileUrl(),
            'attendance_percentage'=> $attendancePct,
            'today_status'         => $todayStatus,     // null | present | absent | late | half_day
            'pending_fee_total'    => (float) $pendingFeeTotal,
            'fee_status'           => $pendingFeeTotal > 0 ? 'due' : 'clear',
        ]);
    }

    /**
     * GET /api/v1/qr/recent
     * Returns today's QR-marked attendance records for the authenticated teacher.
     * For admins: returns all of today's attendance across the school.
     */
    public function recentScans(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = StudentAttendanceModel::with(['student'])
            ->whereDate('attendance_date', today())
            ->orderByDesc('created_at')
            ->limit(20);

        // Scope to teacher's classes
        if ((int) $user->user_type === 2) {
            $scope      = $user->teacherScope();
            $sectionIds = $scope->assignedSectionIds();
            if (! empty($sectionIds)) {
                $query->whereIn('section_id', $sectionIds);
            }
        }

        $records = $query->get()->map(function ($rec) {
            $student = $rec->student;
            $typeLabel = match ((int) $rec->attendance_type) {
                1 => 'present',
                2 => 'absent',
                3 => 'late',
                4 => 'half_day',
                default => 'present',
            };
            return [
                'student_id'   => $rec->student_id,
                'name'         => $student ? trim($student->name . ' ' . ($student->last_name ?? '')) : 'Unknown',
                'initials'     => $student ? strtoupper(substr($student->name, 0, 1) . substr($student->last_name ?? $student->name, 0, 1)) : '?',
                'class_name'   => $student?->classModel?->name ?? null,
                'section_name' => $student?->sectionModel?->name ?? null,
                'roll_number'  => $student?->roll_number,
                'type'         => $typeLabel,
                'time'         => $rec->created_at?->format('g:i A'),
            ];
        });

        return $this->success(['records' => $records]);
    }

    /**
     * POST /api/v1/qr/mark
     * Mark a single student's attendance via QR scan.
     * Body: { student_id, class_id, section_id, date, type }
     * type: present | absent | late | half_day
     */
    public function mark(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('You do not have permission to mark attendance.', 403);
        }

        $request->validate([
            'student_id' => ['required', 'integer'],
            'class_id'   => ['required', 'integer'],
            'section_id' => ['nullable', 'integer'],
            'date'       => ['required', 'date'],
            'type'       => ['required', 'in:present,absent,late,half_day,1,2,3,4'],
        ]);

        $typeMap = ['present' => 1, 'absent' => 2, 'late' => 3, 'half_day' => 4];
        $type    = $request->input('type');
        $typeInt = is_numeric($type) ? (int) $type : ($typeMap[$type] ?? 1);

        StudentAttendanceModel::updateOrCreate(
            [
                'student_id'      => $request->input('student_id'),
                'class_id'        => $request->input('class_id'),
                'attendance_date' => $request->input('date'),
            ],
            [
                'tenant_id'       => tenant('id'),
                'attendance_type' => $typeInt,
                'section_id'      => $request->input('section_id'),
                'created_by'      => $user->id,
            ]
        );

        return $this->success(null, 'Attendance marked.');
    }
}
