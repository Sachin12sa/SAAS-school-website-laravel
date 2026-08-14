<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubjectResult;
use Illuminate\Support\Collection;

/**
 * The three ledgers, rebuilt on the V2 result tables (replacement map row 11).
 *
 * Same discipline as V1's ExamLedgerService, carried over: ONE computation
 * feeds Detail, Analysis and Comparative, so the three screens cannot disagree
 * with each other — and none of them ever re-grades anything. Everything here
 * reads what CalculationService/RankingService already stored.
 *
 * Metrics are conditional throughout: pass rate exists only where results carry
 * a pass judgement, GPA statistics only where GPA was produced, and averages
 * exclude null percentages instead of counting an absence as a zero.
 */
class AnalyticsService
{
    /**
     * The Detail Ledger: every student × every subject, plus overall figures.
     *
     * @return array{subjects:Collection, rows:Collection}
     */
    /**
     * @param  int|null  $classId  narrow to one class of the assessment.
     *   A ledger is read one class at a time: subjects are per class now, so a
     *   six-class exam without this produces a table of every class's papers
     *   with each row filling only its own — eighty columns, mostly blank, and
     *   students of different classes ranked against each other in one list.
     */
    public function detail(Assessment $assessment, ?int $classId = null): array
    {
        $subjects = $assessment->subjects()
            ->forClass($classId)
            ->with('subject:id,name')
            ->get();

        $results = $this->sortedResults($assessment, $classId);

        $subjectResults = AssessmentSubjectResult::where('assessment_id', $assessment->id)
            ->whereIn('student_id', $results->pluck('student_id'))
            ->get()
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->keyBy('assessment_subject_id'));

        $rows = $results->map(fn (AssessmentResult $overall) => [
            'overall'  => $overall,
            'student'  => $overall->student,
            'subjects' => $subjectResults[$overall->student_id] ?? collect(),
        ]);

