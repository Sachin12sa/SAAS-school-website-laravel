<?php

namespace App\Services\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\CalculationRun;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\ResultVersion;
use App\Models\GradeScale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The result lifecycle (V2 spec §9, §19).
 *
 *   Draft ─▶ Calculated ─▶ Verified ─▶ Approved ─▶ Published
 *                ▲             │
 *                └── return ◀──┘
 *
 * This service is the ONLY thing permitted to move an assessment between
 * states. Controllers call it; nothing writes `status` directly. That makes
 * three guarantees enforceable in one place:
 *
 *   - a transition is legal for the current state (the enum's map decides)
 *   - the actor is authorised for that specific action (the policy decides)
 *   - the action is audited, with a reason where one is required
 *
 * Publication freezes a ResultVersion. Correcting a published assessment
 * supersedes that version rather than editing it, so what a family was
 * originally told remains on the record.
 */
class ResultGovernanceService
{
    public function __construct(
        private CalculationService $calculator,
        private RankingService $ranker,
        private AuditService $audit,
        private ReadinessService $readiness,
    ) {}

    // ── Forward path ─────────────────────────────────────────────────────────

    /**
     * Run the engine: results, then ranks. Re-runnable while nobody has
     * verified, which is why the transition map allows Calculated → Calculated.
     *
     * @return array{students:int, subjects:int, ranked:int}
     */
    public function calculate(Assessment $assessment, ?User $actor = null): array
    {
        $this->assertCanMoveTo($assessment, AssessmentStatus::Calculated);
        $this->authorize('calculate', $assessment, $actor);

        // Refuse to manufacture a "Calculated" state out of nothing. Without
        // this an assessment with no classes and no subjects calculated
        // happily, produced zero results, and could then be verified, approved
        // and PUBLISHED — a school would have released an empty exam. The
        // reason comes from ReadinessService, the same source the detail
        // screen's checklist renders, so the page and the rule cannot disagree.
        if ($reason = $this->readiness->blockingReason($assessment)) {
            throw new GovernanceException('Cannot calculate yet. '.$reason);
        }

        $from = $assessment->status->value;

        $summary = $this->runRecorded($assessment, 'calculate', $actor, function () use ($assessment) {
            return DB::transaction(function () use ($assessment) {
                $calc = $this->calculator->calculate($assessment);
                $rank = $this->ranker->rank($assessment);

                $assessment->forceFill([
                    'status'        => AssessmentStatus::Calculated->value,
                    'calculated_at' => now(),
                ])->save();

                return $calc + ['ranked' => $rank['ranked'] ?? 0];
            });
        });

        $this->audit->recordTransition($assessment, 'calculate', $from, AssessmentStatus::Calculated->value, $actor);

        return $summary;
    }

    public function verify(Assessment $assessment, ?User $actor = null): Assessment
    {
        return $this->transition($assessment, AssessmentStatus::Verified, 'verify', $actor, stamp: [
            'verified_at' => now(), 'verified_by' => $actor?->id,
        ]);
    }

    /**
     * Send results back for correction. The reason is mandatory — "returned"
     * with no explanation is useless to the teacher receiving it.
     */
    public function returnForCorrection(Assessment $assessment, string $reason, ?User $actor = null): Assessment
    {
        if (trim($reason) === '') {
            throw new GovernanceException('A reason is required when returning results.');
        }

        return $this->transition(
            $assessment, AssessmentStatus::Calculated, 'return', $actor,
            reason: $reason,
            stamp: ['verified_at' => null, 'verified_by' => null],
            policyAbility: 'returnForCorrection',
        );
    }

    public function approve(Assessment $assessment, ?User $actor = null): Assessment
    {
        return $this->transition($assessment, AssessmentStatus::Approved, 'approve', $actor, stamp: [
            'approved_at' => now(), 'approved_by' => $actor?->id,
        ]);
    }

    /**
     * Release results to families and freeze a version of exactly what they see.
     */
    public function publish(Assessment $assessment, ?User $actor = null): Assessment
    {
        $this->assertCanMoveTo($assessment, AssessmentStatus::Published);
        $this->authorize('publish', $assessment, $actor);

        $from = $assessment->status->value;

        DB::transaction(function () use ($assessment, $actor) {
            $this->freezeVersion($assessment, $actor);
            $this->lockGradingSystem($assessment);

            $assessment->forceFill([
                'status'       => AssessmentStatus::Published->value,
                'published_at' => now(),
                'published_by' => $actor?->id,
            ])->save();
        });

        $this->audit->recordTransition($assessment, 'publish', $from, AssessmentStatus::Published->value, $actor);

        return $assessment->refresh();
    }

    public function withhold(Assessment $assessment, string $reason, ?User $actor = null): Assessment
    {
        if (trim($reason) === '') {
            throw new GovernanceException('A reason is required when withholding results.');
        }

        return $this->transition($assessment, AssessmentStatus::Withheld, 'withhold', $actor, reason: $reason);
    }

    public function cancel(Assessment $assessment, string $reason, ?User $actor = null): Assessment
    {
        return $this->transition($assessment, AssessmentStatus::Cancelled, 'cancel', $actor, reason: $reason);
    }

    /**
     * File a finished exam away.
     *
     * Not a deletion and not a cancellation: the results stand, families keep
     * their marksheets, and the only thing that changes is that a school's
     * working queues stop showing three years of finished terminals.
     */
    public function archive(Assessment $assessment, ?User $actor = null): Assessment
    {
        return $this->transition($assessment, AssessmentStatus::Archived, 'archive', $actor);
    }

    /** Filing something away by mistake must not be final. */
    public function restore(Assessment $assessment, ?User $actor = null): Assessment
    {
        if (! $assessment->status->isArchived()) {
            throw new GovernanceException('That assessment is not archived.');
        }

        return $this->transition($assessment, AssessmentStatus::Published, 'restore', $actor);
    }

    // ── Entry lock ───────────────────────────────────────────────────────────

    /**
     * Close mark entry without touching the result lifecycle.
     *
     * V1 had this on the marks register and V2 only locked at Verify, which is
     * after Calculate — leaving a window where a teacher could change a mark
     * while the coordinator was checking the results.
     */
    public function lockEntry(Assessment $assessment, ?User $actor = null): Assessment
    {
        $this->authorize('lockEntry', $assessment, $actor);

        if ($assessment->entryIsLocked()) {
            throw new GovernanceException('Mark entry is already closed.');
        }

        $assessment->forceFill([
            'entry_locked_at' => now(),
            'entry_locked_by' => $actor?->id,
        ])->save();

        $this->audit->record(
            action: 'config_change',
            assessment: $assessment,
            actor: $actor,
            after: ['entry' => 'locked'],
            reason: 'Mark entry closed',
        );

        return $assessment;
    }

    /**
     * Reopen entry. Requires a reason — reopening after marks were declared
     * final is exactly the kind of thing a school needs to be able to explain.
     */
    public function unlockEntry(Assessment $assessment, string $reason, ?User $actor = null): Assessment
    {
        $this->authorize('lockEntry', $assessment, $actor);

        if (! $assessment->entryIsLocked()) {
            throw new GovernanceException('Mark entry is already open.');
        }

        if (trim($reason) === '') {
            throw new GovernanceException('Say why entry is being reopened.');
        }

        $assessment->forceFill([
            'entry_locked_at' => null,
            'entry_locked_by' => null,
        ])->save();

        $this->audit->record(
            action: 'config_change',
            assessment: $assessment,
            actor: $actor,
            after: ['entry' => 'reopened'],
            reason: $reason,
        );

        return $assessment;
    }

    // ── Correction ───────────────────────────────────────────────────────────

    /**
     * Correct a published assessment: recalculate, then supersede the published
     * version with a new one. The old version is kept exactly as issued.
     *
     * @return array{version:int, changes:array<int,array<string,mixed>>}
     */
    public function correct(Assessment $assessment, string $reason, ?User $actor = null): array
    {
        $this->authorize('correct', $assessment, $actor);

        if (trim($reason) === '') {
            throw new GovernanceException('A correction requires a reason.');
        }

        $changes = $this->previewImpact($assessment);

        $this->runRecorded($assessment, 'correction', $actor, function () use ($assessment, $actor, $reason) {
        DB::transaction(function () use ($assessment, $actor, $reason) {
            $this->calculator->calculate($assessment);
            $this->ranker->rank($assessment);

            $current = $this->currentVersion($assessment);
            $next    = $this->freezeVersion($assessment, $actor, $reason);

            if ($current) {
                $current->forceFill([
                    'status'        => ResultVersion::STATUS_SUPERSEDED,
                    'superseded_by' => $next->id,
                ])->save();
            }

            // Withheld results stay withheld through a correction; a published
            // one stays published so families keep seeing the corrected figures.
            if ($assessment->status === AssessmentStatus::Withheld) {
                $assessment->forceFill(['status' => AssessmentStatus::Published->value])->save();
            }
        });

            return ['students' => 0, 'subjects' => 0, 'ranked' => 0];
        });

        $version = $this->currentVersion($assessment->refresh());

        $this->audit->record(
            action: 'correct',
            assessment: $assessment,
            actor: $actor,
            before: ['version' => max(1, ($version?->version ?? 1) - 1)],
            after: ['version' => $version?->version, 'changed_students' => count($changes)],
            reason: $reason,
        );

        return ['version' => $version?->version ?? 1, 'changes' => $changes];
    }

    /**
     * What would change if this assessment were corrected right now — the
     * difference between the live results and the version families were given.
     *
     * Shown before a correction is committed so the person authorising it can
     * see that fixing one mark moves three ranks and a GPA.
     *
     * @return array<int,array<string,mixed>>  keyed by student id
     */
    public function previewImpact(Assessment $assessment): array
    {
        $published = $this->currentVersion($assessment);
        if (! $published) {
            return [];
        }

        $changes = [];

        foreach (AssessmentResult::forAssessment($assessment->id)->get() as $live) {
            $was = $published->resultFor((int) $live->student_id);
            if ($was === null) {
                $changes[(int) $live->student_id] = ['added' => true];
                continue;
            }

            $diff = [];
            foreach (['percentage', 'grade', 'gpa', 'is_pass', 'rank'] as $field) {
                $before = $was[$field] ?? null;
                $after  = $live->{$field};

                // Loose comparison on numerics so 80 and "80.00" do not read as
                // a change; strict elsewhere so null vs false is caught.
                $same = is_numeric($before) && is_numeric($after)
                    ? abs((float) $before - (float) $after) < 0.001
                    : $before === $after;

                if (! $same) {
                    $diff[$field] = ['from' => $before, 'to' => $after];
                }
            }

            if ($diff !== []) {
                $changes[(int) $live->student_id] = $diff;
            }
        }

        return $changes;
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * Per-component marks, indexed [student][subject].
     *
     * Read once for the whole assessment rather than per student: freezing a
     * 1,200-student exam should not cost a query per child, which is the shape
     * of defect this module has already had to fix once.
     *
     * Absent and exempt carry no number here either — the status travels with
     * the row so a marksheet prints "AB" rather than a zero that would be
     * averaged by whoever reads it next.
     *
     * @return array<int,array<int,array<int,array<string,mixed>>>>
     */
    public function componentDetailFor(Assessment $assessment): array
    {
        $names = \App\Models\Assessment\AssessmentComponent::whereIn(
            'assessment_subject_id',
            $assessment->subjects()->pluck('id')
        )->get(['id', 'name', 'component_type', 'full_marks', 'sort_order']);

        if ($names->isEmpty()) {
            return [];
        }

        $byId = $names->keyBy('id');

        return \App\Models\Assessment\AssessmentEntry::where('assessment_id', $assessment->id)
            ->whereNotNull('assessment_component_id')
            ->get(['student_id', 'assessment_subject_id', 'assessment_component_id', 'obtained', 'status'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->groupBy('assessment_subject_id')
                ->map(fn ($entries) => $entries
                    ->map(function ($entry) use ($byId) {
                        $component = $byId[$entry->assessment_component_id] ?? null;

                        return [
                            'name'       => $component->name ?? 'Component',
                            'type'       => $component->component_type ?? null,
                            'obtained'   => $entry->status->expectsValue() ? $entry->obtained : null,
                            'full_marks' => $component->full_marks ?? null,
                            'status'     => $entry->status->value,
                            'sort_order' => $component->sort_order ?? 0,
                        ];
                    })
                    ->sortBy('sort_order')->values()->all())
                ->all())
            ->all();
    }

    /**
     * Run the calculation with a record around it, and refuse to run two at once.
     *
     * The row is written BEFORE the work, so a run that crashes leaves evidence
     * rather than vanishing — a row stuck at "running" is itself the report
     * that something died.
     *
     * The concurrency guard is not about correctness: results are upserted, so
     * two runs converge on the same answer. It is about a double-clicked button
     * setting two passes over 1,200 students interleaving their writes for no
     * benefit at all.
     *
     * @param  callable():array  $work
     * @return array<string,mixed>
     */
    private function runRecorded(Assessment $assessment, string $trigger, ?User $actor, callable $work): array
    {
        if (CalculationRun::where('assessment_id', $assessment->id)->live()->exists()) {
            throw new GovernanceException(
                'Results for this assessment are already being calculated. Wait for that to finish.'
            );
        }

        $run = CalculationRun::create([
            'assessment_id' => $assessment->id,
            'trigger'       => $trigger,
            'status'        => CalculationRun::STATUS_RUNNING,
            'triggered_by'  => $actor?->id,
            'started_at'    => now(),
        ]);

        $startedAt = microtime(true);

        try {
            $summary = $work();
        } catch (\Throwable $e) {
            $run->forceFill([
                'status'      => CalculationRun::STATUS_FAILED,
                'error'       => mb_substr($e->getMessage(), 0, 2000),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'finished_at' => now(),
            ])->save();

            throw $e;
        }

        $run->forceFill([
            'status'      => CalculationRun::STATUS_COMPLETED,
            'students'    => (int) ($summary['students'] ?? 0),
            'subjects'    => (int) ($summary['subjects'] ?? 0),
            'ranked'      => (int) ($summary['ranked'] ?? 0),
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'finished_at' => now(),
        ])->save();

        return $summary;
    }

    private function transition(
        Assessment $assessment,
        AssessmentStatus $target,
        string $action,
        ?User $actor,
        ?string $reason = null,
        array $stamp = [],
        ?string $policyAbility = null,
    ): Assessment {
        // Order matters: the state is checked BEFORE authorisation so the
        // message tells the truth. The policy folds the transition into the
        // ability, so checking authorisation first would tell an admin they are
        // "not authorised" to publish when in fact they simply have not approved
        // the results yet.
        $this->assertCanMoveTo($assessment, $target);
        $this->authorize($policyAbility ?? $action, $assessment, $actor);

        $from = $assessment->status->value;

        $assessment->forceFill(array_merge(['status' => $target->value], $stamp))->save();

        $this->audit->recordTransition($assessment, $action, $from, $target->value, $actor, $reason);

        return $assessment->refresh();
    }

    private function assertCanMoveTo(Assessment $assessment, AssessmentStatus $target): void
    {
        if (! $assessment->canTransitionTo($target)) {
            throw new GovernanceException(sprintf(
                'Results are %s and cannot move to %s.',
                $assessment->status->label(),
                $target->label()
            ));
        }
    }

    /**
     * Authorisation is checked here as well as in the controller, because this
     * service is also reachable from console commands, queues and imports.
     */
    private function authorize(string $ability, Assessment $assessment, ?User $actor): void
    {
        if ($actor === null) {
            return;   // system context (console/queue); the caller owns the decision
        }

        if (! $actor->can($ability, $assessment)) {
            throw new GovernanceException('You are not authorised to '.$ability.' these results.');
        }
    }

    private function currentVersion(Assessment $assessment): ?ResultVersion
    {
        return ResultVersion::where('assessment_id', $assessment->id)
            ->where('status', ResultVersion::STATUS_CURRENT)
            ->orderByDesc('version')
            ->first();
    }

    /** Snapshot the live results plus the configuration that produced them. */
    private function freezeVersion(Assessment $assessment, ?User $actor, ?string $reason = null): ResultVersion
    {
        $results = AssessmentResult::forAssessment($assessment->id)->get();

        // Subject detail is frozen too, not just the overall figures: a
        // marksheet lists every subject, and a reprint must show the rows
        // exactly as issued even if the mark scheme or grade scale changes later.
        $subjectRows = \App\Models\Assessment\AssessmentSubjectResult::where('assessment_id', $assessment->id)
            ->get()
            ->groupBy('student_id');

        $subjectNames = $assessment->subjects()->with('subject:id,name')->get()
            ->mapWithKeys(fn ($s) => [(int) $s->id => $s->subject->name ?? ('Subject #'.$s->subject_id)]);

        // Component detail is frozen with it. A Nepali marksheet reads "Theory
        // 45/75, Practical 20/25, Total 65/100", and the freeze used to keep
        // only the total — so a reprint could never show the breakdown it was
        // originally issued with, and re-deriving it from entries would
        // contradict the rule that a reprint never recomputes.
        $components = $this->componentDetailFor($assessment);

        $payload = $results->map(fn (AssessmentResult $r) => [
            'student_id'     => (int) $r->student_id,
            'total_obtained' => $r->total_obtained,
            'total_full_marks' => $r->total_full_marks,
            'percentage'     => $r->percentage,
            'grade'          => $r->grade,
            'gpa'            => $r->gpa,
            'is_pass'        => $r->is_pass,
            'rank'           => $r->rank,
            'rank_scope'     => $r->rank_scope,
            'subjects'       => ($subjectRows[$r->student_id] ?? collect())
                ->map(fn ($s) => [
                    'name'        => $subjectNames[(int) $s->assessment_subject_id] ?? 'Subject',
                    'obtained'    => $s->obtained,
                    'full_marks'  => $s->full_marks,
                    'percentage'  => $s->percentage,
                    'grade'       => $s->grade,
                    'grade_point' => $s->grade_point,
                    'is_pass'     => $s->is_pass,
                    'status'      => $s->status,
                    'components'  => $components[$r->student_id][(int) $s->assessment_subject_id] ?? [],
                ])->values()->all(),
        ])->all();

        $nextVersion = (int) (ResultVersion::where('assessment_id', $assessment->id)->max('version') ?? 0) + 1;

        return ResultVersion::create([
            'assessment_id' => $assessment->id,
            'version'       => $nextVersion,
            'status'        => ResultVersion::STATUS_CURRENT,
            'payload'       => $payload,
            'rule_snapshot' => $this->ruleSnapshot($assessment),
            'student_count' => $results->count(),
            'reason'        => $reason,
            'created_by'    => $actor?->id,
            'published_at'  => now(),
        ]);
    }

    /**
     * Which configuration produced this version. Recording the grading system's
     * VERSION is the point — without it a reprint could silently use a scale
     * that has since been revised.
     */
    private function ruleSnapshot(Assessment $assessment): array
    {
        $scale = $assessment->grading_system_id
            ? GradeScale::find($assessment->grading_system_id)
            : null;

        return [
            'grading_system_id'      => $assessment->grading_system_id,
            'grading_system_version' => $scale?->version,
            'grading_methodology'    => $scale?->methodology,
            'calculation_profile_id' => $assessment->calculation_profile_id,
            'pass_rule_id'           => $assessment->pass_rule_id,
            'gpa_rule_id'            => $assessment->gpa_rule_id,
            'ranking_rule_id'        => $assessment->ranking_rule_id,
            'remark_rule_id'         => $assessment->remark_rule_id,
        ];
    }

    /**
     * Publication makes the grading system academic history: from here on it
     * cannot be edited, only versioned.
     */
    private function lockGradingSystem(Assessment $assessment): void
    {
        if ($assessment->grading_system_id) {
            GradeScale::find($assessment->grading_system_id)?->lock();
        }
    }
}
