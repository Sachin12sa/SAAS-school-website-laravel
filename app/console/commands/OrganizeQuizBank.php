<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class OrganizeQuizBank extends Command
{
    protected $signature = 'quiz:organize-bank
        {--from=storage/app/quiz-staging : Flat per-class staging folder (class-XX/difficulty-NN/subject.csv)}
        {--to=/Users/sachinadhikari/Desktop/Shikshara/QUIZ : Canonical QUIZ folder root}
        {--backup=1 : Move existing General/Local/Optional into a timestamped _old-bank folder first}';

    protected $description = 'Organize the generated quiz bank into the QUIZ General/Local/Optional structure and rebuild manifest.json.';

    /** category (in CSV) → top-level folder. */
    private array $categoryFolders = ['core' => 'General', 'optional' => 'Optional', 'local' => 'Local'];

    public function handle(): int
    {
        $from = $this->resolve((string) $this->option('from'));
        $to = rtrim((string) $this->option('to'), '/');

        if (! File::isDirectory($from)) {
            $this->error("Staging folder not found: {$from}");

            return self::FAILURE;
        }

        if ($this->option('backup')) {
            $stamp = date('Ymd-His');
            $backup = $to . '/_old-bank-' . $stamp;
            foreach (array_values($this->categoryFolders) as $cat) {
                if (File::isDirectory($to . '/' . $cat)) {
                    File::ensureDirectoryExists($backup);
                    File::moveDirectory($to . '/' . $cat, $backup . '/' . $cat);
                }
            }
            $this->line('Backed up existing bank → ' . $backup);
        }

        $manifest = ['total_questions' => 0, 'classes' => []];
        $copied = 0;

        foreach (File::glob($from . '/class-*', GLOB_ONLYDIR) as $classDir) {
            $classSlug = basename($classDir);
            $bySubject = [];
            $classTotal = 0;

            foreach (File::glob($classDir . '/difficulty-*/*.csv') as $csv) {
                $category = $this->categoryOf($csv);
                $folder = $this->categoryFolders[$category] ?? 'General';
                $difficulty = basename(dirname($csv));
                $subject = basename($csv, '.csv');

                $dest = "{$to}/{$folder}/{$classSlug}/{$difficulty}";
                File::ensureDirectoryExists($dest);
                File::copy($csv, "{$dest}/{$subject}.csv");
                $copied++;

                $rows = max(0, count(file($csv, FILE_SKIP_EMPTY_LINES)) - 1); // minus header
                $bySubject[$subject] = ($bySubject[$subject] ?? 0) + $rows;
                $classTotal += $rows;
            }

            ksort($bySubject);
            $manifest['classes'][$classSlug] = ['total' => $classTotal, 'by_subject' => $bySubject];
            $manifest['total_questions'] += $classTotal;
            $this->line(sprintf('%s → %s questions', $classSlug, number_format($classTotal)));
        }

        ksort($manifest['classes']);
        File::put($to . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);

        $this->info('Organized ' . $copied . ' CSV files. Total questions: ' . number_format($manifest['total_questions']));
        $this->line('Manifest: ' . $to . '/manifest.json');

        return self::SUCCESS;
    }

    private function resolve(string $path): string
    {
        return str_starts_with($path, '/') ? $path : base_path(trim($path, '/'));
    }

    /** Read the category from the first data row's last column. */
    private function categoryOf(string $csv): string
    {
        $handle = fopen($csv, 'r');
        fgetcsv($handle, 0, ',', '"', '\\'); // header
        $row = fgetcsv($handle, 0, ',', '"', '\\');
        fclose($handle);

        $category = is_array($row) ? trim((string) end($row)) : 'core';

        return in_array($category, ['core', 'optional', 'local'], true) ? $category : 'core';
    }
}
