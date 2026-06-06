<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PrepareQuizQuestionBankFolders extends Command
{
    protected $signature = 'quiz:prepare-bank-folders
        {--base=storage/app/quiz-question-bank : Output folder path, relative to project root unless absolute}
        {--target=3000 : Target questions per class folder, recommended 2000-4000}
        {--sample-rows=2 : Sample rows to place in each subject CSV}
        {--force : Overwrite existing CSV template files}';

    protected $description = 'Create class 1-10 quiz question-bank folders with difficulty folders, subject CSV templates, and target manifests.';

    private array $headers = [
        'class_id',
        'subject_id',
        'chapter_id',
        'chapter_name',
        'topic_id',
        'topic_name',
        'difficulty_score',
        'question_text',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'correct_answer',
        'explanation',
        'hint',
        'estimated_time',
        'language',
        'status',
        'question_image_url',
        'question_image_alt',
    ];

    public function handle(): int
    {
        $base = $this->resolveBasePath((string) $this->option('base'));
        $target = max(2000, min(4000, (int) $this->option('target')));
        $sampleRows = max(0, min(10, (int) $this->option('sample-rows')));

        File::ensureDirectoryExists($base);

        $globalTargets = [];
        $createdFiles = 0;
        $createdFolders = 0;

        foreach (range(1, 10) as $classNumber) {
            $classFolder = $base . DIRECTORY_SEPARATOR . $this->classFolderName($classNumber);
            File::ensureDirectoryExists($classFolder);
            $createdFolders++;

            $subjects = $this->subjectsForClass($classNumber);
            $difficultyTargets = $this->allocate($target, array_keys($this->difficultyWeightsForClass($classNumber)), $this->difficultyWeightsForClass($classNumber));
            $classTargets = [];

            foreach ($difficultyTargets as $difficulty => $difficultyTarget) {
                $difficultyFolder = $classFolder . DIRECTORY_SEPARATOR . $this->difficultyFolderName((int) $difficulty);
                File::ensureDirectoryExists($difficultyFolder);
                $createdFolders++;

                $subjectTargets = $this->allocate((int) $difficultyTarget, $subjects, array_fill_keys($subjects, 1));

                foreach ($subjectTargets as $subject => $subjectTarget) {
                    $fileName = Str::slug($subject) . '.csv';
                    $filePath = $difficultyFolder . DIRECTORY_SEPARATOR . $fileName;
                    $relativePath = Str::after($filePath, base_path() . DIRECTORY_SEPARATOR);

                    if ($this->option('force') || ! File::exists($filePath)) {
                        $this->writeCsvTemplate($filePath, $classNumber, $subject, (int) $difficulty, (int) $subjectTarget, $sampleRows);
                        $createdFiles++;
                    }

                    $row = [
                        'class' => $classNumber,
                        'subject' => $subject,
                        'difficulty' => (int) $difficulty,
                        'target_count' => (int) $subjectTarget,
                        'csv_file' => $relativePath,
                    ];

                    $classTargets[] = $row;
                    $globalTargets[] = $row;
                }
            }

            $this->writeClassManifest($classFolder, $classNumber, $target, $subjects, $classTargets);
            $this->writeTargetsCsv($classFolder . DIRECTORY_SEPARATOR . 'question-targets.csv', $classTargets);
        }

        $this->writeGlobalReadme($base, $target);
        $this->writeTargetsCsv($base . DIRECTORY_SEPARATOR . 'all-question-targets.csv', $globalTargets);

        $this->info('Quiz question-bank folders prepared.');
        $this->line('Base folder: ' . $base);
        $this->line('Class folders: 10');
        $this->line('Target per class: ' . number_format($target));
        $this->line('Total planned questions: ' . number_format($target * 10));
        $this->line('Folders ensured: ' . number_format($createdFolders));
        $this->line('CSV templates written: ' . number_format($createdFiles));

        return self::SUCCESS;
    }

    private function resolveBasePath(string $path): string
    {
        if (Str::startsWith($path, ['/'])) {
            return $path;
        }

        return base_path(trim($path, '/'));
    }

    private function classFolderName(int $classNumber): string
    {
        return 'class-' . str_pad((string) $classNumber, 2, '0', STR_PAD_LEFT);
    }

    private function difficultyFolderName(int $difficulty): string
    {
        $labels = [
            1 => 'very-easy',
            2 => 'very-easy',
            3 => 'easy',
            4 => 'easy',
            5 => 'medium',
            6 => 'medium',
            7 => 'hard',
            8 => 'hard',
            9 => 'elite',
            10 => 'olympiad',
        ];

        return 'difficulty-' . str_pad((string) $difficulty, 2, '0', STR_PAD_LEFT) . '-' . $labels[$difficulty];
    }

    private function subjectsForClass(int $classNumber): array
    {
        if ($classNumber <= 3) {
            return [
                'Nepali',
                'English',
                'Mathematics',
                'Hamro Serofero',
                'Mother Tongue or Local Subject',
            ];
        }

        if ($classNumber <= 5) {
            return [
                'Nepali',
                'English',
                'Mathematics',
                'Science and Technology',
                'Social Studies and Human Value Education',
                'Health, Physical and Creative Arts',
                'Mother Tongue or Local Subject',
            ];
        }

        if ($classNumber <= 8) {
            return [
                'Nepali',
                'English',
                'Mathematics',
                'Science and Technology',
                'Social Studies and Human Value Education',
                'Health, Physical and Creative Arts',
                'Mother Tongue or Local Subject',
                'Local Curriculum',
            ];
        }

        return [
            'Nepali',
            'English',
            'Mathematics',
            'Science and Technology',
            'Social Studies',
            'Optional Mathematics',
            'Computer Science',
            'Accountancy',
            'Economics',
        ];
    }

    private function difficultyWeightsForClass(int $classNumber): array
    {
        if ($classNumber <= 2) {
            return [1 => 20, 2 => 20, 3 => 18, 4 => 15, 5 => 10, 6 => 7, 7 => 5, 8 => 3, 9 => 1, 10 => 1];
        }

        if ($classNumber <= 5) {
            return [1 => 12, 2 => 14, 3 => 16, 4 => 16, 5 => 14, 6 => 10, 7 => 8, 8 => 6, 9 => 3, 10 => 1];
        }

        if ($classNumber <= 8) {
            return [1 => 5, 2 => 7, 3 => 10, 4 => 13, 5 => 16, 6 => 16, 7 => 14, 8 => 10, 9 => 6, 10 => 3];
        }

        return [1 => 2, 2 => 3, 3 => 5, 4 => 8, 5 => 14, 6 => 17, 7 => 18, 8 => 16, 9 => 10, 10 => 7];
    }

    private function allocate(int $total, array $keys, array $weights): array
    {
        $weightTotal = array_sum($weights);
        $allocated = [];
        $remainders = [];
        $assigned = 0;

        foreach ($keys as $key) {
            $raw = $weightTotal > 0 ? ($total * ($weights[$key] ?? 1) / $weightTotal) : ($total / max(1, count($keys)));
            $floor = (int) floor($raw);
            $allocated[$key] = $floor;
            $remainders[$key] = $raw - $floor;
            $assigned += $floor;
        }

        $remaining = $total - $assigned;
        arsort($remainders);

        foreach (array_keys($remainders) as $key) {
            if ($remaining <= 0) {
                break;
            }

            $allocated[$key]++;
            $remaining--;
        }

        return $allocated;
    }

    private function writeCsvTemplate(string $path, int $classNumber, string $subject, int $difficulty, int $targetCount, int $sampleRows): void
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, $this->headers);

        for ($i = 1; $i <= $sampleRows; $i++) {
            fputcsv($handle, [
                $classNumber,
                '',
                '',
                $subject . ' Chapter ' . ceil($i / 2),
                '',
                $subject . ' Topic ' . $i,
                $difficulty,
                "[Replace] Class {$classNumber} {$subject} difficulty {$difficulty} question {$i} of target {$targetCount}.",
                'Option A',
                'Option B',
                'Option C',
                'Option D',
                'A',
                'Write a clear explanation for the correct answer.',
                'Optional hint.',
                $this->estimatedTimeForDifficulty($difficulty),
                'en',
                'review',
                '',
                '',
            ]);
        }

        fclose($handle);
    }

    private function estimatedTimeForDifficulty(int $difficulty): int
    {
        return match (true) {
            $difficulty >= 10 => 120,
            $difficulty >= 9 => 105,
            $difficulty >= 7 => 90,
            $difficulty >= 5 => 75,
            default => 60,
        };
    }

    private function writeClassManifest(string $folder, int $classNumber, int $target, array $subjects, array $targets): void
    {
        $manifest = [
            'class' => $classNumber,
            'target_questions' => $target,
            'subjects' => $subjects,
            'difficulty_scale' => [
                '1-2' => 'Very Easy',
                '3-4' => 'Easy',
                '5-6' => 'Medium',
                '7-8' => 'Hard',
                '9' => 'Elite',
                '10' => 'Olympiad',
            ],
            'targets' => $targets,
        ];

        File::put(
            $folder . DIRECTORY_SEPARATOR . 'manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL
        );
    }

    private function writeTargetsCsv(string $path, array $targets): void
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, ['class', 'subject', 'difficulty', 'target_count', 'csv_file']);

        foreach ($targets as $target) {
            fputcsv($handle, [
                $target['class'],
                $target['subject'],
                $target['difficulty'],
                $target['target_count'],
                $target['csv_file'],
            ]);
        }

        fclose($handle);
    }

    private function writeGlobalReadme(string $base, int $target): void
    {
        $plannedTotal = $target * 10;
        $content = <<<MARKDOWN
# Quiz Question Bank Folder Plan

This folder is generated for the advanced quiz system.

- Classes: 1 to 10
- Target per class: {$target} questions
- Planned total: {$plannedTotal} questions
- Structure: `class-XX/difficulty-YY-label/subject.csv`
- Import format: compatible with Super Admin > Quiz Question Bank > Import
- Curriculum map: Nepal CDC-aligned core subjects, with common secondary optional pools

Each CSV starts with the import header and a few sample rows. Replace sample rows with real reviewed questions until the target count in `manifest.json` or `question-targets.csv` is reached.

Subject map:

- Classes 1-3: Nepali, English, Mathematics, Hamro Serofero, Mother Tongue or Local Subject
- Classes 4-5: Nepali, English, Mathematics, Science and Technology, Social Studies and Human Value Education, Health, Physical and Creative Arts, Mother Tongue or Local Subject
- Classes 6-8: Nepali, English, Mathematics, Science and Technology, Social Studies and Human Value Education, Health, Physical and Creative Arts, Mother Tongue or Local Subject, Local Curriculum
- Classes 9-10: Nepali, English, Mathematics, Science and Technology, Social Studies, plus common optional pools such as Optional Mathematics, Computer Science, Accountancy, Economics

Note: private schools may teach extra subjects such as General Knowledge, Moral Education, or Computer from lower classes. Keep those as school-extra/add-on pools instead of mixing them with CDC core folders.

Difficulty scale:

- 1-2: Very Easy
- 3-4: Easy
- 5-6: Medium
- 7-8: Hard
- 9: Elite
- 10: Olympiad

Recommended workflow:

1. Fill CSV files subject by subject.
2. Keep new questions as `review` status first.
3. Import through Super Admin.
4. Approve from Quiz Review Queue.
5. Check Quiz Readiness before running competitions.

MARKDOWN;

        File::put($base . DIRECTORY_SEPARATOR . 'README.md', $content);
    }
}
