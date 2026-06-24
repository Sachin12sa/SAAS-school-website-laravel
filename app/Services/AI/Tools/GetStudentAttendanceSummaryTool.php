<?php

namespace App\Services\AI\Tools;

use App\Models\StudentAttendanceModel;
use App\Models\User;

/**
 * Read-only proof tool for the action layer: a student's attendance summary for
 * the current month. Demonstrates the security contract end to end —
 *
 *   - authorize() resolves the target from the SESSION user's role:
 *       student  → only themselves
 *       parent   → only their own children
 *       teacher  → only students in their assigned scope
 *       admin    → any student in the tenant
 *   - execute() reads through tenant-scoped models, so even an authorize() gap
 *     cannot cross a tenant boundary.
 */
class GetStudentAttendanceSummaryTool implements AiTool
{
    public function name(): string
    {
        return 'get_student_attendance_summary';
    }

    public function description(): string
    {
        return "Get a student's attendance summary (present/absent/late counts and rate) for the current month.";
    }

    public function parameters(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'student_id' => [
                    // string|integer: LLMs routinely emit ids as strings, and strict
                    // provider validators (Groq) reject a type mismatch before our
                    // code runs. resolveTargetId() coerces with (int) regardless.
                    'type'        => ['integer', 'string'],
                    'description' => 'Target student id. Required for admins, teachers and parents; omit as a student to use your own.',
                ],
            ],
            'required' => [],
        ];
    }

    public function isWrite(): bool
    {
        return false;
    }

    public function authorize(User $user, array $args): bool
    {
        $targetId = $this->resolveTargetId($user, $args);
        if ($targetId === null) {
            return false;
        }

        return match ((int) $user->user_type) {
            1       => true, // admin — any student (execute() stays tenant-scoped)
            2       => $user->teacherScope()->canAccessStudent($targetId), // teacher — assigned only
            3       => $targetId === (int) $user->id, // student — self only
            4       => $user->students()->where('users.id', $targetId)->exists(), // parent — own children
            default => false,
        };
    }

    public function execute(User $user, array $args): array
    {
        $targetId = $this->resolveTargetId($user, $args);

        // Tenant-scoped model — cannot reach another school's student.
        $student = User::where('id', $targetId)->where('user_type', 3)->firstOrFail();

        $from = now()->startOfMonth()->toDateString();
        $to   = now()->toDateString();

        $rows    = StudentAttendanceModel::where('student_id', $targetId)
            ->whereBetween('attendance_date', [$from, $to])
            ->get(['attendance_type']);

        $present = $rows->where('attendance_type', 1)->count();
        $absent  = $rows->where('attendance_type', 2)->count();
        $late    = $rows->where('attendance_type', 3)->count();
        $total   = $rows->count();
        $rate    = $total > 0 ? round((($present + $late) / $total) * 100, 1) : null;

        return [
            'student'    => trim($student->name . ' ' . ($student->last_name ?? '')),
            'period'     => "{$from} to {$to}",
            'present'    => $present,
            'absent'     => $absent,
            'late'       => $late,
            'total_days' => $total,
            'rate'       => $rate === null ? 'No records yet' : "{$rate}%",
        ];
    }

    /** Students act on themselves; everyone else must name a student_id. */
    private function resolveTargetId(User $user, array $args): ?int
    {
        if ((int) $user->user_type === 3) {
            return (int) $user->id;
        }

        return isset($args['student_id']) ? (int) $args['student_id'] : null;
    }
}
