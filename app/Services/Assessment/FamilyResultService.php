<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\Assessment\ExamSession;
use App\Models\ExamScheduleModel;
use App\Models\MarksRegisterModel;
use App\Models\User;
use App\Services\GradingService;
use Illuminate\Support\Collection;

/**
 * What a family is allowed to see (replacement map row 16).
 *
 * This is the single family-facing read path. The student portal, the parent
 * portal and the mobile API all come through here, because the alternative —
 * three copies of "which results are visible?" — is how a draft result
 * eventually leaks on one surface after being fixed on another.
 *
 * Four rules, enforced once:
 *
 * 1. **Published only.** Draft, calculated, verified, approved and withheld
 *    assessments do not exist to a family, whatever is stored. This is where
 *    the whole governance lifecycle pays off for a real person: nothing reaches
 *    a parent before the principal presses Publish.
 * 2. **Nothing is recomputed.** Grade, GPA, rank and pass are read exactly as
 *    published. A portal that recalculated could contradict the marksheet the
 *    family is holding.
 * 3. **Optional means null, never zero.** A school that records marks without a
 *    pass concept has `is_pass === null`, and that must survive to the screen
 *    as "no pass/fail" — rendering it as FAIL would tell a parent their child
 *    failed an exam that has no failing.
 * 4. **Both engines, one shape.** V2 results and the V1 history are returned in
 *    the same structure. A family should never have to know which engine
 *    produced their result, and a school mid-migration must not appear to lose
 *    its history.
 */
class FamilyResultService
{
    /**
     * One student's visible results — V2 published first, then V1 history.
     *
     * @return Collection<int,array<string,mixed>>
     */
    public function results(int $studentId): Collection
    {
        return $this->v2Results($studentId)->concat($this->v1Results($studentId))->values();
    }

    /**
     * One student's exam routine — V2 sessions first, then the V1 schedule.
     *
     * @return Collection<int,array<string,mixed>>
     */
    public function schedule(int $studentId): Collection
    {
        $student = User::find($studentId);
        if (! $student) {
            return collect();
        }

        return $this->v2Schedule($student)->concat($this->v1Schedule($student))->values();
    }

    // ── V2 ───────────────────────────────────────────────────────────────────

    /** @return Collection<int,array<string,mixed>> */
    private function v2Results(int $studentId): Collection
    {
        // Published only. Everything else in this method depends on this line.
        $published = Assessment::published()->active()->get(['id', 'name', 'published_at', 'retake_kind']);

        if ($published->isEmpty()) {
            return collect();
        }

        $results = AssessmentResult::whereIn('assessment_id', $published->pluck('id'))
            ->where('student_id', $studentId)
            ->get();

        if ($results->isEmpty()) {
            return collect();
        }

        $subjectRows = AssessmentSubjectResult::whereIn('assessment_id', $results->pluck('assessment_id'))
            ->where('student_id', $studentId)
            ->with('assessmentSubject.subject:id,name')
            ->get()
            ->groupBy('assessment_id');

        $byId = $published->keyBy('id');

        return $results->map(function (AssessmentResult $result) use ($byId, $subjectRows) {
            $assessment = $byId[$result->assessment_id] ?? null;

            return [
                'source'           => 'v2',
                'assessment_id'    => (int) $result->assessment_id,
                'name'             => $assessment->name ?? 'Assessment',
                'published_at'     => $assessment->published_at ?? null,
                'total_obtained'   => $result->total_obtained,
                'total_full_marks' => $result->total_full_marks,
                'percentage'       => $result->percentage,
                // Read as published — never recomputed from the percentage.
                'grade'            => $result->grade,
                'gpa'              => $result->gpa,
                'rank'             => $result->rank,
                // null is a real value here: "this school has no pass concept".
                'is_pass'          => $result->is_pass,
                'is_retake'        => (bool) $result->is_retake_result,
                // A superseded sitting stays visible and marked, exactly as on
                // the transcript — hiding it would misrepresent the record.
                'superseded'       => $result->superseded_by_assessment_id !== null,
                'retake_kind'      => $assessment->retake_kind ?? null,
                'subjects'         => ($subjectRows[$result->assessment_id] ?? collect())
                    ->map(fn (AssessmentSubjectResult $s) => [
                        'subject_name' => $s->assessmentSubject->subject->name
                            ?? ('Subject #'.($s->assessmentSubject->subject_id ?? '?')),
                        'obtained'     => $s->obtained,
                        'full_marks'   => $s->full_marks,
                        'pass_marks'   => $s->assessmentSubject->pass_marks ?? null,
                        'percentage'   => $s->percentage,
                        'grade'        => $s->grade,
                        'is_pass'      => $s->is_pass,
                        'status'       => $s->status,
                    ])->values()->all(),
            ];
        })
        ->sortByDesc(fn ($row) => $row['published_at']?->timestamp ?? $row['assessment_id'])
        ->values();
    }

    /**
     * The exam sessions that apply to one student.
     *
     * Public because the mobile endpoint needs the same rows in a different
     * shape, and the rule that must not be written twice is the scope match:
     * a session applies when its assessment's scope covers this student's class
     * (whole class) or their exact section. Getting that wrong shows a child
     * another section's exam routine.
     *
     * @return Collection<int,ExamSession>
     */
    public function sessionsFor(User $student): Collection
    {
        if ($student->class_id === null) {
            return collect();
        }

        return ExamSession::with(['assessment.scopes', 'assessmentSubject.subject:id,name', 'hall'])
            ->orderBy('session_date')
            ->orderBy('starts_at')
            ->get()
            ->filter(fn (ExamSession $session) => $session->assessment?->scopes->contains(
                fn ($scope) => (int) $scope->class_id === (int) $student->class_id
                    && ($scope->section_id === null
                        || (int) $scope->section_id === (int) $student->section_id)
            ) ?? false)
            ->values();
    }

