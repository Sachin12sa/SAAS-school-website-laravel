<?php

namespace App\Services\Quiz;

use App\Models\Quiz\QuizQuestion;
use App\Models\Quiz\StudentQuestionHistory;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class QuestionSelectionService
{
    public function selectForRules(User $student, int $classId, ?int $subjectId, array $rules, ?array $allowedSubjectIds = null): Collection
    {
        $recentIds = StudentQuestionHistory::where('student_id', $student->id)
            ->latest('attempted_at')
            ->limit(500)
            ->pluck('question_id')
            ->all();

        $selected = collect();

        foreach ($rules as $rule) {
            $needed = (int) ($rule['count'] ?? 0);
            if ($needed <= 0) {
                continue;
            }

            $pool = $this->poolQuery($classId, $subjectId, (int) $rule['min'], (int) $rule['max'], $allowedSubjectIds)
                ->when($recentIds, fn ($q) => $q->whereNotIn('id', $recentIds))
                ->orderBy('usage_count')
                ->orderByDesc('quality_score')
                ->limit(max($needed * 8, 80))
                ->get();

            if ($pool->count() < $needed) {
                $pool = $this->poolQuery($classId, $subjectId, (int) $rule['min'], (int) $rule['max'], $allowedSubjectIds)
                    ->orderBy('usage_count')
                    ->orderByDesc('quality_score')
                    ->limit(max($needed * 8, 80))
                    ->get();
            }

            $selected = $selected->merge($this->balancedPick($pool, $needed));
        }

        $expected = collect($rules)->sum(fn ($rule) => (int) ($rule['count'] ?? 0));

        if ($selected->count() < $expected) {
            throw ValidationException::withMessages([
                'questions' => "Not enough published questions for this class, subject, and difficulty mix. Needed {$expected}, found {$selected->count()}.",
            ]);
        }

        return $selected->unique('id')->shuffle()->values();
    }

    private function poolQuery(int $classId, ?int $subjectId, int $minDifficulty, int $maxDifficulty, ?array $allowedSubjectIds = null)
    {
        return QuizQuestion::withoutGlobalScope('tenant')
            ->published()
            ->where('class_id', $classId)
            ->when($subjectId, fn ($query) => $query->where('subject_id', $subjectId))
            // "All subjects" → restrict to the subjects the student actually studies.
            ->when(! $subjectId && ! empty($allowedSubjectIds), fn ($query) => $query->whereIn('subject_id', $allowedSubjectIds))
            ->whereBetween('difficulty_score', [$minDifficulty, $maxDifficulty])
            ->where(function ($query) {
                $query->whereNull('tenant_id');

                if (tenant('id')) {
                    $query->orWhere('tenant_id', tenant('id'));
                }
            })
            ->whereIn('visibility', ['global', 'school_private']);
    }

    private function balancedPick(Collection $pool, int $needed): Collection
    {
        $picked = collect();
        $groups = $pool->shuffle()->groupBy(fn ($q) => ($q->subject_id ?: 0) . ':' . ($q->chapter_id ?: 0) . ':' . ($q->topic_id ?: 0));

        while ($picked->count() < $needed && $groups->isNotEmpty()) {
            foreach ($groups as $key => $items) {
                if ($picked->count() >= $needed) {
                    break;
                }

                $item = $items->shift();
                if ($item) {
                    $picked->push($item);
                }

                if ($items->isEmpty()) {
                    $groups->forget($key);
                }
            }
        }

        return $picked;
    }
}
