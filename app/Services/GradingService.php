<?php

namespace App\Services;

use App\Models\MarksGradeModel;
use Illuminate\Support\Collection;

/**
 * GradingService — adapts to ANY school's grading model.
 *
 * Resolution order for a grade band:
 *   1. The school's configured bands in `marks_grades` (name, grade_point, %range, remarks)
 *   2. A built-in NEB letter-grade fallback (used only when no bands are configured)
 *
 * Supported grading_system values:
 *   - 'letter' / 'neb_marks_grade' / 'gpa'  → letter grade + grade point (A+, A, B+ …)
 *   - 'division'                            → Distinction / First / Second / Third / Fail
 *   - 'percentage'                          → raw percentage, pass/fail only
 *
 * Pass marks are configurable per subject; the overall fail line is the floor
 * of the lowest configured band (or 35% under the NEB fallback).
 */
class GradingService
{
    /** Configured bands cached per grade-scale id for this request. */
    private array $bandCache = [];

    /** Which grade scale to resolve bands from (null = tenant default scale). */
    private ?int $scaleId = null;

    /** Grade against a specific scale set. Fluent — returns the same instance. */
    public function forScale(?int $scaleId): static
    {
        $this->scaleId = $scaleId;
        return $this;
    }

    // Built-in NEB fallback (used only when the school has not configured bands).
    private const NEB_FALLBACK = [
        ['min' => 90, 'name' => 'A+', 'gp' => 4.0, 'remark' => 'Outstanding'],
        ['min' => 80, 'name' => 'A',  'gp' => 3.6, 'remark' => 'Excellent'],
        ['min' => 70, 'name' => 'B+', 'gp' => 3.2, 'remark' => 'Very Good'],
        ['min' => 60, 'name' => 'B',  'gp' => 2.8, 'remark' => 'Good'],
        ['min' => 50, 'name' => 'C+', 'gp' => 2.4, 'remark' => 'Satisfactory'],
        ['min' => 40, 'name' => 'C',  'gp' => 2.0, 'remark' => 'Acceptable'],
        ['min' => 35, 'name' => 'D',  'gp' => 1.6, 'remark' => 'Basic/Pass'],
    ];

    // Standard division cutoffs (traditional percentage system).
    private const DIVISIONS = [
        ['min' => 80, 'name' => 'Distinction', 'remark' => 'Distinction'],
        ['min' => 60, 'name' => 'First Division', 'remark' => 'First Division'],
        ['min' => 45, 'name' => 'Second Division', 'remark' => 'Second Division'],
        ['min' => 33, 'name' => 'Third Division', 'remark' => 'Third Division'],
    ];

    // ── Public API ────────────────────────────────────────────────────────────

    public function gradeSubject(
        float $theoryObtained,
        float $practicalObtained,
        float $theoryFullMarks = 75,
        float $practicalFullMarks = 25,
        float $creditHour = 4,
        bool $isAbsent = false,
        ?float $theoryPassMarks = null,
        ?float $practicalPassMarks = null,
        ?string $gradingSystem = null
    ): array {
        $theoryFullMarks    = max($theoryFullMarks, 0);
        $practicalFullMarks = max($practicalFullMarks, 0);
        $theoryPassMarks    ??= $theoryFullMarks * 0.35;
        $practicalPassMarks ??= $practicalFullMarks * 0.40;

        $fullMarks  = max($theoryFullMarks + $practicalFullMarks, 1);
        $total      = $isAbsent ? 0 : $theoryObtained + $practicalObtained;
        $percentage = round(($total / $fullMarks) * 100, 2);

        $theoryPass    = $theoryFullMarks <= 0 || $theoryObtained >= $theoryPassMarks;
        $practicalPass = $practicalFullMarks <= 0 || $practicalObtained >= $practicalPassMarks;

        if ($isAbsent) {
            return $this->result('Abs', 0.0, 'Absent', $total, $percentage, $creditHour, false);
        }

        // Failing a component, or scoring below the pass line → Not Graded.
        if (! $theoryPass || ! $practicalPass || $percentage < $this->failThreshold()) {
            return $this->result('NG', 0.0, 'Not Graded', $total, $percentage, $creditHour, false);
        }

        $band = $this->resolveBand($percentage, $gradingSystem);

        return $this->result(
            $band['name'], (float) $band['gp'], $band['remark'],
            $total, $percentage, $creditHour, true
        );
    }

