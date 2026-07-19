<?php

namespace App\Services\Cas;

use App\Models\Cas\CurriculumUnit;
use App\Models\ClassModel;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;

/**
 * CdcCurriculumPack — loads the CDC 2083 (Basic Level 4-5) curriculum pack
 * into a tenant: units + learning-outcome indicators for the classes/subjects
 * that match the school's own class and subject names.
 *
 * Data: database/seeders/data/cdc_basic_45.json — digitized from
 * "विद्यार्थी मूल्याङ्कन मार्गदर्शन २०८३" (पाठ्यक्रम विकास केन्द्र).
 *
 * Idempotent: a unit whose (class, subject, title) already exists is skipped,
 * so re-loading never duplicates and never touches school edits.
 */
class CdcCurriculumPack
{
    /** Class labels the pack ships content for (matched against class names). */
    public static function availableClasses(): array
    {
        return array_keys(self::data()['classes'] ?? []);
    }

    /**
     * Load pack content into one school class.
     *
     * @return array{units:int, outcomes:int, subjects:int, message?:string}
     */
    public function load(int $classId, ?int $userId = null): array
    {
        $class = ClassModel::find($classId);
        if (! $class) {
            return ['units' => 0, 'outcomes' => 0, 'subjects' => 0, 'message' => 'Class not found.'];
        }

        $grade = self::detectGrade($class->name);
        $packClass = $grade !== null ? (self::data()['classes'][(string) $grade] ?? null) : null;
        if (! $packClass) {
            return [
                'units' => 0, 'outcomes' => 0, 'subjects' => 0,
                'message' => "The CDC pack covers classes 4-5 — \"{$class->name}\" didn't match either.",
            ];
        }

        $tenantSubjects = Subject::where('is_delete', 0)->get(['id', 'name']);

        $unitCount = 0; $outcomeCount = 0; $subjectCount = 0;

        DB::transaction(function () use ($packClass, $tenantSubjects, $classId, $userId, &$unitCount, &$outcomeCount, &$subjectCount) {
            foreach ($packClass['subjects'] as $packSubject) {
                $subject = self::matchSubject($tenantSubjects, $packSubject['match']);
                if (! $subject) {
                    continue; // school doesn't teach this subject (by name) — skip
                }
                $subjectCount++;

                $existingTitles = CurriculumUnit::where('class_id', $classId)
                    ->where('subject_id', $subject->id)
                    ->pluck('title')
                    ->map(fn ($t) => mb_strtolower(trim($t)))
                    ->flip();

                $order = (int) CurriculumUnit::where('class_id', $classId)
                    ->where('subject_id', $subject->id)->max('sort_order');

                foreach ($packSubject['units'] as $u) {
                    if (isset($existingTitles[mb_strtolower(trim($u['title']))])) {
                        continue; // already loaded / school already made it
                    }

                    $unit = CurriculumUnit::create([
                        'class_id'       => $classId,
                        'subject_id'     => $subject->id,
                        'title'          => $u['title'],
                        'content_domain' => $u['domain'] ?? null,
                        'source'         => 'cdc',
                        'sort_order'     => ++$order,
                        'created_by'     => $userId,
                    ]);
                    $unitCount++;

                    foreach (array_values($u['outcomes']) as $i => $o) {
                        $unit->outcomes()->create([
                            'content_area' => $o['area'] ?? null,
                            'description'  => $o['text'],
                            'sort_order'   => $i + 1,
                        ]);
                        $outcomeCount++;
                    }
                }
            }
        });

        return ['units' => $unitCount, 'outcomes' => $outcomeCount, 'subjects' => $subjectCount];
    }

    // ── Internals ───────────────────────────────────────────────────────────

    private static ?array $cache = null;

    private static function data(): array
    {
        return self::$cache ??= json_decode(
            (string) file_get_contents(database_path('seeders/data/cdc_basic_45.json')),
            true
        ) ?: [];
    }

    /** "Class 4", "कक्षा ४", "Four", "4" → 4. Null when no confident match. */
    public static function detectGrade(string $className): ?int
    {
        $name = mb_strtolower(trim($className));
        $name = strtr($name, ['४' => '4', '५' => '5']);

        if (preg_match('/(?:^|\D)([45])(?:\D|$)/u', $name, $m)) {
            return (int) $m[1];
        }
        if (str_contains($name, 'four')) return 4;
        if (str_contains($name, 'five')) return 5;

        return null;
    }

    private static function matchSubject($subjects, array $needles): ?Subject
    {
        foreach ($subjects as $subject) {
            $n = mb_strtolower($subject->name);
            foreach ($needles as $needle) {
                if (str_contains($n, mb_strtolower($needle))) {
                    return $subject;
                }
            }
        }

        return null;
    }
}
