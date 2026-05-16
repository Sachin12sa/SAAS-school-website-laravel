<?php

namespace App\Policies;

use App\Models\User;

class TimetablePolicy
{
    public function markSubstitution(User $user): bool
    {
        return (int) $user->user_type === 1
            || $user->canAccessAny(['schedule_substitution', 'smart_timetable']);
    }

    public function approveWorkload(User $user): bool
    {
        return (int) $user->user_type === 1
            || $user->canAccessAny(['payroll', 'finance_workspace']);
    }

    public function viewWorkload(User $user): bool
    {
        return (int) $user->user_type === 1
            || $user->canAccessAny(['teacher_workload', 'smart_timetable'])
            || (int) $user->user_type === 2;
    }
}
