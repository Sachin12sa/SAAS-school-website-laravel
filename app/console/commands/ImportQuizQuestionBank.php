<?php

namespace App\Console\Commands;

use App\Models\Quiz\QuizChapter;
use App\Models\Quiz\QuizTopic;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ImportQuizQuestionBank extends Command
{
    protected $signature = 'quiz:import-bank
        {--base=storage/app/quiz-question-bank-nepal-cdc : Question-bank folder base}
        {--classes=1,2,3,4,5,6,7,8,9,10 : Comma-separated classes to import}
        {--status=review : Imported question status: review, draft, or published}
        {--dry-run : Count rows without writing to the database}';

    protected $description = 'Import generated quiz question-bank CSVs into quiz_questions without creating duplicates.';

    private array $requiredHeaders = [
        'class_id', 'subject_id', 'chapter_name', 'topic_name', 'difficulty_score',
        'question_text', 'option_a', 'option_b', 'correct_answer', 'explanation',
    ];

    public function handle(): int
    {
        $base = $this->resolveBasePath((string) $this->option('base'));
        $classes = collect(explode(',', (string) $this->option('classes')))
            ->map(fn ($class) => (int) trim($class))
            ->filter(fn ($class) => $class > 0)
            ->unique()
            ->values()
            ->all();
        $status = strtolower((string) $this->option('status'));

        if (! in_array($status, ['draft', 'review', 'published'], true)) {
            $this->error('Status must be draft, review, or published.');
            return self::FAILURE;
        }

        if (! File::isDirectory($base)) {
            $this->error('Question-bank folder not found: ' . $base);
            return self::FAILURE;
        }

        $stats = [
            'files' => 0,
            'rows' => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        foreach ($classes as $classNumber) {
            $classSlug = 'class-' . str_pad((string) $classNumber, 2, '0', STR_PAD_LEFT);

            // Support a flat base (class-XX/...) AND the QUIZ General/Local/Optional split.
            $files = [];
            foreach (['', 'General/', 'Local/', 'Optional/'] as $category) {
                $files = array_merge($files, File::glob($base . '/' . $category . $classSlug . '/difficulty-*/*.csv'));
            }

            if (empty($files)) {
                $stats['errors'][] = "{$classSlug}: no CSV files found.";
                continue;
            }

            foreach ($files as $file) {
                $this->importFile($file, $classNumber, $status, $stats);
            }
        }

        $this->line('Quiz question-bank import complete.');
        $this->line('Files read: ' . number_format($stats['files']));
        $this->line('Rows read: ' . number_format($stats['rows']));
        $this->line('Created: ' . number_format($stats['created']));
        $this->line('Updated: ' . number_format($stats['updated']));
        $this->line('Skipped: ' . number_format($stats['skipped']));

        if ($stats['errors']) {
            $this->error('Errors: ' . count($stats['errors']));
            foreach (array_slice($stats['errors'], 0, 30) as $error) {
                $this->line('- ' . $error);
            }

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function resolveBasePath(string $path): string
    {
        return Str::startsWith($path, ['/']) ? $path : base_path(trim($path, '/'));
    }

    private function importFile(string $file, int $expectedClass, string $status, array &$stats): void
    {
        $stats['files']++;
        $handle = fopen($file, 'r');

        if (! $handle) {
            $stats['errors'][] = $this->relative($file) . ': unable to open file.';
            return;
        }

        $headers = fgetcsv($handle, null, ',', '"', '');
        if (! $headers) {
            fclose($handle);
            $stats['errors'][] = $this->relative($file) . ': missing header row.';
            return;
        }

        $headers = array_map(fn ($header) => trim(strtolower((string) $header)), $headers);
        $missing = array_values(array_diff($this->requiredHeaders, $headers));
        if ($missing) {
            fclose($handle);
            $stats['errors'][] = $this->relative($file) . ': missing headers ' . implode(', ', $missing) . '.';
            return;
        }

        $records = [];
        $rowNumber = 1;
        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $rowNumber++;
            $record = array_combine($headers, array_slice(array_pad($row, count($headers), ''), 0, count($headers)));
            if (! $record || collect($record)->filter(fn ($value) => trim((string) $value) !== '')->isEmpty()) {
                continue;
            }

            $error = $this->validateRow($record, $expectedClass, $file, $rowNumber);
            if ($error) {
                $stats['errors'][] = $error;
                continue;
            }

            $records[] = $record;
        }
        fclose($handle);

        if ($this->option('dry-run')) {
            $stats['rows'] += count($records);
            $stats['skipped'] += count($records);
            return;
        }

        foreach (array_chunk($records, 250) as $chunk) {
            $this->importChunk($chunk, $status, $stats);
        }
    }

    private function validateRow(array $record, int $expectedClass, string $file, int $rowNumber): ?string
    {
        $location = $this->relative($file) . ':' . $rowNumber;

        foreach (['class_id', 'subject_id', 'difficulty_score', 'question_text', 'option_a', 'option_b', 'correct_answer'] as $field) {
            if (trim((string) ($record[$field] ?? '')) === '') {
                return "{$location}: {$field} is required.";
            }
        }

        if ((int) $record['class_id'] !== $expectedClass) {
            return "{$location}: class_id does not match folder class.";
        }

        $difficulty = (int) $record['difficulty_score'];
        if ($difficulty < 1 || $difficulty > 10) {
            return "{$location}: difficulty_score must be 1-10.";
        }

        $answer = strtoupper(trim((string) $record['correct_answer']));
        if (! in_array($answer, ['A', 'B', 'C', 'D'], true)) {
            return "{$location}: correct_answer must be A, B, C, or D.";
        }

        $answerColumn = 'option_' . strtolower($answer);
        if (trim((string) ($record[$answerColumn] ?? '')) === '') {
            return "{$location}: correct answer option {$answer} is empty.";
        }

        if (trim((string) ($record['question_image_url'] ?? '')) !== '' && ! filter_var($record['question_image_url'], FILTER_VALIDATE_URL)) {
            return "{$location}: question_image_url is invalid.";
        }

        return null;
    }

    private function importChunk(array $records, string $status, array &$stats): void
    {
        DB::transaction(function () use ($records, $status, &$stats) {
            $now = now();
            $questionTexts = collect($records)->pluck('question_text')->map(fn ($text) => trim((string) $text))->all();
            // Identity = text + image + answer. Picture questions share a prompt
            // ("How many apples?") but differ by image and answer, so de-duping on
            // text alone would wrongly collapse them into one row.
            $existing = [];
            DB::table('quiz_questions')
                ->whereNull('tenant_id')
                ->whereIn('question_text', $questionTexts)
                ->get(['id', 'class_id', 'question_text', 'question_image_url', 'correct_answer_json'])
                ->each(function ($row) use (&$existing) {
                    $answer = json_decode((string) $row->correct_answer_json, true)['answer'] ?? '';
                    $existing[$row->class_id . '|' . $row->question_text . '|' . ((string) $row->question_image_url) . '|' . $answer] = $row->id;
                });

            foreach ($records as $record) {
                $stats['rows']++;

                $classId = (int) $record['class_id'];
                $subjectId = (int) $record['subject_id'];
                $chapterId = $this->resolveChapter($classId, $subjectId, (string) ($record['chapter_name'] ?? ''));
                $topicId = $this->resolveTopic($classId, $subjectId, $chapterId, (string) ($record['topic_name'] ?? ''));
                $questionText = trim((string) $record['question_text']);
                $questionStatus = $status === 'published' ? 'published' : $status;

                $payload = [
                    'tenant_id' => null,
                    'school_id' => null,
                    'class_id' => $classId,
                    'subject_id' => $subjectId,
                    'chapter_id' => $chapterId,
                    'topic_id' => $topicId,
                    'difficulty_score' => (int) $record['difficulty_score'],
                    'question_type' => 'mcq',
                    'question_text' => $questionText,
                    'question_html' => null,
                    'question_image_path' => null,
                    'question_image_url' => $this->nullable($record['question_image_url'] ?? null),
                    'question_image_alt' => $this->nullable($record['question_image_alt'] ?? null),
                    'options_json' => json_encode($this->optionPayload($record), JSON_UNESCAPED_UNICODE),
                    'correct_answer_json' => json_encode(['answer' => strtoupper(trim((string) $record['correct_answer']))], JSON_UNESCAPED_UNICODE),
                    'explanation' => $this->nullable($record['explanation'] ?? null),
                    'hint' => $this->nullable($record['hint'] ?? null),
                    'estimated_time' => trim((string) ($record['estimated_time'] ?? '')) !== '' ? (int) $record['estimated_time'] : 60,
                    'points' => 1,
                    'language' => trim((string) ($record['language'] ?? '')) ?: 'en',
                    'status' => $questionStatus,
                    'visibility' => 'global',
                    'quality_score' => 70,
                    'approved_by' => null,
                    'approved_at' => null,
                    'updated_at' => $now,
                ];

                $identity = $classId . '|' . $questionText . '|' . ((string) $this->nullable($record['question_image_url'] ?? null)) . '|' . strtoupper(trim((string) $record['correct_answer']));
                if (isset($existing[$identity])) {
                    DB::table('quiz_questions')->where('id', $existing[$identity])->update($payload);
                    $stats['updated']++;
                    continue;
                }

                $payload['uuid'] = (string) Str::uuid();
                $payload['created_by'] = null;
                $payload['created_at'] = $now;
                DB::table('quiz_questions')->insert($payload);
                $stats['created']++;
            }
        });
    }

    private function resolveChapter(int $classId, int $subjectId, string $name): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        return QuizChapter::withoutGlobalScope('tenant')->updateOrCreate(
            [
                'tenant_id' => null,
                'class_id' => $classId,
                'subject_id' => $subjectId,
                'slug' => Str::slug($name),
            ],
            [
                'name' => $name,
                'status' => 'active',
                'created_by' => null,
            ]
        )->id;
    }

    private function resolveTopic(int $classId, int $subjectId, ?int $chapterId, string $name): ?int
    {
        $name = trim($name);
        if ($name === '' || ! $chapterId) {
            return null;
        }

        return QuizTopic::withoutGlobalScope('tenant')->updateOrCreate(
            [
                'tenant_id' => null,
                'chapter_id' => $chapterId,
                'class_id' => $classId,
                'subject_id' => $subjectId,
                'slug' => Str::slug($name),
            ],
            [
                'name' => $name,
                'status' => 'active',
                'created_by' => null,
            ]
        )->id;
    }

    private function optionPayload(array $record): array
    {
        return collect(['A', 'B', 'C', 'D'])
            ->map(fn ($key) => [
                'key' => $key,
                'text' => trim((string) ($record['option_' . strtolower($key)] ?? '')),
            ])
            ->filter(fn ($option) => $option['text'] !== '')
            ->values()
            ->all();
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function relative(string $path): string
    {
        return Str::after($path, base_path() . DIRECTORY_SEPARATOR);
    }
}
