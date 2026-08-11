<?php

namespace App\Services\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Supplementary and improvement sittings (OPEN-004, map row 18).
 *
 * A retake is a full assessment in its own right — subjects, entries, marks,
 * governance, publication. What this service adds is the relationship: it
 * knows which sitting it repeats, which students are eligible, which subjects
 * each of them actually needs, and how the two results reconcile.
 *
 * The original is NEVER overwritten. Reconciliation marks it superseded and
 * points at the retake, so a transcript can show both and say which counts.
 */
class RetakeService
{
    public const KIND_SUPPLEMENTARY = 'supplementary';
    public const KIND_IMPROVEMENT   = 'improvement';

    /** How a retake result supersedes the original (OPEN-004). */
    public const POLICY_CAPPED  = 'capped';   // clamp to the pass mark — supplementary default
    public const POLICY_BEST_OF = 'best_of';  // whichever is higher — improvement default
    public const POLICY_LATEST  = 'latest';   // the retake simply replaces

    public const KINDS = [
        self::KIND_SUPPLEMENTARY => 'Supplementary — let a failing student pass',
        self::KIND_IMPROVEMENT   => 'Improvement — let a passing student raise a grade',
    ];

    public const POLICIES = [
        self::POLICY_CAPPED  => 'Capped at the pass mark',
        self::POLICY_BEST_OF => 'Best of the two attempts',
        self::POLICY_LATEST  => 'The retake replaces the original',
    ];

    /**
     * Create the retake sitting from a published parent.
     *
     * It inherits the parent's scope, subjects, components and result rules, so
     * the paper a student resits is the paper they failed.
     */
    public function create(
        Assessment $parent,
        string $kind = self::KIND_SUPPLEMENTARY,
        ?string $policy = null,
        ?User $actor = null,
        ?string $name = null,
    ): Assessment {
        if (! $parent->isPublished()) {
            throw new RetakeException('A retake can only follow a published assessment.');
        }
        if ($parent->parent_assessment_id) {
            throw new RetakeException('A retake cannot itself be retaken — create one from the original sitting.');
        }

        $policy ??= $kind === self::KIND_IMPROVEMENT ? self::POLICY_BEST_OF : self::POLICY_CAPPED;

        return DB::transaction(function () use ($parent, $kind, $policy, $actor, $name) {
            $retake = Assessment::create([
                'name'                 => $name ?: $parent->name.' — '.ucfirst($kind),
                'type'                 => $parent->type->value,
                'academic_session_id'  => $parent->academic_session_id,
                'exam_term_id'         => $parent->exam_term_id,
                'parent_assessment_id' => $parent->id,
                'retake_kind'          => $kind,
                'retake_policy'        => $policy,
                // Same rules as the original — a resit graded differently from
                // the paper it repeats would be indefensible.
                'grading_system_id'      => $parent->grading_system_id,
                'calculation_profile_id' => $parent->calculation_profile_id,
                'pass_rule_id'           => $parent->pass_rule_id,
                'gpa_rule_id'            => $parent->gpa_rule_id,
                // Ranking is deliberately NOT inherited: a supplementary cohort
                // is a handful of students, and ranking them is meaningless.
                'ranking_rule_id'        => null,
                'remark_rule_id'         => $parent->remark_rule_id,
                'created_by'             => $actor?->id,
            ]);

            foreach ($parent->scopes as $scope) {
                AssessmentScope::create(
                    collect($scope->getAttributes())
                        ->except(['id', 'assessment_id', 'created_at', 'updated_at'])
                        ->put('assessment_id', $retake->id)
                        ->all()
                );
            }

            foreach ($parent->subjects()->with('components')->get() as $subject) {
                $copy = AssessmentSubject::create(
                    collect($subject->getAttributes())
                        ->except(['id', 'assessment_id', 'created_at', 'updated_at'])
                        ->put('assessment_id', $retake->id)
                        ->all()
                );

                foreach ($subject->components as $component) {
                    \App\Models\Assessment\AssessmentComponent::create(
                        collect($component->getAttributes())
                            ->except(['id', 'assessment_subject_id', 'created_at', 'updated_at'])
                            ->put('assessment_subject_id', $copy->id)
                            ->all()
                    );
                }
            }

            return $retake;
        });
    }

