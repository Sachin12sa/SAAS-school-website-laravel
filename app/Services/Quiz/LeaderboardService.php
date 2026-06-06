<?php

namespace App\Services\Quiz;

use App\Models\Quiz\QuizAttempt;
use App\Models\Quiz\QuizLeaderboard;
use App\Models\User;

class LeaderboardService
{
    public function record(QuizAttempt $attempt, User $student): void
    {
        if (! $attempt->is_completed || $attempt->quiz_mode === QuizRuleService::MODE_PRACTICE) {
            return;
        }

        $flags = $attempt->flags_json ?? [];
        $submittedLate = $attempt->expires_at
            && $attempt->ended_at
            && $attempt->ended_at->greaterThan($attempt->expires_at);

        if ($attempt->is_flagged || $submittedLate || in_array('submitted_after_time_limit', $flags, true)) {
            QuizLeaderboard::withoutGlobalScope('tenant')
                ->where('attempt_id', $attempt->id)
                ->delete();

            return;
        }

        $scope = $attempt->quiz_mode === QuizRuleService::MODE_GLOBAL ? 'global' : 'school';
        $scopeId = $scope === 'global' ? 'all' : (string) tenant('id');
        $periodKey = $attempt->master_set_id ? 'event:' . $attempt->master_set_id : now()->format('o-\WW');

        QuizLeaderboard::updateOrCreate(
            [
                'scope' => $scope,
                'scope_id' => $scopeId,
                'period_key' => $periodKey,
                'student_id' => $student->id,
            ],
            [
                'tenant_id' => tenant('id'),
                'attempt_id' => $attempt->id,
                'score' => $attempt->score,
                'accuracy' => $attempt->accuracy,
                'time_taken' => $attempt->time_taken,
                'public_snapshot_json' => [
                    'student_name' => $student->name,
                    'school_name' => tenant('name'),
                    'class_id' => $attempt->class_id,
                ],
            ]
        );

        $this->reRank($scope, $scopeId, $periodKey);
    }

    public function reRank(string $scope, string $scopeId, string $periodKey): void
    {
        $query = $scope === 'global'
            ? QuizLeaderboard::withoutGlobalScope('tenant')
            : QuizLeaderboard::query();

        $rows = $query->where('scope', $scope)
            ->where('scope_id', $scopeId)
            ->where('period_key', $periodKey)
            ->orderByDesc('score')
            ->orderByDesc('accuracy')
            ->orderBy('time_taken')
            ->get();

        $rank = 1;
        foreach ($rows as $row) {
            $row->update(['rank' => $rank++]);
        }
    }
}