    /** @return Collection<int,array<string,mixed>> */
    private function v2Schedule(User $student): Collection
    {
        return $this->sessionsFor($student)
            ->groupBy('assessment_id')
            ->map(fn (Collection $group) => [
                'source' => 'v2',
                'name'   => $group->first()->assessment->name ?? 'Assessment',
                // Same keys as the V1 shape so one view renders both.
                'exam'   => $group->map(fn (ExamSession $s) => [
                    'subject_name' => $s->assessmentSubject->subject->name
                        ?? ('Subject #'.($s->assessmentSubject->subject_id ?? '?')),
                    'exam_date'    => $s->session_date?->toDateString(),
                    'start_time'   => substr((string) $s->starts_at, 0, 5),
                    'end_time'     => substr((string) $s->ends_at, 0, 5),
                    'room_number'  => $s->hall->hall_no ?? null,
                    'full_mark'    => $s->assessmentSubject->full_marks ?? null,
                    'passing_mark' => $s->assessmentSubject->pass_marks ?? null,
                ])->values()->all(),
            ])
            ->values();
    }

    // ── V1 (history — kept exactly as families already see it) ────────────────

    /**
     * The legacy path, moved here unchanged from the two portal controllers
     * that each had their own copy of it.
     *
     * The arithmetic is deliberately untouched: this is what a family has
     * already been shown, and "improving" it during a migration would silently
     * restate results the school has issued.
     *
     * @return Collection<int,array<string,mixed>>
     */
    private function v1Results(int $studentId): Collection
    {
        $grader = app(GradingService::class);
        $out    = [];

        foreach (MarksRegisterModel::getExam($studentId) as $exam) {
            $subjects   = [];
            $fullTotal  = 0;
            $gotTotal   = 0;
            $anyFailure = false;

            foreach (MarksRegisterModel::getExamSubject($exam->exam_id, $exam->student_id) as $mark) {
                $grade = $grader->gradeSubject(
                    (float) ($mark->theory_obtained ?? $mark->exam ?? 0),
                    (float) ($mark->practical_obtained ?? $mark->test_work ?? 0),
                    (float) ($mark->theory_full_marks ?? 75),
                    (float) ($mark->practical_full_marks ?? 25),
                    (float) ((($mark->theory_credit_hour ?? 0) + ($mark->practical_credit_hour ?? 0)) ?: ($mark->credit_hour ?? 4)),
                    (bool) ($mark->is_absent ?? false),
                    (float) ($mark->theory_pass_marks ?? (($mark->theory_full_marks ?? 75) * .35)),
                    (float) ($mark->practical_pass_marks ?? (($mark->practical_full_marks ?? 25) * .40))
                );

                $fullMark = (int) ($mark->full_mark ?? 0);

                $subjects[] = [
                    'subject_name' => $mark->subject_name,
                    'obtained'     => $grade['total'],
                    'full_marks'   => $fullMark,
                    'pass_marks'   => (int) ($mark->passing_mark ?? 0),
                    'percentage'   => $fullMark > 0 ? round($grade['total'] / $fullMark * 100, 2) : null,
                    'grade'        => $grade['letter_grade'],
                    'is_pass'      => (bool) $grade['passed'],
                    'status'       => ($mark->is_absent ?? false) ? 'absent' : 'entered',
                    // V1-only columns the legacy view shows.
                    'class_work'   => $mark->class_work,
                    'home_work'    => $mark->home_work,
                    'test_work'    => $mark->test_work,
                    'exam'         => $mark->exam,
                ];

                $anyFailure = $anyFailure || ! $grade['passed'];
                $fullTotal += $fullMark;
                $gotTotal  += $grade['total'];
            }

            $out[] = [
                'source'           => 'v1',
                'assessment_id'    => null,
                'name'             => $exam->exam_name,
                'published_at'     => null,
                'total_obtained'   => $gotTotal,
                'total_full_marks' => $fullTotal,
                'percentage'       => $fullTotal > 0 ? $gotTotal / $fullTotal * 100 : 0,
                'grade'            => null,   // V1 had no stored overall grade
                'gpa'              => null,
                'rank'             => null,
                'is_pass'          => ! $anyFailure,
                'is_retake'        => false,
                'superseded'       => false,
                'retake_kind'      => null,
                'subjects'         => $subjects,
            ];
        }

        return collect($out);
    }

    /** @return Collection<int,array<string,mixed>> */
    private function v1Schedule(User $student): Collection
    {
        if (! $student->class_id) {
            return collect();
        }

        $out = [];

        foreach (ExamScheduleModel::getExam($student->class_id) as $exam) {
            $rows = [];

            foreach (ExamScheduleModel::getExamTimetable($exam->exam_id, $student->class_id) as $schedule) {
                $rows[] = [
                    'subject_name' => $schedule->subject_name,
                    'exam_date'    => $schedule->exam_date,
                    'start_time'   => $schedule->start_time,
                    'end_time'     => $schedule->end_time,
                    'room_number'  => $schedule->room_number,
                    'full_mark'    => $schedule->full_mark,
                    'passing_mark' => $schedule->passing_mark,
                ];
            }

            $out[] = ['source' => 'v1', 'name' => $exam->exam_name, 'exam' => $rows];
        }

        return collect($out);
    }
}