    /**
     * Who needs this retake, and for which subjects.
     *
     * Supplementary: students who failed, and only the subjects they failed —
     * nobody resits a paper they passed.
     * Improvement: everyone who passed, all subjects.
     *
     * @return Collection<int,array{student:User, subjects:Collection}>
     */
    public function eligible(Assessment $retake): Collection
    {
        $parent = $retake->parentAssessment;
        if (! $parent) {
            return collect();
        }

        $wantsFailures = $retake->retake_kind !== self::KIND_IMPROVEMENT;

        $results = AssessmentResult::forAssessment($parent->id)
            ->with('student:id,name,last_name,roll_number,admission_number')
            ->get()
            ->filter(fn (AssessmentResult $r) => $wantsFailures
                ? $r->is_pass === false
                : $r->is_pass === true);

        if ($results->isEmpty()) {
            return collect();
        }

        $failedSubjects = AssessmentSubjectResult::where('assessment_id', $parent->id)
            ->whereIn('student_id', $results->pluck('student_id'))
            ->get()
            ->groupBy('student_id');

        // Map the parent's subject rows onto the retake's copies by subject_id.
        $retakeSubjects = $retake->subjects()->with('subject:id,name')->get()->keyBy('subject_id');
        $parentSubjects = $parent->subjects()->get()->keyBy('id');

        return $results->map(function (AssessmentResult $result) use (
            $failedSubjects, $retakeSubjects, $parentSubjects, $wantsFailures
        ) {
            $rows = $failedSubjects[$result->student_id] ?? collect();

            $needed = $wantsFailures
                ? $rows->filter(fn ($r) => $r->is_pass === false)
                : $rows;

            return [
                'student'  => $result->student,
                'original' => $result,
                'subjects' => $needed
                    ->map(fn ($r) => $retakeSubjects[$parentSubjects[$r->assessment_subject_id]->subject_id ?? null] ?? null)
                    ->filter()
                    ->values(),
            ];
        })->filter(fn ($row) => $row['student'] !== null)->values();
    }

    /**
     * Reconcile a published retake against its parent.
     *
     * Writes the official figure onto the retake's own result rows and marks
     * the original superseded. Nothing is deleted: both sittings remain, and
     * the transcript decides what to show.
     *
     * @return array{reconciled:int, policy:string}
     */
    public function reconcile(Assessment $retake): array
    {
        $parent = $retake->parentAssessment;
        if (! $parent) {
            throw new RetakeException('This assessment is not a retake.');
        }
        if ($retake->status !== AssessmentStatus::Published) {
            throw new RetakeException('Reconcile a retake only once its results are published.');
        }

        $policy    = $retake->retake_policy ?: self::POLICY_CAPPED;
        $passMark  = $this->passThreshold($retake);
        $originals = AssessmentResult::forAssessment($parent->id)->get()->keyBy('student_id');
        $count     = 0;

        DB::transaction(function () use ($retake, $parent, $originals, $policy, $passMark, &$count) {
            foreach (AssessmentResult::forAssessment($retake->id)->get() as $result) {
                $original = $originals[$result->student_id] ?? null;
                $official = $this->officialPercentage(
                    (float) $result->percentage,
                    $original ? (float) $original->percentage : null,
                    $policy,
                    $passMark,
                );

                $result->forceFill([
                    'percentage'       => $official,
                    'is_retake_result' => true,
                    // A capped retake passes by definition of the cap.
                    'is_pass'          => $retake->pass_rule_id ? ($official >= $passMark) : $result->is_pass,
                ])->save();

                if ($original) {
                    $original->forceFill(['superseded_by_assessment_id' => $retake->id])->save();
                }

                $count++;
            }
        });

        return ['reconciled' => $count, 'policy' => $policy];
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * The official percentage under the chosen policy.
     *
     * Capped is the one that matters: a supplementary exists so a student can
     * pass, not so they can out-score classmates who passed first time. Scoring
     * 90 on a resit therefore records the pass mark.
     */
    private function officialPercentage(float $retake, ?float $original, string $policy, float $passMark): float
    {
        return match ($policy) {
            self::POLICY_BEST_OF => $original !== null ? max($retake, $original) : $retake,
            self::POLICY_LATEST  => $retake,
            default              => min($retake, $passMark),   // capped
        };
    }

    /**
     * The percentage a capped retake is clamped to.
     *
     * The assessment's own pass rule is authoritative when it states a total
     * percentage — that IS the school's pass mark for this paper. Only when no
     * such condition exists do we fall back to the grade scale's derived line.
     *
     * The distinction is not academic: a scale whose lowest band starts at 0
     * (every mark is graded, nothing is "ungraded") has a derived line of 0,
     * and capping a supplementary at 0 would record every resit as a zero.
     */
    private function passThreshold(Assessment $retake): float
    {
        if ($retake->pass_rule_id) {
            $condition = \App\Models\Assessment\PassCondition::where('pass_rule_id', $retake->pass_rule_id)
                ->where('target', 'total')
                ->where('value_type', 'percent')
                ->orderBy('sort_order')
                ->first();

            if ($condition) {
                return (float) $condition->value;
            }
        }

        return app(\App\Services\GradingService::class)
            ->forScale($retake->grading_system_id)
            ->derivedPassThreshold();
    }
}
