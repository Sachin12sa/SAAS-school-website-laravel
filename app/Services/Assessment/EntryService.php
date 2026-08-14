<?php

namespace App\Services\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentSubject;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The single write path for marks.
 *
 * Everything that could corrupt academic data is enforced here rather than in a
 * controller or a form request, so an importer, an API call and the entry grid
 * all obey the same rules:
 *
 *   - entry is refused once the assessment is locked (verified onwards)
 *   - a locked row is refused individually
 *   - a value may not exceed the maximum without an authorised override, and an
 *     override is recorded with its reason rather than applied silently
 *   - negative marks are rejected
 *   - absent/exempt rows never carry a value (0 is a real score, absent is not)
 *
 * Reads (progress, completeness) live here too so the entry screen and any
 * future API report the same numbers.
 */
class EntryService
{
    /**
     * Record one value.
     *
     * @param  AssessmentSubject|AssessmentComponent  $target  what is being scored
     * @param  float|null  $obtained  null unless $status is Entered
     */
    public function record(
        AssessmentSubject|AssessmentComponent $target,
        int $studentId,
        ?float $obtained,
        EntryStatus $status = EntryStatus::Entered,
        ?User $actor = null,
        ?string $overrideReason = null,
        bool $ignoreLock = false,
    ): AssessmentEntry {
        [$subject, $component] = $this->resolveTarget($target);
        $assessment = $subject->assessment;

        // $ignoreLock exists for exactly one caller: an APPROVED correction.
        // Being past the lock is the entire reason a correction exists, so
        // refusing there would make the feature unable to do its job. Every
        // other guard below still runs — a correction is a normal write with a
        // recorded decision in front of it, not a way around the maximum-marks
        // rule or the absent-is-not-zero invariant.
        if (! $ignoreLock) {
            $this->guardAssessmentOpen($assessment);
        } elseif (! $assessment) {
            throw new EntryException('This subject is not attached to an assessment.');
        }

        $entry = $this->existing($subject, $component, $studentId);
        if ($entry && $entry->is_locked && ! $ignoreLock) {
            throw new EntryException('This entry is locked and cannot be changed.');
        }

        if ($status->expectsValue()) {
            if ($obtained === null) {
                throw new EntryException('A mark is required when the status is "entered".');
            }
            $this->guardValue($obtained, $target, $overrideReason);
        } else {
            // Absent / exempt / N/A never carry a number.
            $obtained = null;
        }

        $overridden = $status->expectsValue()
            && $obtained > $this->maximumFor($target)
            && $overrideReason !== null;

        return DB::transaction(function () use (
            $subject, $component, $studentId, $obtained, $status,
            $actor, $overrideReason, $overridden, $assessment
        ) {
            return AssessmentEntry::updateOrCreate(
                [
                    'assessment_subject_id'   => $subject->id,
                    'assessment_component_id' => $component?->id,
                    'student_id'              => $studentId,
                ],
                [
                    'assessment_id'   => $assessment->id,
                    'obtained'        => $obtained,
                    'status'          => $status->value,
                    'entered_by'      => $actor?->id,
                    'entered_at'      => now(),
                    'override_by'     => $overridden ? $actor?->id : null,
                    'override_reason' => $overridden ? $overrideReason : null,
                ]
            );
        });
    }

    /** Mark a student absent — never by writing a zero. */
    public function markAbsent(
        AssessmentSubject|AssessmentComponent $target,
        int $studentId,
        ?User $actor = null,
    ): AssessmentEntry {
        return $this->record($target, $studentId, null, EntryStatus::Absent, $actor);
    }

