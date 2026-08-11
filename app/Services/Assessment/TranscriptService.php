<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The transcript (map row 18): one student's whole published record.
 *
 * Three rules make it a transcript rather than a list of results:
 *
 * 1. **Published only.** A transcript is issued to a family or an institution;
 *    it must never leak a draft or withheld result.
 * 2. **Supersession is honoured.** Where a supplementary or improvement
 *    replaced an earlier sitting, the retake carries the official figure — but
 *    the original stays visible and marked, because hiding a resit would make
 *    the document a misrepresentation.
 * 3. **Nothing is recomputed.** Percentages, grades and GPAs are read as
 *    stored. A transcript that recalculated could disagree with the marksheet
 *    the family already holds.
 */
class TranscriptService
{
    /**
     * @return array{
     *   student: ?User,
     *   rows: Collection,
     *   summary: array{assessments:int, average:?float, best:?float, gpa:?float}
     * }
     */
    public function forStudent(int $studentId): array
    {
        $student = User::find($studentId);

        $results = AssessmentResult::where('student_id', $studentId)
            ->whereIn(
                'assessment_id',
                Assessment::published()->active()->pluck('id')
            )
            ->get();

        if ($results->isEmpty()) {
            return [
                'student' => $student,
                'rows'    => collect(),
                'summary' => ['assessments' => 0, 'average' => null, 'best' => null, 'gpa' => null],
            ];
        }

        $assessments = Assessment::whereIn('id', $results->pluck('assessment_id'))
            ->with('term')
            ->get()
            ->keyBy('id');

        $subjectRows = AssessmentSubjectResult::whereIn('assessment_id', $results->pluck('assessment_id'))
            ->where('student_id', $studentId)
            ->with('assessmentSubject.subject:id,name')
            ->get()
            ->groupBy('assessment_id');

        $rows = $results->map(function (AssessmentResult $result) use ($assessments, $subjectRows) {
            $assessment = $assessments[$result->assessment_id] ?? null;

            return [
                'assessment'   => $assessment,
                'result'       => $result,
                // A superseded sitting is still shown — marked, not hidden.
                'superseded'   => $result->superseded_by_assessment_id !== null,
                'is_retake'    => (bool) $result->is_retake_result,
                'retake_kind'  => $assessment?->retake_kind,
                'subjects'     => ($subjectRows[$result->assessment_id] ?? collect())->map(fn ($s) => [
                    'name'       => $s->assessmentSubject->subject->name
                        ?? ('Subject #'.($s->assessmentSubject->subject_id ?? '?')),
                    'obtained'   => $s->obtained,
                    'full_marks' => $s->full_marks,
                    'percentage' => $s->percentage,
                    'grade'      => $s->grade,
                    'is_pass'    => $s->is_pass,
                ])->values(),
            ];
        })
        // Oldest first — a transcript reads as a history.
        ->sortBy(fn ($row) => [$row['assessment']?->academic_session_id ?? 0, $row['assessment']?->id ?? 0])
        ->values();

        return [
            'student' => $student,
            'rows'    => $rows,
            'summary' => $this->summarise($rows),
        ];
    }

    /**
     * Headline figures across the record.
     *
     * Superseded sittings are excluded from the averages — counting both a
     * failed original and its supplementary would drag a student's history
     * down twice for one paper. They remain visible in the rows.
     *
     * @return array{assessments:int, average:?float, best:?float, gpa:?float}
     */
    private function summarise(Collection $rows): array
    {
        $official = $rows->reject(fn ($row) => $row['superseded']);

        $percentages = $official->pluck('result.percentage')->filter(fn ($v) => $v !== null);
        $gpas        = $official->pluck('result.gpa')->filter(fn ($v) => $v !== null);

        return [
            'assessments' => $official->count(),
            'average'     => $percentages->isEmpty() ? null : round((float) $percentages->avg(), 2),
            'best'        => $percentages->isEmpty() ? null : round((float) $percentages->max(), 2),
            // Null unless the school actually produced GPAs — same rule as
            // everywhere else in the engine.
            'gpa'         => $gpas->isEmpty() ? null : round((float) $gpas->avg(), 2),
        ];
    }
}
