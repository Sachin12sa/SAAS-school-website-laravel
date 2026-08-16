<?php

namespace App\Console\Commands;

use App\Models\Quiz\QuizQuestion;
use Illuminate\Console\Command;

class CleanQuizQuestionText extends Command
{
    protected $signature = 'quiz:clean-question-text {--dry-run : Show how many rows would change without updating}';

    protected $description = 'Remove generated scenario/code prefixes from quiz question text.';

    public function handle(): int
    {
        $checked = 0;
        $changed = 0;

        QuizQuestion::withoutGlobalScope('tenant')
            ->select(['id', 'question_text'])
            ->orderBy('id')
            ->chunkById(500, function ($questions) use (&$checked, &$changed) {
                foreach ($questions as $question) {
                    $checked++;
                    $clean = $this->cleanText((string) $question->question_text);

                    if ($clean === $question->question_text) {
                        continue;
                    }

                    $changed++;

                    if (! $this->option('dry-run')) {
                        QuizQuestion::withoutGlobalScope('tenant')
                            ->where('id', $question->id)
                            ->update(['question_text' => $clean, 'updated_at' => now()]);
                    }
                }
            });

        $this->line('Questions checked: ' . number_format($checked));
        $this->line(($this->option('dry-run') ? 'Would clean: ' : 'Cleaned: ') . number_format($changed));

        return self::SUCCESS;
    }

    private function cleanText(string $text): string
    {
        $patterns = [
            '/^During (?:class discussion|homework|group work|project work|field visit|unit review|practice set|teacher check|quiz round|revision)\s+C\d+-[A-Z0-9-]+-\d{2}-\d{4},\s*/u',
            '/^[A-Z][a-z]+ is doing (?:reading practice|language practice|math practice|surroundings activity|local subject activity)\s+C\d+-[A-Z0-9-]+-\d{2}-\d{4}\s+in the [^.]+[.]\s*/u',
        ];

        return trim(preg_replace($patterns, '', $text) ?? $text);
    }
}