    public function calculateSubjectGrade(
        float $theoryObtained,
        float $practicalObtained,
        object $subject,
        bool $isAbsent = false,
        ?string $gradingSystem = null
    ): array {
        $creditHour = (float) (($subject->theory_credit_hour ?? 0) + ($subject->practical_credit_hour ?? 0));
        if ($creditHour <= 0) {
            $creditHour = (float) ($subject->credit_hour ?? 0);
        }

        return $this->gradeSubject(
            $theoryObtained,
            $practicalObtained,
            (float) ($subject->theory_full_marks ?? 75),
            (float) ($subject->practical_full_marks ?? 25),
            $creditHour > 0 ? $creditHour : 4,
            $isAbsent,
            (float) ($subject->theory_pass_marks ?? (($subject->theory_full_marks ?? 75) * 0.35)),
            (float) ($subject->practical_pass_marks ?? (($subject->practical_full_marks ?? 25) * 0.40)),
            $gradingSystem
        );
    }

    /**
     * Convert an overall percentage to a grade/division NAME for the result row.
     * (This is the method PositionService relies on.)
     */
    public function percentageToGrade(float $percentage, ?string $gradingSystem = null): string
    {
        if ($percentage < $this->failThreshold() && ! $this->isDivision($gradingSystem)) {
            return 'NG';
        }
        return $this->resolveBand($percentage, $gradingSystem)['name'];
    }

    /**
     * The raw grade band for a percentage, with NO pass/fail judgement applied.
     *
     * gradeSubject() and percentageToGrade() deliberately fold pass logic in
     * (returning NG below the line), which is right for the V1 flow. The V2
     * engine decides pass separately through an optional Pass Rule, so it needs
     * the band on its own — and must get it from the same resolution everything
     * else uses rather than reimplementing band lookup.
     *
     * @return array{name:string, gp:float, remark:string}
     */
    public function bandFor(float $percentage, ?string $gradingSystem = null): array
    {
        return $this->resolveBand($percentage, $gradingSystem);
    }

    /**
     * The derived pass line — floor of the lowest configured band, else the
     * school's default_pass_percentage, else 35. Exposed so an optional Pass
     * Rule can adopt it as its default instead of inventing its own number.
     */
    public function derivedPassThreshold(): float
    {
        return $this->failThreshold();
    }

    public function calculateGpa(Collection|array $subjectResults): array
    {
        $results = collect($subjectResults);
        $hasNg   = $results->contains(fn ($r) => in_array($r['letter_grade'] ?? null, ['NG', 'Abs'], true));

        if ($hasNg || $results->isEmpty()) {
            return ['gpa' => 0.00, 'status' => 'NG'];
        }

        // The scale's methodology decides HOW subject grade points aggregate.
        if ($this->methodology() === 'simple') {
            // Simple Average: every subject counts equally.
            $gpa = $results->avg(fn ($r) => (float) ($r['grade_point'] ?? 0));

            return ['gpa' => round((float) $gpa, 2), 'status' => 'Graded'];
        }

        // credit_weighted (NEB) and cgpa: weight by credit hours. gradeSubject()
        // already resolves credit as (theory+practical credit) with credit_hour
        // as the fallback, which covers both variants with our data model.
        $creditTotal = (float) $results->sum(fn ($r) => (float) ($r['credit_hour'] ?? 0));
        if ($creditTotal <= 0) {
            return ['gpa' => 0.00, 'status' => 'NG'];
        }

        $weightedTotal = (float) $results->sum(
            fn ($r) => (float) ($r['grade_point'] ?? 0) * (float) ($r['credit_hour'] ?? 0)
        );

        return ['gpa' => round($weightedTotal / $creditTotal, 2), 'status' => 'Graded'];
    }

    /** Methodology cache per scale id for this request. */
    private array $methodologyCache = [];

    /** The active scale's GPA methodology ('simple' | 'credit_weighted' | 'cgpa'). */
    private function methodology(): string
    {
        $key = $this->scaleId ?? 'default';
        if (isset($this->methodologyCache[$key])) {
            return $this->methodologyCache[$key];
        }

        try {
            $scale = $this->scaleId !== null
                ? \App\Models\GradeScale::find($this->scaleId)
                : \App\Models\GradeScale::defaultScale();

            return $this->methodologyCache[$key] = $scale->methodology ?? 'credit_weighted';
        } catch (\Throwable) {
            return $this->methodologyCache[$key] = 'credit_weighted';
        }
    }

