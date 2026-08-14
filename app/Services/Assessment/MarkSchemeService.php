<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentSubject;
use App\Models\ExamMarkDistribution;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Apply a school's own mark scheme to an exam's papers.
 *
 * Different exams are marked differently, and a school already wrote down how:
 * `exam_mark_distributions` holds its named schemes — "Theory 75/27",
 * "Internal 25/8", "Attendance 4/0", "half subject 50/18". This school has nine.
 *
 * The routine screen could only ever offer THEORY and PRACTICAL, two fixed
 * boxes, so an exam marked out of Theory + Internal + Attendance had to be
 * squeezed into two columns and the third recorded somewhere else — or not at
 * all. Components have always been a list in the database; only the screen
 * insisted there were two of them.
 *
 * Applying a scheme creates one component per chosen part, which the marks grid
 * then renders as one column per part with no further configuration: the grid
 * has always taken its shape from the data.
 */
class MarkSchemeService
{
    /** The school's library, ready for a picker. */
    public function library(): Collection
    {
        return ExamMarkDistribution::where('status', true)
            ->orderBy('sort_order')->orderBy('id')
            ->get(['id', 'name', 'component', 'full_marks', 'pass_marks']);
    }

    /**
     * Replace a paper's components with the chosen parts of the library.
     *
     * Replace, not merge: a school choosing "Theory + Internal" means those two
     * and not those two plus whatever was there before. Merging would leave an
     * orphan practical column quietly adding 25 marks to every total.
     *
     * @param  array<int,int>  $distributionIds
     * @return array{applied:int, total:float}
     * @throws MarkSchemeException when a paper already has marks entered.
     */
    public function apply(AssessmentSubject $subject, array $distributionIds): array
    {
        $parts = ExamMarkDistribution::whereIn('id', $distributionIds)
            ->orderBy('sort_order')->orderBy('id')
            ->get();

        if ($parts->isEmpty()) {
            throw new MarkSchemeException('Choose at least one part of the mark scheme.');
        }

        // Changing the shape of a paper after marks exist would strand them
        // against components that no longer exist — a mark entered out of 25
        // sitting under a column that is now out of 4.
        $entered = \App\Models\Assessment\AssessmentEntry::where('assessment_subject_id', $subject->id)
            ->where('status', '!=', \App\Enums\EntryStatus::NotEntered->value)
            ->exists();

        if ($entered) {
            throw new MarkSchemeException(
                'Marks have already been entered for this subject, so its mark scheme cannot be changed. '
                .'Use a correction to change individual marks.'
            );
        }

        $total = 0.0;

        DB::transaction(function () use ($subject, $parts, &$total) {
            AssessmentComponent::where('assessment_subject_id', $subject->id)->delete();

            $order = 0;

            foreach ($parts as $part) {
                AssessmentComponent::create([
                    'assessment_subject_id' => $subject->id,
                    'name'                  => $part->name,
                    // theory / practical is what the ENGINE understands — a
                    // pass rule reads component_type, not the school's label —
                    // so the library's own classification carries through while
                    // the name stays the school's word.
                    'component_type'        => $part->component,
                    'full_marks'            => (float) $part->full_marks,
                    'pass_marks'            => (float) $part->pass_marks ?: null,
                    'sort_order'            => ++$order,
                ]);

                $total += (float) $part->full_marks;
            }

            // The subject's own total follows its parts, or the ledger and the
            // grid would disagree about the denominator.
            $subject->update([
                'full_marks' => $total,
                'pass_marks' => $parts->sum('pass_marks') ?: null,
            ]);
        });

        return ['applied' => $parts->count(), 'total' => $total];
    }

    /**
     * Apply one scheme to every paper of a class on this exam.
     *
     * The common case by a distance: a terminal exam is marked the same way
     * across a class's subjects, and setting it once per paper for eight
     * subjects is the work this exists to remove.
     *
     * Papers that already have marks are skipped and reported rather than
     * failing the whole operation — one started subject must not block the
     * other seven.
     *
     * @param  array<int,int>  $distributionIds
     * @return array{applied:int, skipped:array<int,string>}
     */
    public function applyToClass(Assessment $assessment, ?int $classId, ?int $levelId, array $distributionIds): array
    {
        $applied = 0;
        $skipped = [];

        $subjects = $assessment->subjects()
            ->forScope($classId, $levelId)
            ->with(['components', 'subject:id,name'])
            ->get();

        foreach ($subjects as $subject) {
            try {
                $this->apply($subject, $distributionIds);
                $applied++;
            } catch (MarkSchemeException) {
                $skipped[] = $subject->subject->name ?? ('Subject #'.$subject->subject_id);
            }
        }

        return ['applied' => $applied, 'skipped' => $skipped];
    }
}
