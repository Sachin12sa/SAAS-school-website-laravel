<?php

namespace App\Services\Cas;

use App\Models\SiteSetting;

/**
 * CasSettings — the school's own CAS configuration (nothing hardcoded).
 *
 * The CDC 2083 guideline (classes 4-5, ratings 1-4) ships as the DEFAULT,
 * but every school decides:
 *   - which classes use CAS               (cas_classes: JSON class-id array)
 *   - how many rating levels + their text (cas_levels:  JSON [{value,en,np}])
 *   - which grading system maps % → grade (cas_grade_scale_id)
 *
 * The % formula adapts automatically: sum(ratings) ÷ (maxLevel × N) × 100.
 */
class CasSettings
{
    /** CDC guideline defaults (Table 2 — uplabdhistar 1-4). */
    public const DEFAULT_LEVELS = [
        ['value' => 1, 'en' => 'Below Basic', 'np' => 'आधारभूतभन्दा कम'],
        ['value' => 2, 'en' => 'Basic',       'np' => 'आधारभूत'],
        ['value' => 3, 'en' => 'Proficient',  'np' => 'दक्ष'],
        ['value' => 4, 'en' => 'Advanced',    'np' => 'उच्च'],
    ];

    /** The two rule sets a school can run. */
    public const MODE_CDC    = 'cdc';
    public const MODE_CUSTOM = 'custom';

    public const MODES = [
        self::MODE_CDC    => 'CDC 2083 (government guideline)',
        self::MODE_CUSTOM => 'School\'s own scheme (weighted)',
    ];

    /**
     * Which rule set applies to a class.
     *
     * Per class on purpose, not per school: a school commonly follows the CDC
     * guideline for grades 1–5 because it is required to, and runs its own
     * continuous assessment for 6–8 where it is free to. Both must be able to
     * run in the same year without a code change.
     *
     * CDC is the default, because that is the rule a Nepali school is held to
     * unless it has deliberately chosen otherwise.
     */
    public static function modeFor(?int $classId): string
    {
        if ($classId === null) {
            return self::MODE_CDC;
        }

        $raw   = SiteSetting::get('cas_modes');
        $modes = is_string($raw) ? (json_decode($raw, true) ?: []) : (array) $raw;

        $mode = $modes[(string) $classId] ?? self::MODE_CDC;

        return in_array($mode, [self::MODE_CDC, self::MODE_CUSTOM], true) ? $mode : self::MODE_CDC;
    }

    /** @return array<string,string> classId => mode */
    public static function modes(): array
    {
        $raw = SiteSetting::get('cas_modes');

        return is_string($raw) ? (json_decode($raw, true) ?: []) : (array) $raw;
    }

    public static function saveModes(array $modes): void
    {
        $clean = [];
        foreach ($modes as $classId => $mode) {
            if (in_array($mode, [self::MODE_CDC, self::MODE_CUSTOM], true)) {
                $clean[(string) (int) $classId] = $mode;
            }
        }

        SiteSetting::set('cas_modes', json_encode($clean));
    }

    /** Class ids CAS is enabled for. Empty array = every class (no restriction). */
    public static function classIds(): array
    {
        $raw = SiteSetting::get('cas_classes');
        $ids = is_string($raw) ? (json_decode($raw, true) ?: []) : (array) $raw;

        return array_values(array_filter(array_map('intval', $ids)));
    }

    /** Rating levels ordered by value asc: [{value:int, en:string, np:string}]. */
    public static function levels(): array
    {
        $raw = SiteSetting::get('cas_levels');
        $levels = is_string($raw) ? (json_decode($raw, true) ?: []) : [];

        $levels = collect($levels)
            ->filter(fn ($l) => isset($l['value']) && (int) $l['value'] >= 1 && ! empty($l['en']))
            ->map(fn ($l) => ['value' => (int) $l['value'], 'en' => (string) $l['en'], 'np' => (string) ($l['np'] ?? '')])
            ->unique('value')->sortBy('value')->values()->all();

        return $levels ?: self::DEFAULT_LEVELS;
    }

    /** Highest rating value — the divisor base in the % formula. */
    public static function maxLevel(): int
    {
        return max(1, (int) collect(self::levels())->max('value'));
    }

    /** Levels keyed by value → ['en' =>, 'np' =>] (drop-in for CasAssessment::LEVELS). */
    public static function levelMap(): array
    {
        return collect(self::levels())->keyBy('value')->map(fn ($l) => ['en' => $l['en'], 'np' => $l['np']])->all();
    }

    /** Grading system (grade_scales.id) CAS grades against — null = tenant default. */
    public static function gradeScaleId(): ?int
    {
        $id = SiteSetting::get('cas_grade_scale_id');

        return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
    }

    /** Threshold at/below which a student needs remedial support (सुधारात्मक सिकाइ). */
    public static function supportThreshold(): int
    {
        $v = SiteSetting::get('cas_support_threshold');

        return is_numeric($v) && (int) $v >= 1 ? (int) $v : 2;
    }

    /** Filter a class collection to CAS-enabled classes (no config = all classes). */
    public static function filterClasses($classes)
    {
        $ids = self::classIds();

        return empty($ids) ? $classes : $classes->filter(fn ($c) => in_array((int) $c->id, $ids, true))->values();
    }

    /** Persist settings from the settings form. */
    public static function save(array $classIds, array $levels, ?int $gradeScaleId, ?int $supportThreshold): void
    {
        SiteSetting::setMany([
            'cas_classes'           => json_encode(array_values(array_map('intval', $classIds))),
            'cas_levels'            => json_encode(array_values($levels)),
            'cas_grade_scale_id'    => $gradeScaleId ?: '',
            'cas_support_threshold' => $supportThreshold ?: 2,
        ]);
    }
}