    /**
     * The active grade scale + pass line, shaped for the browser so the
     * marks-entry screen can grade live, identically to the server.
     *
     * Returns: ['system' => ..., 'failThreshold' => float, 'bands' => [['min','name','gp','remark'], ...]]
     * Bands are ordered high → low so the client can pick the first match.
     */
    public function scaleForClient(?string $gradingSystem = null): array
    {
        if ($this->isDivision($gradingSystem)) {
            return [
                'system'        => 'division',
                'failThreshold' => 33.0,
                'bands'         => array_map(fn ($d) => [
                    'min' => (float) $d['min'], 'name' => $d['name'], 'gp' => 0.0, 'remark' => $d['remark'],
                ], self::DIVISIONS),
            ];
        }

        $configured = $this->configuredBands();
        $bands = $configured->isNotEmpty()
            ? $configured->map(fn ($b) => [
                'min'    => (float) $b->percent_from,
                'name'   => $b->name,
                'gp'     => (float) $b->grade_point,
                'remark' => $b->remarks ?? $b->name,
            ])->values()->all()
            : array_map(fn ($b) => [
                'min' => (float) $b['min'], 'name' => $b['name'], 'gp' => (float) $b['gp'], 'remark' => $b['remark'],
            ], self::NEB_FALLBACK);

        return [
            'system'        => 'letter',
            'failThreshold' => $this->failThreshold(),
            'bands'         => $bands,
        ];
    }

    // ── Band resolution (config-driven) ─────────────────────────────────────────

    private function isDivision(?string $gradingSystem): bool
    {
        return $gradingSystem === 'division';
    }

    /**
     * Resolve the grade band for a percentage.
     * Division system → Distinction/First/Second/Third.
     * Otherwise → school-configured bands, falling back to NEB.
     */
    private function resolveBand(float $percentage, ?string $gradingSystem): array
    {
        if ($this->isDivision($gradingSystem)) {
            foreach (self::DIVISIONS as $div) {
                if ($percentage >= $div['min']) {
                    return ['name' => $div['name'], 'gp' => 0.0, 'remark' => $div['remark']];
                }
            }
            return ['name' => 'Fail', 'gp' => 0.0, 'remark' => 'Fail'];
        }

        // Configured bands first.
        foreach ($this->configuredBands() as $band) {
            $from = (float) $band->percent_from;
            $to   = (float) ($band->percent_to ?? 100);
            if ($percentage >= $from && $percentage <= $to + 0.0001) {
                return ['name' => $band->name, 'gp' => (float) $band->grade_point, 'remark' => $band->remarks ?? $band->name];
            }
        }

        // NEB fallback.
        foreach (self::NEB_FALLBACK as $band) {
            if ($percentage >= $band['min']) {
                return ['name' => $band['name'], 'gp' => $band['gp'], 'remark' => $band['remark']];
            }
        }

        return ['name' => 'NG', 'gp' => 0.0, 'remark' => 'Not Graded'];
    }

    /**
     * The overall pass line: floor of the lowest configured band; otherwise the
     * school's configured default_pass_percentage (School Settings → Academic),
     * falling back to 35. Guards against the setting being saved as '' (→ 0).
     */
    private function failThreshold(): float
    {
        $bands = $this->configuredBands();
        if ($bands->isNotEmpty()) {
            return (float) $bands->min('percent_from');
        }

        try {
            $pass = \App\Models\SiteSetting::get('default_pass_percentage', 35);
        } catch (\Throwable) {
            $pass = 35;
        }
        return (is_numeric($pass) && (float) $pass > 0) ? (float) $pass : 35.0;
    }

    /** Configured bands for the active scale, ordered high→low, cached per scale. */
    private function configuredBands(): Collection
    {
        $key = $this->scaleId ?? 'default';
        if (array_key_exists($key, $this->bandCache)) {
            return $this->bandCache[$key];
        }

        try {
            $scaleId = $this->scaleId ?? optional(\App\Models\GradeScale::defaultScale())->id;
            $bands = MarksGradeModel::query()
                ->when($scaleId !== null, fn ($q) => $q->where('grade_scale_id', $scaleId))
                ->orderByDesc('percent_from')
                ->get();
        } catch (\Throwable) {
            $bands = collect();
        }

        return $this->bandCache[$key] = $bands;
    }

    // ── Result shape ────────────────────────────────────────────────────────────

    private function result(
        string $letterGrade,
        float $gradePoint,
        string $remark,
        float $total,
        float $percentage,
        float $creditHour,
        bool $passed = true
    ): array {
        return [
            'letter_grade' => $letterGrade,
            'grade_point'  => $gradePoint,
            'remark'       => $remark,
            'total'        => $total,
            'percentage'   => $percentage,
            'credit_hour'  => $creditHour,
            'passed'       => $passed,
        ];
    }
}