    /**
     * Save a grid in one call. Rows are
     *   ['student_id' => int, 'obtained' => ?float, 'status' => ?string,
     *    'override_reason' => ?string]
     *
     * @param  array<int,array<string,mixed>>  $rows
     * @return array{saved:int, errors:array<int,string>}
     */
    public function saveMany(
        AssessmentSubject|AssessmentComponent $target,
        array $rows,
        ?User $actor = null,
    ): array {
        $saved = 0;
        $errors = [];

        foreach ($rows as $row) {
            $studentId = (int) ($row['student_id'] ?? 0);
            if ($studentId <= 0) {
                continue;
            }

            try {
                $status = isset($row['status']) && $row['status'] !== null && $row['status'] !== ''
                    ? EntryStatus::from((string) $row['status'])
                    : $this->inferStatus($row['obtained'] ?? null);

                $this->record(
                    $target,
                    $studentId,
                    $status->expectsValue() ? (float) $row['obtained'] : null,
                    $status,
                    $actor,
                    $row['override_reason'] ?? null,
                );
                $saved++;
            } catch (EntryException $e) {
                $errors[$studentId] = $e->getMessage();
            }
        }

        return ['saved' => $saved, 'errors' => $errors];
    }

    /**
     * Entry progress for the whole assessment, or one subject.
     *
     * @return array{expected:int, complete:int, pending:int, percent:float}
     */
    public function progress(Assessment $assessment, ?int $assessmentSubjectId = null): array
    {
        $query = AssessmentEntry::where('assessment_id', $assessment->id);
        if ($assessmentSubjectId) {
            $query->where('assessment_subject_id', $assessmentSubjectId);
        }

        $expected = (clone $query)->count();
        $pending  = (clone $query)->pending()->count();
        $complete = $expected - $pending;

        return [
            'expected' => $expected,
            'complete' => $complete,
            'pending'  => $pending,
            'percent'  => $expected > 0 ? round($complete / $expected * 100, 1) : 0.0,
        ];
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /** A blank cell means "not entered yet"; an explicit 0 is a real score. */
    private function inferStatus(mixed $obtained): EntryStatus
    {
        return ($obtained === null || $obtained === '')
            ? EntryStatus::NotEntered
            : EntryStatus::Entered;
    }

    /** @return array{0: AssessmentSubject, 1: ?AssessmentComponent} */
    private function resolveTarget(AssessmentSubject|AssessmentComponent $target): array
    {
        return $target instanceof AssessmentComponent
            ? [$target->assessmentSubject, $target]
            : [$target, null];
    }

    private function existing(
        AssessmentSubject $subject,
        ?AssessmentComponent $component,
        int $studentId,
    ): ?AssessmentEntry {
        return AssessmentEntry::where('assessment_subject_id', $subject->id)
            ->where('assessment_component_id', $component?->id)
            ->where('student_id', $studentId)
            ->first();
    }

    private function maximumFor(AssessmentSubject|AssessmentComponent $target): float
    {
        return $target instanceof AssessmentComponent
            ? (float) $target->full_marks
            : $target->effectiveFullMarks();
    }

    /**
     * Entry stops the moment a reviewer has signed off. Checked here as well as
     * in the policy: the policy guards the request, this guards the data.
     */
    private function guardAssessmentOpen(?Assessment $assessment): void
    {
        if (! $assessment) {
            throw new EntryException('This subject is not attached to an assessment.');
        }

        if ($assessment->isLockedForEntry()) {
            throw new EntryException(
                'Results are '.$assessment->status->label().'; marks can no longer be entered. '
                .'Use a correction instead.'
            );
        }
    }

    private function guardValue(
        float $obtained,
        AssessmentSubject|AssessmentComponent $target,
        ?string $overrideReason,
    ): void {
        if ($obtained < 0) {
            throw new EntryException('A mark cannot be negative.');
        }

        $max = $this->maximumFor($target);

        if ($obtained > $max && ($overrideReason === null || trim($overrideReason) === '')) {
            throw new EntryException(sprintf(
                'A mark of %s exceeds the maximum of %s. An authorised override with a reason is required.',
                rtrim(rtrim(number_format($obtained, 2, '.', ''), '0'), '.'),
                rtrim(rtrim(number_format($max, 2, '.', ''), '0'), '.'),
            ));
        }
    }
}
