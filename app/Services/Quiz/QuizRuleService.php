<?php

namespace App\Services\Quiz;

use App\Models\Quiz\QuizTemplate;
use Illuminate\Validation\ValidationException;

class QuizRuleService
{
    public const MODE_PRACTICE = 'practice';
    public const MODE_SCHOOL = 'school_competition';
    public const MODE_GLOBAL = 'global_championship';

    public function template(string $mode, ?int $questionCount = null): QuizTemplate
    {
        $base = QuizTemplate::withoutGlobalScope('tenant')->where('mode', $mode);
        if ($questionCount) {
            $base->where('question_count', $questionCount);
        }

        // A school's own template (a tenant override) takes precedence over the global
        // default — and if it exists but is switched off, that mode/size is blocked
        // (we do NOT silently fall back to the global one).
        $template = (clone $base)->where('tenant_id', tenant('id'))->orderBy('id')->first()
            ?? (clone $base)->whereNull('tenant_id')->orderBy('id')->first();

        if (! $template || ! $template->is_active) {
            throw ValidationException::withMessages([
                'mode' => 'No active quiz template is configured for this mode and size.',
            ]);
        }

        return $template;
    }

    public function assertModeAllowed(string $mode, array $addonSettings = []): void
    {
        $allowed = $addonSettings['modes'] ?? [
            self::MODE_PRACTICE,
            self::MODE_SCHOOL,
            self::MODE_GLOBAL,
        ];

        if (! in_array($mode, $allowed, true)) {
            throw ValidationException::withMessages([
                'mode' => 'This quiz mode is not enabled for this school.',
            ]);
        }
    }

    public function rulesForStudent(QuizTemplate $template, int $skillRating): array
    {
        if ($template->mode !== self::MODE_PRACTICE) {
            return $template->difficulty_rules_json ?? [];
        }

        $count = (int) $template->question_count;

        if ($skillRating < 1300) {
            return $this->counts($count, [[1, 3, .55], [4, 5, .35], [6, 7, .10]]);
        }

        if ($skillRating < 1700) {
            return $this->counts($count, [[2, 4, .40], [5, 6, .40], [7, 8, .20]]);
        }

        if ($skillRating < 2100) {
            return $this->counts($count, [[3, 5, .25], [6, 7, .45], [8, 9, .30]]);
        }

        return $this->counts($count, [[5, 6, .20], [7, 8, .45], [9, 10, .35]]);
    }

    /** The difficulty levels a student can pick for a practice quiz. */
    public const DIFFICULTY_LEVELS = [
        'adaptive' => 'Adaptive (matches your level)',
        'easy'     => 'Easy',
        'medium'   => 'Medium',
        'hard'     => 'Hard',
        'mixed'    => 'Mixed (all levels)',
    ];

    /**
     * Build difficulty rules for a STUDENT-CHOSEN level.
     *  - adaptive → the smart skill-based mix (the default)
     *  - easy/medium/hard → a fixed difficulty band
     *  - mixed → an even spread across the whole range
     */
    public function rulesForDifficulty(QuizTemplate $template, int $skillRating, string $difficulty = 'adaptive'): array
    {
        $count = (int) $template->question_count;

        return match ($difficulty) {
            'easy'   => $this->counts($count, [[1, 2, .5], [3, 4, .5]]),
            'medium' => $this->counts($count, [[4, 5, .5], [6, 7, .5]]),
            'hard'   => $this->counts($count, [[7, 8, .5], [9, 10, .5]]),
            'mixed'  => $this->counts($count, [[1, 3, .34], [4, 7, .33], [8, 10, .33]]),
            default  => $this->rulesForStudent($template, $skillRating), // 'adaptive'
        };
    }

    private function counts(int $total, array $weights): array
    {
        $rules = [];
        $assigned = 0;

        foreach ($weights as $index => [$min, $max, $weight]) {
            $count = $index === array_key_last($weights)
                ? $total - $assigned
                : (int) round($total * $weight);

            $assigned += $count;
            $rules[] = ['min' => $min, 'max' => $max, 'count' => max(0, $count)];
        }

        return $rules;
    }
}
