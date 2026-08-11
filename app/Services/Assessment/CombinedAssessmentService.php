<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSource;
use App\Services\GradingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Combined assessments (V2 spec §12, §15).
 *
 * A combined assessment has no entries of its own — it folds the results of
 * other assessments together. Sources stay fully independent: they keep their
 * own results and lifecycle, and correcting one triggers recalculation of
 * everything that combines it.
 *
 * Five methods, all working on the SOURCE PERCENTAGES rather than raw marks,
 * so a 50-mark terminal and a 100-mark annual combine sensibly:
 *
 *   weighted          Σ(pct × weight) ÷ Σweight        — base 30% + current 70%
 *   aggregate         Σ marks, Σ full marks, then %    — the true "add them up"
 *   average           mean of the source percentages
 *   best_of           the single highest source percentage
 *   current_previous  the newest source that has a result; older ones are the
 *                     fallback for a student who missed the latest sitting
 *
 * Grading, ranking, governance, versioning and reporting are then identical to
 * any other assessment — the combined result is just an AssessmentResult.
 */
class CombinedAssessmentService
{
    public const METHOD_WEIGHTED         = 'weighted';
    public const METHOD_AGGREGATE        = 'aggregate';
    public const METHOD_AVERAGE          = 'average';
    public const METHOD_BEST_OF          = 'best_of';
    public const METHOD_CURRENT_PREVIOUS = 'current_previous';

    public function __construct(private GradingService $grader) {}

    /** Only combined assessments are folded from sources. */
    public function handles(Assessment $assessment): bool
    {
        return $assessment->type->usesSourceAssessments();
    }

    /**
     * Compute the combined result for every student appearing in any source.
     *
     * @return array{students:int, sources:int, method:string}
     */
    public function calculate(Assessment $assessment): array
    {
        $sources = $assessment->sources()->get();
        $method  = $assessment->combination_method ?: self::METHOD_WEIGHTED;

        if ($sources->isEmpty()) {
            return ['students' => 0, 'sources' => 0, 'method' => $method];
        }

        // Source results, keyed by student. Ordered so "current_previous" and
        // the base-first display both have a defined notion of newest.
        $byStudent = $this->sourceResultsByStudent($sources);
        if ($byStudent->isEmpty()) {
            return ['students' => 0, 'sources' => $sources->count(), 'method' => $method];
        }

        $grader = $this->grader->forScale($assessment->grading_system_id);

        DB::transaction(function () use ($assessment, $byStudent, $sources, $method, $grader) {
            foreach ($byStudent as $studentId => $rows) {
                $combined = $this->combine($rows, $sources, $method);

                if ($combined['percentage'] === null) {
                    continue;   // no usable source result for this student
                }

                $band = $grader->bandFor($combined['percentage']);
                $first = $rows->first();

                AssessmentResult::updateOrCreate(
                    ['assessment_id' => $assessment->id, 'student_id' => (int) $studentId],
                    [
                        'class_id'         => $first->class_id,
                        'section_id'       => $first->section_id,
                        'total_obtained'   => $combined['obtained'],
                        'total_full_marks' => $combined['full_marks'],
                        'percentage'       => $combined['percentage'],
                        'grade'            => $band['name'] ?? null,
                        // A combined result inherits pass/GPA only from its own
                        // rules, not from the sources — the school may combine
                        // graded exams into an ungraded summary, or vice versa.
                        'is_pass'          => $assessment->pass_rule_id
                            ? $combined['percentage'] >= $grader->derivedPassThreshold()
                            : null,
                        'gpa'              => null,
                        'subjects_counted' => $rows->count(),
                        'calculated_at'    => now(),
                    ]
                );
            }
        });

        return [
            'students' => $byStudent->count(),
            'sources'  => $sources->count(),
            'method'   => $method,
        ];
    }

    /**
     * Recalculate every combined assessment that consumes the given one.
     *
     * V2 §15: "Corrections to sources trigger dependent recalculation." Called
     * after a source is corrected, so a combined result can never quietly
     * disagree with the exam it was built from.
     *
     * @return array<int,int> combined assessment id => students recalculated
     */
    public function recalculateDependents(Assessment $source): array
    {
        $out = [];

        foreach ($source->dependents()->with('assessment')->get() as $link) {
            $combined = $link->assessment;

            // A published combined result is corrected deliberately through
            // ResultGovernanceService, not silently rewritten from here.
            if (! $combined || $combined->isPublished()) {
                continue;
            }

            $out[$combined->id] = $this->calculate($combined)['students'];
        }

        return $out;
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * @param  Collection<int,AssessmentSource>  $sources
     * @return Collection<int,Collection<int,AssessmentResult>> keyed by student id
     */
    private function sourceResultsByStudent(Collection $sources): Collection
    {
        $order = $sources->pluck('source_assessment_id')->values();

        return AssessmentResult::whereIn('assessment_id', $order)
            ->get()
            ->groupBy('student_id')
            // Keep each student's rows in the configured source order, so
            // "current" means the last configured source, not a database whim.
            ->map(fn ($rows) => $rows->sortBy(
                fn ($r) => $order->search($r->assessment_id)
            )->values());
    }

    /**
     * @param  Collection<int,AssessmentResult>  $rows
     * @param  Collection<int,AssessmentSource>  $sources
     * @return array{percentage:?float, obtained:float, full_marks:float}
     */
    private function combine(Collection $rows, Collection $sources, string $method): array
    {
        $scored = $rows->filter(fn ($r) => $r->percentage !== null);

        if ($scored->isEmpty()) {
            return ['percentage' => null, 'obtained' => 0.0, 'full_marks' => 0.0];
        }

        $obtained  = (float) $scored->sum('total_obtained');
        $fullMarks = (float) $scored->sum('total_full_marks');

        $percentage = match ($method) {
            self::METHOD_AGGREGATE => $fullMarks > 0
                ? round($obtained / $fullMarks * 100, 2)
                : null,

            self::METHOD_AVERAGE => round((float) $scored->avg('percentage'), 2),

            self::METHOD_BEST_OF => round((float) $scored->max('percentage'), 2),

            // The newest source with a result. A student who missed the latest
            // sitting keeps their previous result rather than losing it.
            self::METHOD_CURRENT_PREVIOUS => round((float) $scored->last()->percentage, 2),

            default => $this->weighted($scored, $sources),
        };

        return [
            'percentage' => $percentage,
            'obtained'   => $obtained,
            'full_marks' => $fullMarks,
        ];
    }

    /**
     * Weighted mean of the source percentages.
     *
     * Divides by the weight of the sources that ACTUALLY produced a result, so
     * a student missing one component is scored on what they sat rather than
     * being silently penalised against a full-weight denominator.
     */
    private function weighted(Collection $scored, Collection $sources): ?float
    {
        $weights = $sources->pluck('weight', 'source_assessment_id');

        $totalWeight = 0.0;
        $sum         = 0.0;

        foreach ($scored as $result) {
            // A source with no weight configured counts as 1, so a
            // half-configured combination still produces a sane number.
            $weight = (float) ($weights[$result->assessment_id] ?? 0);
            if ($weight <= 0) {
                $weight = 1.0;
            }

            $sum         += (float) $result->percentage * $weight;
            $totalWeight += $weight;
        }

        return $totalWeight > 0 ? round($sum / $totalWeight, 2) : null;
    }
}
