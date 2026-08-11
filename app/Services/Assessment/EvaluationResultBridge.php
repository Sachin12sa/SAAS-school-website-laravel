<?php

namespace App\Services\Assessment;

use App\Enums\AssessmentType;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Services\Cas\CasResultService;
use App\Services\Cas\CasSettings;
use Illuminate\Support\Facades\DB;

/**
 * CAS/Evaluation results into the V2 result tables (replacement map row 14).
 *
 * This is the first half of absorbing CAS: an assessment of type CAS or
 * Evaluation gets its results from indicator ratings instead of marks entries,
 * then flows through the SAME downstream pipeline — ranking, governance,
 * versioning, marksheets, ledgers, the published-only API.
 *
 * Deliberately a bridge, not a rewrite:
 *
 *   - CasResultService remains the ONLY implementation of the CDC arithmetic.
 *     Nothing here recomputes a percentage; it asks and stores. The
 *     characterization suite pins that arithmetic, and this class must never
 *     make it drift.
 *   - The CAS tables, screens and reports keep working untouched. A school can
 *     use CAS exactly as before and never create a V2 assessment.
 *
 * What CAS results mean in V2 terms:
 *   percentage  the guideline percentage
 *   grade       via the CAS grade scale (CasSettings::gradeScaleId())
 *   obtained    sum of effective ratings   } so a marksheet has something
 *   full_marks  maxLevel x indicators assessed } honest to print
 *   is_pass     null unless the assessment carries a pass rule — an evaluation
 *               is an achievement statement, not a pass/fail judgement
 */
class EvaluationResultBridge
{
    public function __construct(private CasResultService $cas) {}

    /** Only these types read indicator ratings rather than marks entries. */
    public function handles(Assessment $assessment): bool
    {
        return $assessment->type->usesIndicatorEntry();
    }

    /**
     * Compute and store results for every student in the assessment's scope,
     * for every subject allocated to it.
     *
     * @return array{students:int, subjects:int, skipped:int}
     */
    public function calculate(Assessment $assessment): array
    {
        $subjects = $assessment->subjects()->get();
        $students = $assessment->enrolledStudents();

        if ($subjects->isEmpty() || $students->isEmpty()) {
            return ['students' => 0, 'subjects' => $subjects->count(), 'skipped' => 0];
        }

        $sessionId = (int) ($assessment->academic_session_id ?? 0);
        $maxLevel  = CasSettings::maxLevel();
        $skipped   = 0;

        DB::transaction(function () use ($assessment, $subjects, $students, $sessionId, $maxLevel, &$skipped) {
            foreach ($students as $student) {
                $classId = (int) $student->class_id;
                $rows    = [];

                foreach ($subjects as $subject) {
                    $result = $this->cas->subjectResult(
                        (int) $student->id, $classId, (int) $subject->subject_id, $sessionId
                    );

                    $rows[] = $this->storeSubjectResult($assessment, $subject, (int) $student->id, $result, $maxLevel);
                }

                // A student with no ratings at all in any subject has nothing
                // to report — skip rather than writing a row of zeros.
                if (collect($rows)->every(fn ($r) => $r['percentage'] === null)) {
                    $skipped++;
                    continue;
                }

                $this->storeOverall($assessment, $student, $rows);
            }
        });

        return [
            'students' => $students->count() - $skipped,
            'subjects' => $subjects->count(),
            'skipped'  => $skipped,
        ];
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /** @return array<string,mixed> */
    private function storeSubjectResult(
        Assessment $assessment,
        AssessmentSubject $subject,
        int $studentId,
        array $result,
        int $maxLevel,
    ): array {
        $percent  = $result['percent'];
        $assessed = (int) ($result['assessed'] ?? 0);

        $row = [
            'assessment_id'         => $assessment->id,
            'assessment_subject_id' => $subject->id,
            'student_id'            => $studentId,
            // The rating sum and its ceiling — so a marksheet can print
            // "12 / 16" rather than a bare percentage.
            'obtained'              => $percent !== null ? (int) $result['sum'] : null,
            'full_marks'            => $assessed > 0 ? $maxLevel * $assessed : 0,
            'percentage'            => $percent,
            'grade'                 => $result['grade']['letter'] ?? null,
            'grade_point'           => $result['grade']['gpa'] ?? null,
            'credit_hours'          => $subject->credit_hours,
            // An evaluation states achievement; pass/fail only exists if the
            // school attached a pass rule to this assessment.
            'is_pass'               => $assessment->pass_rule_id ? ($percent !== null) : null,
            'status'                => $percent !== null ? 'entered' : 'incomplete',
        ];

        AssessmentSubjectResult::updateOrCreate(
            ['assessment_subject_id' => $subject->id, 'student_id' => $studentId],
            $row
        );

        return $row;
    }

    /** @param array<int,array<string,mixed>> $rows */
    private function storeOverall(Assessment $assessment, $student, array $rows): void
    {
        $scored = collect($rows)->filter(fn ($r) => $r['percentage'] !== null);

        // The overall percentage is the mean of the subject percentages — the
        // guideline reports achievement per subject, so subjects weigh equally
        // regardless of how many indicators each happens to carry.
        $percentage = $scored->isEmpty() ? null : round((float) $scored->avg('percentage'), 2);
        $grade      = $percentage !== null ? ($this->cas->gradeFor($percentage)['letter'] ?? null) : null;

        AssessmentResult::updateOrCreate(
            ['assessment_id' => $assessment->id, 'student_id' => (int) $student->id],
            [
                'class_id'            => $student->class_id,
                'section_id'          => $student->section_id,
                'total_obtained'      => (float) $scored->sum('obtained'),
                'total_full_marks'    => (float) $scored->sum('full_marks'),
                'percentage'          => $percentage,
                'grade'               => $grade,
                // GPA and pass stay null unless the school configured them —
                // the same optionality rule as every other assessment type.
                'gpa'                 => null,
                'is_pass'             => $assessment->pass_rule_id ? ($percentage !== null) : null,
                'subjects_counted'    => count($rows),
                'subjects_incomplete' => count($rows) - $scored->count(),
                'calculated_at'       => now(),
            ]
        );
    }
}
