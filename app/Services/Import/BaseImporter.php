<?php

namespace App\Services\Import;

use App\Helpers\NepaliCalendar;
use App\Models\ImportBatch;

/**
 * Contract for one importable entity in the central Import Hub.
 *
 * Each importer declares its system fields (for AI/rule-based column
 * mapping), a downloadable template with realistic Nepali demo rows,
 * and knows how to create + roll back its own records.
 */
abstract class BaseImporter
{
    /** IDs created during the current run — saved to the batch for rollback. */
    protected array $createdIds = [];

    /** Machine key, e.g. 'staff', 'books' */
    abstract public function type(): string;

    /** Human label, e.g. 'Staff & Teachers' */
    abstract public function label(): string;

    /** Bootstrap icon class for the hub card */
    abstract public function icon(): string;

    /** field => human description; shown in mapping UI + sent to AI */
    abstract public function systemFields(): array;

    /** field => [header aliases] for the rule-based mapping fallback */
    abstract public function fieldAliases(): array;

    /** Header keywords that strongly indicate this entity type */
    abstract public function detectionKeywords(): array;

    /** Columns of the downloadable CSV template */
    abstract public function templateColumns(): array;

    /** Realistic demo rows for the template (doubles as test/demo data) */
    abstract public function sampleRows(): array;

    /**
     * Import one mapped row (field => value).
     *
     * @return string|null  error message, or null on success
     */
    abstract public function importRow(array $data, ImportBatch $batch): ?string;

    /** Delete everything this batch created. Returns number of records removed. */
    abstract public function rollback(ImportBatch $batch): int;

    /** Fields that must be mapped + non-empty for a row to import */
    public function requiredFields(): array
    {
        return ['name'];
    }

    public function createdIds(): array
    {
        return $this->createdIds;
    }

    // ── Shared helpers ───────────────────────────────────────────────────

    /** Parse a date string; auto-converts Nepali B.S. dates (2070-2099) to A.D. */
    protected function parseDate(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        // B.S. date like 2078-01-15 or 2078/01/15
        if (preg_match('#^(20[5-9]\d)[-/](\d{1,2})[-/](\d{1,2})$#', $value, $m)) {
            try {
                return NepaliCalendar::bsToAd((int) $m[1], (int) $m[2], (int) $m[3])->toDateString();
            } catch (\Throwable) {
                // fall through to strtotime
            }
        }

        $ts = strtotime($value);

        return $ts ? date('Y-m-d', $ts) : null;
    }

    protected function normalizeGender(?string $value): ?string
    {
        return match (strtolower(trim((string) $value))) {
            'male', 'm', 'boy', 'पुरुष' => 'Male',
            'female', 'f', 'girl', 'महिला' => 'Female',
            'other', 'o' => 'Other',
            default => null,
        };
    }
}
