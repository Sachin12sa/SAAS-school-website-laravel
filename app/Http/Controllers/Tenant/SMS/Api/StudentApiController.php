<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StudentResource;
use App\Models\ClassModel;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/students
     * Teacher: students in their assigned sections.
     * Admin: all students (filterable by class_id, section_id, name).
     * Student/Parent: forbidden.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (! in_array((int) $user->user_type, [1, 2])) {
                return $this->error('You do not have permission to view the student list.', 403);
            }

            $sectionIds = [];
            $classIds   = [];

            if ((int) $user->user_type === 2) {
                // Teacher — restrict to their assigned sections
                $scope      = $user->teacherScope();
                $sectionIds = $scope->assignedSectionIds();
                $classIds   = $scope->assignedClassIds();
            }

            $students = User::getStudent($sectionIds, $classIds);

            return $this->paginated($students->through(fn ($s) => new StudentResource($s)));
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch students: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/students/{id}
     * Teacher/Admin: view a specific student's profile.
     */
    public function show(int $id, Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (! in_array((int) $user->user_type, [1, 2])) {
                return $this->error('You do not have permission to view student profiles.', 403);
            }

            // Note: relationship is named myClass() NOT classModel() on the User model
            $student = User::with(['myClass', 'section'])
                ->where('user_type', 3)->where('is_delete', 0)->find($id);

            if (! $student) {
                return $this->error('Student not found.', 404);
            }

            // Call ->resolve() here so that toArray() runs INSIDE this try-catch.
            // Without resolve(), json_encode() in JsonResponse calls toArray() during
            // serialisation — any Carbon/cast exception would escape the catch block.
            $data = (new StudentResource($student))->resolve();

            return $this->success($data);
        } catch (\Throwable $e) {
            \Log::error('StudentApiController::show error', [
                'id'        => $id,
                'exception' => $e->getMessage(),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
            ]);
            return $this->error('Failed to fetch student: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/students/{id}/attendance
     * Attendance records for a specific student.
     * Returns totals, percentage, and the last 30 records.
     * NOTE: method name must match the route definition (studentAttendance).
     */
    public function studentAttendance(Request $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            if (! in_array((int) $user->user_type, [1, 2])) {
                return $this->error('You do not have permission to view attendance.', 403);
            }

            $student = User::where('user_type', 3)->where('is_delete', 0)->find($id);
            if (! $student) {
                return $this->error('Student not found.', 404);
            }

            // Audit Q3 FIX: teachers can only view attendance of their assigned students
            if ((int) $user->user_type === 2) {
                if (! $user->teacherScope()->canAccessStudent($id)) {
                    return $this->error('You do not have access to this student.', 403);
                }
            }

            $all = StudentAttendanceModel::where('student_id', $id)->get();

            $total   = $all->count();
            $present = $all->where('attendance_type', 1)->count();
            $absent  = $all->where('attendance_type', 2)->count();
            $late    = $all->where('attendance_type', 3)->count();
            $halfDay = $all->where('attendance_type', 4)->count();

            $typeLabels = [1 => 'present', 2 => 'absent', 3 => 'late', 4 => 'half_day'];

            $recent = StudentAttendanceModel::where('student_id', $id)
                ->orderByDesc('attendance_date')
                ->limit(30)
                ->get(['attendance_date', 'attendance_type'])
                ->map(fn ($r) => [
                    'date' => $r->attendance_date instanceof \Carbon\Carbon
                        ? $r->attendance_date->format('Y-m-d')
                        : (string) $r->attendance_date,
                    'type' => $typeLabels[(int) $r->attendance_type] ?? 'present',
                ]);

            return $this->success([
                'student_id'            => $id,
                'total'                 => $total,
                'present'               => $present,
                'absent'                => $absent,
                'late'                  => $late,
                'half_day'              => $halfDay,
                'percentage'            => $total > 0 ? round(($present / $total) * 100, 1) : 0,
                'recent'                => $recent,
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch attendance: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/students/{id}/fees
     * Fee summary and records for a specific student.
     */
    public function studentFees(Request $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            if (! in_array((int) $user->user_type, [1, 2, 5])) {
                return $this->error('You do not have permission to view fee records.', 403);
            }

            $student = User::where('user_type', 3)->where('is_delete', 0)->find($id);
            if (! $student) {
                return $this->error('Student not found.', 404);
            }

            // Audit Q3 FIX: teachers can only view fees of their assigned students
            if ((int) $user->user_type === 2) {
                if (! $user->teacherScope()->canAccessStudent($id)) {
                    return $this->error('You do not have access to this student.', 403);
                }
            }

            $fees = StudentFee::where('student_id', $id)
                ->where('is_delete', 0)
                ->orderByDesc('created_at')
                ->get();

            $totalAmount = $fees->sum('final_amount');
            $paidAmount  = $fees->where('status', 'paid')->sum('final_amount');
            $dueAmount   = $totalAmount - $paidAmount;

            $records = $fees->map(fn ($fee) => [
                'id'         => $fee->id,
                'fee_name'   => $fee->fee_name ?? ($fee->feeName?->name ?? null),
                'amount'     => (float) $fee->final_amount,
                'paid_date'  => $fee->paid_date ?? null,
                'status'     => $fee->status,
                'due_date'   => $fee->due_date ?? null,
            ]);

            return $this->success([
                'student_id'   => $id,
                'total_amount' => (float) $totalAmount,
                'paid_amount'  => (float) $paidAmount,
                'due_amount'   => (float) $dueAmount,
                'records'      => $records,
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch fees: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/classes
     * Returns all active classes with their sections.
     * Used by Flutter to populate class/section filter chips on the Students screen.
     * Available to teacher (user_type=2) and admin (user_type=1).
     */
    public function classes(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        $classes = ClassModel::with(['sections' => fn ($q) => $q->where('is_delete', 0)->orderBy('name')])
            ->where('is_delete', 0)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($cls) => [
                'id'       => $cls->id,
                'name'     => $cls->name,
                'sections' => $cls->sections->map(fn ($s) => [
                    'id'   => $s->id,
                    'name' => $s->name,
                ])->values(),
            ]);

        return $this->success(['classes' => $classes]);
    }
}
