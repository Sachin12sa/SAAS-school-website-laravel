<?php

namespace App\Services\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\ResultCorrection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Request → review → apply, for a mark that entry has already closed over.
 *
 * The person who notices a wrong mark is almost always the subject teacher, and
 * once entry is locked they had no route at all: the mark could only be changed
 * by finding an administrator and telling them, which leaves no record of who
 * spotted it, what it was, or why anybody agreed.
 *
 * Two rules shape this class:
 *
 * 1. **Approving applies the change and re-freezes the result.** A published
 *    result whose underlying mark has quietly changed is worse than either the
 *    old figure or the new one, because the marksheet and the register now
 *    disagree and nobody can tell which is right.
 *
 * 2. **The entry guards still apply.** A correction is a normal write with an
 *    audit trail in front of it, not a way around the maximum-marks rule or the
 *    absent-is-not-zero invariant. The one guard it deliberately bypasses is
 *    the entry lock — being past the lock is the entire reason it exists.
 */
class CorrectionRequestService
{
    public function __construct(
        private EntryService $entries,
        private ResultGovernanceService $governance,
        private AuditService $audit,
    ) {}

    /**
     * Record a request. Changes no marks.
     *
     * @throws CorrectionException when the entry does not belong to the subject,
     *         or an identical request is already waiting.
     */
    public function request(
        AssessmentSubject $subject,
        int $studentId,
        ?float $marks,
        EntryStatus $status,
        string $reason,
        ?AssessmentComponent $component = null,
        ?User $actor = null,
    ): ResultCorrection {
        if (trim($reason) === '') {
            throw new CorrectionException('A correction needs a reason — it is the whole point of asking.');
        }

        if ($component && (int) $component->assessment_subject_id !== (int) $subject->id) {
            throw new CorrectionException('That component belongs to a different subject.');
        }

        if ($status->expectsValue() && $marks === null) {
            throw new CorrectionException('A mark is required when the requested status is "entered".');
        }

        // Two pending requests for the same cell means the second reviewer is
        // deciding against a value the first already changed.
        $duplicate = ResultCorrection::pending()
            ->where('assessment_subject_id', $subject->id)
            ->where('student_id', $studentId)
            ->where('assessment_component_id', $component?->id)
            ->exists();

        if ($duplicate) {
            throw new CorrectionException('A correction for this mark is already waiting for review.');
        }

        $existing = AssessmentEntry::where('assessment_subject_id', $subject->id)
            ->where('assessment_component_id', $component?->id)
            ->where('student_id', $studentId)
            ->first();

        $correction = ResultCorrection::create([
            'assessment_id'           => $subject->assessment_id,
            'assessment_subject_id'   => $subject->id,
            'assessment_component_id' => $component?->id,
            'student_id'              => $studentId,
            // Copied now, not read at review time: this is what the requester
            // was looking at, and the two differing later is itself information.
            'current_marks'           => $existing?->obtained,
            'current_status'          => $existing?->status?->value ?? EntryStatus::NotEntered->value,
            'requested_marks'         => $status->expectsValue() ? $marks : null,
            'requested_status'        => $status->value,
            'reason'                  => trim($reason),
            'requested_by'            => $actor?->id,
        ]);

        $this->audit->record(
            action: 'correction_requested',
            assessment: $subject->assessment,
            actor: $actor,
            after: ['correction' => $correction->id, 'student' => $studentId],
            reason: $correction->reason,
            entityType: 'result_correction',
            entityId: $correction->id,
        );

        return $correction;
    }

    /**
     * Approve, apply the mark, and re-freeze the result if one is already out.
     *
     * @throws CorrectionException when the request is not pending.
     */
    public function approve(ResultCorrection $correction, ?User $actor = null, ?string $note = null): ResultCorrection
    {
        if (! $correction->isPending()) {
            throw new CorrectionException('That correction has already been reviewed.');
        }

        $subject   = $correction->subject;
        $component = $correction->component;

        if (! $subject) {
            throw new CorrectionException('That subject is no longer on the assessment.');
        }

        $assessment = $subject->assessment;

        DB::transaction(function () use ($correction, $subject, $component, $actor, $note) {
            // The entry lock is bypassed deliberately — being past it is why a
            // correction exists. Every other guard (maximum marks, absent
            // carries no number) still applies, because a correction is a
            // normal write with a decision in front of it.
            $this->entries->record(
                $component ?: $subject,
                (int) $correction->student_id,
                $correction->requested_status->expectsValue() ? (float) $correction->requested_marks : null,
                $correction->requested_status,
                $actor,
                // NOT overrideReason. That parameter is an authorised licence
                // to exceed the maximum marks, and a correction's reason is an
                // explanation of why a mark is wrong — passing it here let
                // EVERY correction smuggle a mark past the maximum, since every
                // correction has a reason by construction.
                ignoreLock: true,
            );

            $correction->forceFill([
                'status'      => ResultCorrection::STATUS_APPROVED,
                'reviewed_by' => $actor?->id,
                'reviewed_at' => now(),
                'review_note' => $note,
                'applied_at'  => now(),
            ])->save();
        });

        $this->audit->record(
            action: 'correction_approved',
            assessment: $assessment,
            actor: $actor,
            before: ['marks' => $correction->current_marks, 'status' => $correction->current_status?->value],
            after: ['marks' => $correction->requested_marks, 'status' => $correction->requested_status->value],
            reason: $note ?: $correction->reason,
            entityType: 'result_correction',
            entityId: $correction->id,
        );

        // A result already out must be recomputed and re-frozen, or the
        // marksheet and the register now disagree and nobody can tell which is
        // right. Done outside the transaction above because it opens its own.
        if ($assessment && $this->needsRefreeze($assessment)) {
            $this->governance->correct(
                $assessment,
                'Approved correction #'.$correction->id.': '.$correction->reason,
                $actor,
            );
        }

        return $correction->refresh();
    }

    public function reject(ResultCorrection $correction, ?User $actor = null, ?string $note = null): ResultCorrection
    {
        if (! $correction->isPending()) {
            throw new CorrectionException('That correction has already been reviewed.');
        }

        if (trim((string) $note) === '') {
            // A refusal without a reason tells the teacher who raised it
            // nothing, and they will simply raise it again.
            throw new CorrectionException('Say why it is being rejected — the teacher who raised it needs to know.');
        }

        $correction->forceFill([
            'status'      => ResultCorrection::STATUS_REJECTED,
            'reviewed_by' => $actor?->id,
            'reviewed_at' => now(),
            'review_note' => trim($note),
        ])->save();

        $this->audit->record(
            action: 'correction_rejected',
            assessment: $correction->assessment,
            actor: $actor,
            after: ['correction' => $correction->id],
            reason: trim($note),
            entityType: 'result_correction',
            entityId: $correction->id,
        );

        return $correction;
    }

    /**
     * Whether the assessment has results that would now be stale.
     *
     * A draft assessment has nothing frozen yet, so it simply gets calculated
     * when somebody is ready; anything further along has figures out that must
     * be brought back into step.
     */
    private function needsRefreeze(\App\Models\Assessment\Assessment $assessment): bool
    {
        return ! in_array($assessment->status, [
            AssessmentStatus::Draft,
            AssessmentStatus::Cancelled,
        ], true);
    }
}