        return ['subjects' => $subjects, 'rows' => $rows];
    }

    /**
     * Result Analysis: the exam summarised for a head teacher.
     *
     * @return array<string,mixed>
     */
    public function analysis(Assessment $assessment, ?int $classId = null): array
    {
        $results  = $this->sortedResults($assessment, $classId);
        $subjects = $assessment->subjects()->forClass($classId)->with('subject:id,name')->get()->keyBy('id');

        $subjectRows = AssessmentSubjectResult::where('assessment_id', $assessment->id)
            ->whereIn('student_id', $results->pluck('student_id'))
            ->get();

        // Pass rate only where results actually carry a judgement.
        $judged   = $results->whereNotNull('is_pass');
        $passRate = $judged->isNotEmpty()
            ? round($judged->where('is_pass', true)->count() / $judged->count() * 100, 1)
            : null;

        // Top 10: by rank when ranking is on; by percentage otherwise.
        $top = $results->whereNotNull('rank')->sortBy('rank')->take(10)->values();
        if ($top->isEmpty()) {
            $top = $results->whereNotNull('percentage')->sortByDesc('percentage')->take(10)->values();
        }

        // The failure list names the subject — the most actionable output in
        // the whole module, because it groups children by what they need help with.
        $failedSubjectNames = $subjectRows->where('is_pass', false)
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->map(
                fn ($r) => $subjects[$r->assessment_subject_id]->subject->name
                    ?? ('Subject #'.($subjects[$r->assessment_subject_id]->subject_id ?? '?'))
            )->values()->all());

        $failures = $results->filter(fn ($r) => $r->is_pass === false)->values()
            ->map(fn ($r) => [
                'result'   => $r,
                'student'  => $r->student,
                'subjects' => $failedSubjectNames[$r->student_id] ?? [],
            ]);

        $gradeDistribution = $results->whereNotNull('grade')
            ->groupBy('grade')->map->count()->sortDesc();

        return [
            'students'          => $results->count(),
            'pass_rate'         => $passRate,
            'average'           => $this->avg($results->pluck('percentage')),
            'gpa_average'       => $this->avg($results->pluck('gpa')),
            'top'               => $top,
            'failures'          => $failures,
            'gradeDistribution' => $gradeDistribution,
            'subjectStats'      => $this->subjectStats($subjects, $subjectRows),
            'absent'            => $results->where('subjects_absent', '>', 0)->count(),
            'incomplete'        => $results->where('subjects_incomplete', '>', 0)->count(),
        ];
    }

    /**
     * The Comparative Ledger: the same students across several assessments,
     * with the movement between the first and the last.
     *
     * @param  array<int,int>  $assessmentIds
     * @return array{assessments:Collection, rows:Collection}
     */
    public function comparative(array $assessmentIds): array
    {
        $assessments = Assessment::active()
            ->whereIn('id', $assessmentIds)
            ->orderBy('id')
            ->get();

        $resultsByAssessment = AssessmentResult::whereIn('assessment_id', $assessments->pluck('id'))
            ->with('student:id,name,last_name,roll_number')
            ->get()
            ->groupBy('assessment_id');

        // Every student who appears in any of the chosen assessments.
        $students = $resultsByAssessment->flatten()
            ->unique('student_id')
            ->mapWithKeys(fn ($r) => [$r->student_id => $r->student]);

        $rows = $students->map(function ($student, $studentId) use ($assessments, $resultsByAssessment) {
            $series = $assessments->map(function (Assessment $a) use ($resultsByAssessment, $studentId) {
                return ($resultsByAssessment[$a->id] ?? collect())
                    ->firstWhere('student_id', $studentId);
            });

            // Movement: first and last assessment where this student has a
            // percentage. A student absent from one term still gets a delta
            // from the terms they did sit.
            $present = $series->filter(fn ($r) => $r?->percentage !== null)->values();
            $delta   = $present->count() >= 2
                ? round((float) $present->last()->percentage - (float) $present->first()->percentage, 2)
                : null;

            return [
                'student' => $student,
                'series'  => $series,
                'delta'   => $delta,
            ];
        })->sortBy(fn ($row) => $row['student']->roll_number ?? PHP_INT_MAX)->values();

        return ['assessments' => $assessments, 'rows' => $rows];
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /** Rank order when ranked; percentage otherwise; unranked/absent last. */
    private function sortedResults(Assessment $assessment, ?int $classId = null): Collection
    {
        return AssessmentResult::forAssessment($assessment->id)
            // class_id is denormalised onto the result precisely so this can
            // group without joining users, and so a later transfer does not
            // re-group a historical result.
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->with('student:id,name,last_name,roll_number,admission_number')
            ->get()
            ->sort(function (AssessmentResult $a, AssessmentResult $b) {
                if (($a->rank === null) !== ($b->rank === null)) {
                    return $a->rank === null ? 1 : -1;
                }
                if ($a->rank !== null) {
                    return $a->rank <=> $b->rank;
                }

                return (float) ($b->percentage ?? -1) <=> (float) ($a->percentage ?? -1);
            })
            ->values();
    }

    /**
     * Per-subject statistics from the stored subject results.
     *
     * @return Collection<int,array<string,mixed>>
     */
    private function subjectStats(Collection $subjects, Collection $subjectRows): Collection
    {
        return $subjects->values()->map(function ($subject) use ($subjectRows) {
            $rows    = $subjectRows->where('assessment_subject_id', $subject->id);
            $entered = $rows->where('status', 'entered');
            $judged  = $rows->whereNotNull('is_pass');

            return [
                'name'      => $subject->subject->name ?? ('Subject #'.$subject->subject_id),
                'entered'   => $entered->count(),
                'absent'    => $rows->where('status', 'absent')->count(),
                'average'   => $this->avg($entered->pluck('percentage')),
                'highest'   => $entered->pluck('percentage')->filter(fn ($v) => $v !== null)->max(),
                'lowest'    => $entered->pluck('percentage')->filter(fn ($v) => $v !== null)->min(),
                // Null when no pass rule produced judgements for this subject.
                'pass_rate' => $judged->isNotEmpty()
                    ? round($judged->where('is_pass', true)->count() / $judged->count() * 100, 1)
                    : null,
            ];
        });
    }

    /** Average that excludes nulls — an absence is not a zero. */
    private function avg(Collection $values): ?float
    {
        $clean = $values->filter(fn ($v) => $v !== null);

        return $clean->isEmpty() ? null : round((float) $clean->avg(), 1);
    }
}
