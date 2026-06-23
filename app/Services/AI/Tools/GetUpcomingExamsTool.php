<?php

namespace App\Services\AI\Tools;

use App\Models\ExamModel;
use App\Models\User;

/**
 * Read-only tool: the school's upcoming PUBLISHED exams within a date window.
 * The exam schedule is school-wide information, so any authenticated user may
 * read it; ExamModel is tenant-scoped (HasTenantScope) so it never crosses
 * schools.
 */
class GetUpcomingExamsTool implements AiTool
{
    public function name(): string
    {
        return 'get_upcoming_exams';
    }

    public function description(): string
    {
        return "List the school's upcoming published exams (name and dates) within the next N days.";
    }

    public function parameters(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'days' => [
                    'type'        => 'integer',
                    'description' => 'How many days ahead to look (default 30, max 180).',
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
        // Any authenticated user may view the published exam schedule.
        return true;
    }

    public function execute(User $user, array $args): array
    {
        $days  = max(1, min(180, (int) ($args['days'] ?? 30)));
        $today = now()->toDateString();
        $until = now()->addDays($days)->toDateString();

        $exams = ExamModel::where('is_delete', 0)
            ->where('is_publish', 1)
            ->whereNotNull('start_date')
            ->whereBetween('start_date', [$today, $until])
            ->orderBy('start_date')
            ->limit(15)
            ->get(['name', 'start_date', 'end_date']);

        return [
            'window_days' => $days,
            'count'       => $exams->count(),
            'exams'       => $exams->map(fn ($e) => [
                'name'  => $e->name,
                'start' => optional($e->start_date)->toDateString() ?? (string) $e->start_date,
                'end'   => optional($e->end_date)->toDateString(),
            ])->all(),
        ];
    }
}
