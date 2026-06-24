<?php

namespace App\Services\AI\Tools;

use App\Models\StudentFee;
use App\Models\User;

/**
 * Read-only tool: a student's outstanding fee balance + next due date. Same
 * role/tenant scoping as the attendance tool (student=self, parent=children,
 * teacher=assigned, admin=any), and reads through tenant-scoped models so it
 * can never reach another school's data.
 */
class GetStudentFeeStatusTool implements AiTool
{
    public function name(): string
    {
        return 'get_student_fee_status';
    }

    public function description(): string
    {
        return "Get a student's outstanding fee balance, number of unpaid fees, and next due date.";
    }

    public function parameters(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'student_id' => [
                    // string|integer: LLMs emit ids as strings and strict provider
                    // validators reject the mismatch; execute() coerces with (int).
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
            1       => true,
            2       => $user->teacherScope()->canAccessStudent($targetId),
            3       => $targetId === (int) $user->id,
            4       => $user->students()->where('users.id', $targetId)->exists(),
            default => false,
        };
    }

    public function execute(User $user, array $args): array
    {
        $targetId = $this->resolveTargetId($user, $args);

        $student = User::where('id', $targetId)->where('user_type', 3)->firstOrFail();

        $pending = StudentFee::where('student_id', $targetId)
            ->where('is_delete', 0)
            ->whereIn('status', ['pending', 'partial'])
            ->selectRaw('COUNT(*) as cnt, SUM(final_amount - COALESCE(paid_amount, 0)) as total, MIN(due_date) as next_due')
            ->first();

        $outstanding = round((float) ($pending->total ?? 0), 2);

        return [
            'student'       => trim($student->name . ' ' . ($student->last_name ?? '')),
            'outstanding'   => $outstanding,
            'pending_fees'  => (int) ($pending->cnt ?? 0),
            'next_due_date' => $pending->next_due ?? null,
            'status'        => $outstanding > 0 ? 'has_dues' : 'cleared',
        ];
    }

    private function resolveTargetId(User $user, array $args): ?int
    {
        if ((int) $user->user_type === 3) {
            return (int) $user->id;
        }

        return isset($args['student_id']) ? (int) $args['student_id'] : null;
    }
}
