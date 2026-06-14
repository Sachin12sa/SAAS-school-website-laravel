<?php

namespace App\Services\Import;

use App\Models\ImportBatch;
use App\Models\Subject;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SubjectImporter extends BaseImporter
{
    private ?array $usedNames = null;
    private ?array $usedCodes = null;

    public function type(): string
    {
        return 'subjects';
    }

    public function label(): string
    {
        return 'Subjects';
    }

    public function icon(): string
    {
        return 'bi-journal-bookmark';
    }

    public function systemFields(): array
    {
        return [
            'skip'                 => '— Skip / ignore this column —',
            'name'                 => 'Subject name (required, e.g. Mathematics)',
            'code'                 => 'Subject code (auto-generated if blank, e.g. MATH)',
            'type'                 => 'Type — Theory or Practical (default: Theory)',
            'full_marks'           => 'Theory full marks (default: 100)',
            'pass_marks'           => 'Theory pass marks (default: 40)',
            'practical_full_marks' => 'Practical full marks (default: 0)',
            'practical_pass_marks' => 'Practical pass marks (default: 0)',
            'credit_hour'          => 'Credit hour (default: 4)',
            'author'               => 'Textbook author / publisher (optional)',
        ];
    }

    public function fieldAliases(): array
    {
        return [
            'name'                 => ['name', 'subject', 'subject_name', 'title', 'bisaya'],
            'code'                 => ['code', 'subject_code', 'short_code', 'abbr', 'abbreviation'],
            'type'                 => ['type', 'subject_type', 'nature', 'kind'],
            'full_marks'           => ['full_marks', 'theory_full_marks', 'full', 'fm', 'total_marks', 'max_marks', 'theory_full'],
            'pass_marks'           => ['pass_marks', 'theory_pass_marks', 'pass', 'pm', 'theory_pass'],
            'practical_full_marks' => ['practical_full_marks', 'practical_full', 'pr_full', 'prac_full'],
            'practical_pass_marks' => ['practical_pass_marks', 'practical_pass', 'pr_pass', 'prac_pass'],
            'credit_hour'          => ['credit_hour', 'credit', 'credits', 'ch', 'credit_hours'],
            'author'               => ['author', 'publisher', 'book_author', 'writer'],
        ];
    }

    public function detectionKeywords(): array
    {
        return ['subject', 'subject_code', 'credit_hour', 'full_marks', 'pass_marks', 'theory', 'practical'];
    }

    public function templateColumns(): array
    {
        return ['name', 'code', 'type', 'full_marks', 'pass_marks', 'practical_full_marks', 'practical_pass_marks', 'credit_hour', 'author'];
    }

    public function sampleRows(): array
    {
        return [
            ['English',                        'ENG',  'Theory',    '100', '40', '0',  '0',  '4', ''],
            ['Nepali',                         'NEP',  'Theory',    '100', '40', '0',  '0',  '4', ''],
            ['Mathematics',                    'MATH', 'Theory',    '100', '40', '0',  '0',  '5', ''],
            ['Science',                        'SCI',  'Theory',    '75',  '30', '25', '10', '4', ''],
            ['Social Studies',                 'SOC',  'Theory',    '100', '40', '0',  '0',  '4', ''],
            ['Health & Physical Education',    'HPE',  'Theory',    '75',  '30', '25', '10', '3', ''],
            ['Computer Science',               'COMP', 'Practical', '50',  '20', '50', '20', '3', ''],
            ['Optional Mathematics',           'OMATH','Theory',    '100', '40', '0',  '0',  '4', ''],
            ['Accountancy',                    'ACC',  'Theory',    '100', '40', '0',  '0',  '4', ''],
            ['Economics',                      'ECO',  'Theory',    '100', '40', '0',  '0',  '4', ''],
            ['Moral Education',                'MORAL','Theory',    '50',  '20', '0',  '0',  '2', ''],
        ];
    }

    public function importRow(array $data, ImportBatch $batch): ?string
    {
        $tenantId = $batch->tenant_id;
        $name = trim($data['name'] ?? '');

        if ($name === '') {
            return 'Missing subject name';
        }

        $this->loadCaches($tenantId);

        if (isset($this->usedNames[mb_strtolower($name)])) {
            return "Subject \"{$name}\" already exists — skipped";
        }

        $code = $this->resolveCode($data['code'] ?? '', $name);

        $theoryFull = $this->intOr($data['full_marks'] ?? null, 100);
        $theoryPass = $this->intOr($data['pass_marks'] ?? null, 40);
        $pracFull   = $this->intOr($data['practical_full_marks'] ?? null, 0);
        $pracPass   = $this->intOr($data['practical_pass_marks'] ?? null, 0);
        $credit     = (float) ($data['credit_hour'] ?? 0) ?: 4;

        // Keep pass marks within full marks so the row never violates app rules.
        $theoryPass = min($theoryPass, $theoryFull);
        $pracPass   = min($pracPass, $pracFull);

        $subject = Subject::create([
            'tenant_id'             => $tenantId,
            'name'                  => $name,
            'code'                  => $code,
            'author'               => trim($data['author'] ?? '') ?: null,
            'type'                  => $this->normalizeType($data['type'] ?? null),
            'theory_full_marks'     => $theoryFull,
            'theory_pass_marks'     => $theoryPass,
            'practical_full_marks'  => $pracFull,
            'practical_pass_marks'  => $pracPass,
            'theory_credit_hour'    => $credit,
            'practical_credit_hour' => 0,
            'credit_hour'           => $credit,
            'calculate_marks'       => true,
            'status'                => 0, // 0 = Active
            'is_delete'             => 0,
            'created_by'            => Auth::id(),
        ]);

        $this->createdIds[]                       = $subject->id;
        $this->usedNames[mb_strtolower($name)]    = true;
        $this->usedCodes[mb_strtolower($code)]    = true;

        return null;
    }

    public function rollback(ImportBatch $batch): int
    {
        $ids = $batch->created_ids ?? [];

        if (empty($ids)) {
            return 0;
        }

        return Subject::withoutGlobalScope('tenant')
            ->where('tenant_id', $batch->tenant_id)
            ->whereIn('id', $ids)
            ->delete();
    }

    // ── Internals ────────────────────────────────────────────────────────

    private function loadCaches(string $tenantId): void
    {
        if ($this->usedNames !== null) {
            return;
        }

        $rows = Subject::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('is_delete', 0)
            ->get(['name', 'code']);

        $this->usedNames = $rows->mapWithKeys(fn ($s) => [mb_strtolower((string) $s->name) => true])->toArray();
        $this->usedCodes = $rows->filter(fn ($s) => filled($s->code))
            ->mapWithKeys(fn ($s) => [mb_strtolower((string) $s->code) => true])->toArray();
    }

    /** Use the given code (made unique) or derive one from the name. */
    private function resolveCode(string $code, string $name): string
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));

        if ($code === '') {
            $code = strtoupper(Str::of($name)->ascii()->replaceMatches('/[^A-Za-z0-9]/', '')->substr(0, 6));
            $code = $code ?: 'SUB';
        }

        $base = $code;
        $n = 1;
        while (isset($this->usedCodes[mb_strtolower($code)])) {
            $code = $base.(++$n);
        }

        return $code;
    }

    private function normalizeType(?string $value): int
    {
        return match (strtolower(trim((string) $value))) {
            '1', 'practical', 'prac', 'lab' => 1,
            default => 0, // Theory
        };
    }

    private function intOr($value, int $default): int
    {
        $value = trim((string) $value);

        return $value === '' || ! is_numeric($value) ? $default : (int) $value;
    }
}
