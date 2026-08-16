<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AuditQuizQuestionBank extends Command
{
    protected $signature = 'quiz:audit-bank
        {--base=storage/app/quiz-question-bank-nepal-cdc : Question-bank folder base}
        {--classes=1,2,3 : Comma-separated classes to audit}
        {--write-report : Write Markdown and JSON audit reports into the base folder}';

    protected $description = 'Audit generated quiz question-bank CSVs before import/approval.';

    private array $requiredHeaders = [
        'class_id', 'subject_id', 'chapter_id', 'chapter_name', 'topic_id', 'topic_name',
        'difficulty_score', 'question_text', 'option_a', 'option_b', 'option_c', 'option_d',
        'correct_answer', 'explanation', 'hint', 'estimated_time', 'language', 'status',
        'question_image_url', 'question_image_alt',
    ];

    public function handle(): int
    {
        $base = $this->resolveBasePath((string) $this->option('base'));
        $classes = collect(explode(',', (string) $this->option('classes')))
            ->map(fn ($class) => (int) trim($class))
            ->filter(fn ($class) => $class > 0)
            ->values()
            ->all();

        $report = [
            'base' => $base,
            'generated_at' => now()->toIso8601String(),
            'classes' => [],
            'totals' => [
                'questions' => 0,
                'images' => 0,
                'errors' => 0,
                'warnings' => 0,
                'publishable_now' => false,
            ],
            'production_position' => 'not_publishable_without_teacher_review',
        ];

        foreach ($classes as $classNumber) {
            $classReport = $this->auditClass($base, $classNumber);
            $report['classes'][$classNumber] = $classReport;
            $report['totals']['questions'] += $classReport['questions'];
            $report['totals']['images'] += $classReport['images'];
            $report['totals']['errors'] += count($classReport['errors']);
            $report['totals']['warnings'] += count($classReport['warnings']);
        }

        $report['totals']['publishable_now'] = $report['totals']['errors'] === 0
            && $report['totals']['warnings'] === 0
            && $report['production_position'] === 'teacher_approved';

        $this->line('Quiz question-bank audit complete.');
        $this->line('Questions: ' . number_format($report['totals']['questions']));
        $this->line('Image questions: ' . number_format($report['totals']['images']));
        $this->line('Errors: ' . number_format($report['totals']['errors']));
        $this->line('Warnings: ' . number_format($report['totals']['warnings']));
        $this->warn('Production position: keep as review until teacher/content-owner approval is recorded.');

        if ($this->option('write-report')) {
            $this->writeReports($base, $report);
            $this->info('Reports written: production-audit-report.md and production-audit-report.json');
        }

        return $report['totals']['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function resolveBasePath(string $path): string
    {
        if (Str::startsWith($path, ['/'])) {
            return $path;
        }

        return base_path(trim($path, '/'));
    }

    private function auditClass(string $base, int $classNumber): array
    {
        $classSlug = 'class-' . str_pad((string) $classNumber, 2, '0', STR_PAD_LEFT);
        $classFolder = $base . DIRECTORY_SEPARATOR . $classSlug;
        $errors = [];
        $warnings = [];
        $seenExact = [];
        $seenCoreStem = [];
        $answerCounts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
        $difficultyCounts = [];
        $subjectCounts = [];
        $questions = 0;
        $images = 0;
        $badUrls = 0;

        if (! File::isDirectory($classFolder)) {
            return [
                'questions' => 0,
                'images' => 0,
                'errors' => ["{$classSlug}: folder does not exist."],
                'warnings' => [],
                'answer_counts' => $answerCounts,
                'difficulty_counts' => [],
                'subject_counts' => [],
            ];
        }

        foreach (File::glob($classFolder . '/difficulty-*/*.csv') as $file) {
            $handle = fopen($file, 'r');
            if (! $handle) {
                $errors[] = $this->relative($file) . ': cannot open CSV.';
                continue;
            }

            $headers = fgetcsv($handle, null, ',', '"', '');
            if (! $headers) {
                $errors[] = $this->relative($file) . ': missing header row.';
                fclose($handle);
                continue;
            }

            $headers = array_map(fn ($header) => trim(strtolower((string) $header)), $headers);
            $missing = array_values(array_diff($this->requiredHeaders, $headers));
            if ($missing) {
                $errors[] = $this->relative($file) . ': missing headers ' . implode(', ', $missing) . '.';
                fclose($handle);
                continue;
            }

            $rowNumber = 1;
            while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $rowNumber++;
                $record = array_combine($headers, array_slice(array_pad($row, count($headers), ''), 0, count($headers)));
                if (! $record || collect($record)->filter(fn ($value) => filled($value))->isEmpty()) {
                    continue;
                }

                $questions++;
                $location = $this->relative($file) . ":{$rowNumber}";
                $this->auditRow($record, $classNumber, $classSlug, $location, $errors, $warnings);

                $exactKey = implode('|', [
                    $record['class_id'],
                    $record['subject_id'],
                    $record['difficulty_score'],
                    trim((string) $record['question_text']),
                ]);
                if (isset($seenExact[$exactKey])) {
                    $errors[] = "{$location}: duplicate exact question text also seen at {$seenExact[$exactKey]}.";
                }
                $seenExact[$exactKey] = $location;

                $coreStem = $this->coreStem((string) $record['question_text']);
                $coreKey = implode('|', [$record['class_id'], $record['subject_id'], $record['difficulty_score'], $coreStem]);
                $seenCoreStem[$coreKey] = ($seenCoreStem[$coreKey] ?? 0) + 1;

                $answer = strtoupper(trim((string) $record['correct_answer']));
                if (isset($answerCounts[$answer])) {
                    $answerCounts[$answer]++;
                }

                $difficulty = (int) $record['difficulty_score'];
                $difficultyCounts[$difficulty] = ($difficultyCounts[$difficulty] ?? 0) + 1;
                $subject = (string) $record['subject_id'];
                $subjectCounts[$subject] = ($subjectCounts[$subject] ?? 0) + 1;

                if (filled($record['question_image_url'] ?? null)) {
                    $images++;
                    if (! str_contains((string) $record['question_image_url'], '/' . $classSlug . '/')) {
                        $badUrls++;
                    }
                }
            }

            fclose($handle);
        }

        foreach ($seenCoreStem as $key => $count) {
            if ($count > 40) {
                $warnings[] = "{$classSlug}: repeated core stem appears {$count} times: {$key}";
            }
        }

        if ($badUrls > 0) {
            $errors[] = "{$classSlug}: {$badUrls} image URLs do not point to the class image folder.";
        }

        ksort($difficultyCounts);
        ksort($subjectCounts);

        return [
            'questions' => $questions,
            'images' => $images,
            'errors' => array_slice($errors, 0, 200),
            'warnings' => array_slice($warnings, 0, 200),
            'answer_counts' => $answerCounts,
            'difficulty_counts' => $difficultyCounts,
            'subject_counts' => $subjectCounts,
            'notes' => [
                'audit_does_not_replace_teacher_review',
                'all imported production rows should remain review until approved',
            ],
        ];
    }

    private function auditRow(array $record, int $classNumber, string $classSlug, string $location, array &$errors, array &$warnings): void
    {
        foreach (['class_id', 'subject_id', 'difficulty_score', 'question_text', 'option_a', 'option_b', 'correct_answer', 'explanation'] as $field) {
            if (! filled($record[$field] ?? null)) {
                $errors[] = "{$location}: {$field} is required.";
            }
        }

        if ((int) ($record['class_id'] ?? 0) !== $classNumber) {
            $errors[] = "{$location}: class_id does not match {$classNumber}.";
        }

        $difficulty = (int) ($record['difficulty_score'] ?? 0);
        if ($difficulty < 1 || $difficulty > 10) {
            $errors[] = "{$location}: difficulty_score must be 1-10.";
        }

        $status = strtolower(trim((string) ($record['status'] ?? '')));
        if ($status !== 'review') {
            $warnings[] = "{$location}: status should stay review before teacher approval.";
        }

        $answer = strtoupper(trim((string) ($record['correct_answer'] ?? '')));
        if (! in_array($answer, ['A', 'B', 'C', 'D'], true)) {
            $errors[] = "{$location}: correct_answer must be A, B, C, or D.";
        }

        $options = [
            'A' => trim((string) ($record['option_a'] ?? '')),
            'B' => trim((string) ($record['option_b'] ?? '')),
            'C' => trim((string) ($record['option_c'] ?? '')),
            'D' => trim((string) ($record['option_d'] ?? '')),
        ];

        if ($answer && trim((string) ($options[$answer] ?? '')) === '') {
            $errors[] = "{$location}: correct answer option is empty.";
        }

        $filledOptions = array_filter($options, fn ($option) => trim((string) $option) !== '');
        if (count(array_unique($filledOptions)) < 4) {
            $warnings[] = "{$location}: options should be four distinct non-empty values.";
        }

        if (filled($record['question_image_url'] ?? null)) {
            $url = (string) $record['question_image_url'];
            if (! filter_var($url, FILTER_VALIDATE_URL)) {
                $errors[] = "{$location}: question_image_url is not a valid URL.";
            }
            if (! filled($record['question_image_alt'] ?? null)) {
                $warnings[] = "{$location}: image question should have alt text.";
            }
            if (! str_contains($url, '/' . $classSlug . '/')) {
                $errors[] = "{$location}: image URL points outside {$classSlug}.";
            }
        }
    }

    private function coreStem(string $question): string
    {
        $question = preg_replace('/^[^.]+? is doing [^.]+?\.\s*/u', '', $question) ?: $question;
        $question = preg_replace('/\b\d+\b/u', '#', $question) ?: $question;

        return Str::of($question)->lower()->squish()->limit(180, '')->toString();
    }

    private function writeReports(string $base, array $report): void
    {
        File::put(
            $base . DIRECTORY_SEPARATOR . 'production-audit-report.json',
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL
        );

        $markdown = "# Quiz Production Audit Report\n\n";
        $markdown .= "- Generated at: {$report['generated_at']}\n";
        $markdown .= "- Questions: " . number_format($report['totals']['questions']) . "\n";
        $markdown .= "- Image questions: " . number_format($report['totals']['images']) . "\n";
        $markdown .= "- Errors: " . number_format($report['totals']['errors']) . "\n";
        $markdown .= "- Warnings: " . number_format($report['totals']['warnings']) . "\n";
        $markdown .= "- Production position: `{$report['production_position']}`\n\n";
        $markdown .= "Important: this technical audit does not certify academic correctness. Teacher/content-owner approval is still required before publishing.\n\n";

        foreach ($report['classes'] as $classNumber => $classReport) {
            $markdown .= "## Class {$classNumber}\n\n";
            $markdown .= "- Questions: " . number_format($classReport['questions']) . "\n";
            $markdown .= "- Image questions: " . number_format($classReport['images']) . "\n";
            $markdown .= "- Errors: " . count($classReport['errors']) . "\n";
            $markdown .= "- Warnings: " . count($classReport['warnings']) . "\n";
            $markdown .= "- Answer counts: " . json_encode($classReport['answer_counts'], JSON_UNESCAPED_UNICODE) . "\n\n";

            if ($classReport['errors']) {
                $markdown .= "### Errors\n\n";
                foreach (array_slice($classReport['errors'], 0, 25) as $error) {
                    $markdown .= "- {$error}\n";
                }
                $markdown .= "\n";
            }

            if ($classReport['warnings']) {
                $markdown .= "### Warnings\n\n";
                foreach (array_slice($classReport['warnings'], 0, 25) as $warning) {
                    $markdown .= "- {$warning}\n";
                }
                $markdown .= "\n";
            }
        }

        File::put($base . DIRECTORY_SEPARATOR . 'production-audit-report.md', $markdown);
    }

    private function relative(string $path): string
    {
        return Str::after($path, base_path() . DIRECTORY_SEPARATOR);
    }
}
