<?php

namespace App\Services\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\Assessment\GpaRule;
use App\Models\Assessment\PassRule;
use App\Services\GradingService;
use Illuminate\Support\Facades\DB;

/**
 * Turns entries into results (V2 spec §7).
 *
 *   entries → component → subject → overall → percentage → grade
 *           → pass (if configured) → GPA (if configured) → remarks
 *
 * Two rules govern this class:
 *
 * 1. **It never decides how a percentage becomes a grade.** That is
 *    GradingService's job, and this service asks it via bandFor(). Duplicating
 *    band logic here is exactly how a ledger starts disagreeing with a marksheet.
 *
 * 2. **Optional means absent, not zero.** If a school has no pass rule, is_pass
 *    is null rather than true. If GPA is off, gpa is null rather than 0.00. The
 *    reports then have something honest to render.
 */
class CalculationService
{
    public function __construct(
        private GradingService $grader,
        private EvaluationResultBridge $evaluation,
        private CombinedAssessmentService $combined,
    ) {}

    /**
     * Recalculate an assessment. Safe to re-run: results are upserted, so a
     * correction followed by a recalculation converges rather than duplicating.
     *
     * @param  array<int,int>  $studentIds  limit to these students; empty = all with entries
     * @return array{students:int, subjects:int}
     */
    public function calculate(Assessment $assessment, array $studentIds = []): array
    {
        // CAS/Evaluation types read indicator ratings instead of marks entries.
        // Everything downstream — ranking, governance, versioning, marksheets,
        // ledgers, the published-only API — is identical, which is the whole
        // point of one pipeline.
        if ($this->evaluation->handles($assessment)) {
            $out = $this->evaluation->calculate($assessment);

            return ['students' => $out['students'], 'subjects' => $out['subjects']];
        }

        // A combined assessment has no entries of its own — it folds other
        // assessments' results. Downstream is identical again.
        if ($this->combined->handles($assessment)) {
            $out = $this->combined->calculate($assessment);

            return ['students' => $out['students'], 'subjects' => $out['sources']];
        }

        $subjects = $assessment->subjects()->with('components')->get();
        if ($subjects->isEmpty()) {
            return ['students' => 0, 'subjects' => 0];
        }

        $grader   = $this->grader->forScale($assessment->grading_system_id);
        $passRule = $this->passRule($assessment);
        $gpaRule  = $this->gpaRule($assessment);

        $students = $this->studentsWithEntries($assessment, $studentIds);
        // Class/section are denormalised onto the result so ranking can group
        // without joining users, and so a later transfer does not silently
        // re-group a historical result.
        $placement = $this->studentPlacement($students);

        // Every entry for the exam, read ONCE and indexed [student][subject].
        //
        // This used to be a query inside the per-subject loop, plus a lazy
        // ->component on each entry, plus a SELECT-then-write per result row:
        // 300 students × 12 subjects came to 15,008 queries, and a real school
        // is four times that. Nothing below touches the database per student.
        $entriesByStudent = $this->entriesFor($assessment, $students);

        $subjectRowsToWrite = [];
        $overallRowsToWrite = [];

        foreach ($students as $studentId) {
            $subjectRows = [];

            foreach ($subjects as $subject) {
                [$row, $persisted] = $this->calculateSubject(
                    $assessment, $subject, $studentId, $grader, $passRule,
                    $entriesByStudent[$studentId][$subject->id] ?? collect(),
                );

                $subjectRows[]        = $row;
                $subjectRowsToWrite[] = $persisted;
            }

            $overallRowsToWrite[] = $this->calculateOverall(
                $assessment, $studentId, $subjectRows, $grader, $passRule, $gpaRule,
                $placement[$studentId] ?? ['class_id' => null, 'section_id' => null]
            );
        }

        DB::transaction(function () use ($subjectRowsToWrite, $overallRowsToWrite) {
            $this->writeResults($subjectRowsToWrite, $overallRowsToWrite);
        });

        // V2 section 15: a corrected source must not leave a combined result
        // disagreeing with the exam it was built from.
        $this->combined->recalculateDependents($assessment);

        return ['students' => count($students), 'subjects' => $subjects->count()];
    }

    // ── Subject level ────────────────────────────────────────────────────────

    /**
     * @param  \Illuminate\Support\Collection<int,AssessmentEntry>  $entries
     *         this student's entries for this subject, already in memory
     * @return array{0:array<string,mixed>,1:array<string,mixed>}
     *         [the row carried into the overall pass, the row to persist]
     */
    private function calculateSubject(
        Assessment $assessment,
        AssessmentSubject $subject,
        int $studentId,
        GradingService $grader,
        ?PassRule $passRule,
        $entries,
    ): array {
        $status     = $this->deriveSubjectStatus($entries);
        $fullMarks  = $subject->effectiveFullMarks();

        // Absent / exempt / incomplete subjects have no marks and no percentage —
        // deliberately null so averages can exclude them instead of counting a 0.
        $scored     = $status === 'entered';
        $obtained   = $scored
            ? (float) $entries->sum(fn (AssessmentEntry $e) => $e->contributedValue() ?? 0)
            : null;
        $percentage = ($scored && $fullMarks > 0)
            ? round($obtained / $fullMarks * 100, 2)
            : null;

        $band = $percentage !== null ? $grader->bandFor($percentage) : null;

        $isPass = null;
        if ($passRule) {
            $isPass = $scored
                ? $passRule->passes($this->passContext($entries, $obtained, $percentage, $fullMarks))
                : false;   // a pass rule exists and the subject was not sat/completed
        }

        $row = [
            'assessment_id'         => $assessment->id,
            'assessment_subject_id' => $subject->id,
            'student_id'            => $studentId,
            'obtained'              => $obtained,
            'full_marks'            => $fullMarks,
            'percentage'            => $percentage,
            'grade'                 => $band['name'] ?? null,
            'grade_point'           => $band['gp'] ?? null,
            'credit_hours'          => $subject->credit_hours,
            'is_pass'               => $isPass,
            'status'                => $status,
        ];

        // The row to persist, written in bulk by the caller. tenant_id is set
        // explicitly because an upsert bypasses model events, so HasTenantScope
        // never gets the chance to stamp it — and an unstamped result row would
        // be invisible to the school that owns it.
        $persisted = $row + [
            'tenant_id'  => $assessment->tenant_id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Carried in memory for the overall pass so we do not re-query.
        $row['counts_toward_total'] = (bool) $subject->counts_toward_total;
        $row['counts_toward_gpa']   = (bool) $subject->counts_toward_gpa;
        $row['is_optional']         = (bool) $subject->is_optional;

        return [$row, $persisted];
    }

    /**
     * A subject is absent only when everything in it is absent-like; it is
     * incomplete while anything is still unentered. Order matters: an untouched
     * subject must not be reported as absent.
     */
    private function deriveSubjectStatus($entries): string
    {
        if ($entries->isEmpty()) {
            return 'incomplete';
        }

        $statuses = $entries->map(fn (AssessmentEntry $e) => $e->status);

        if ($statuses->contains(fn (EntryStatus $s) => $s === EntryStatus::NotEntered)) {
            return 'incomplete';
        }
        if ($statuses->every(fn (EntryStatus $s) => $s === EntryStatus::Absent)) {
            return 'absent';
        }
        if ($statuses->every(fn (EntryStatus $s) => $s->isAbsentLike())) {
            return 'exempt';
        }

        return 'entered';
    }

    /**
     * Flatten a subject's entries into the context a pass rule reads:
     * component-type keys plus their percentages, and the subject total.
     *
     * @return array<string,float|null>
     */
    private function passContext($entries, ?float $obtained, ?float $percentage, float $fullMarks): array
    {
        $context = [
            'total'         => $obtained,
            'total_percent' => $percentage,
            'subject'         => $obtained,
            'subject_percent' => $percentage,
        ];

        foreach ($entries as $entry) {
            $component = $entry->component;
            if (! $component) {
                continue;
            }

            $key   = $component->component_type;
            $value = $entry->contributedValue();
            $max   = (float) $component->full_marks;

            $context[$key]           = $value;
            $context[$key.'_percent'] = ($value !== null && $max > 0)
                ? round($value / $max * 100, 2)
                : null;
        }

        return $context;
    }

    // ── Overall level ────────────────────────────────────────────────────────

    /**
     * @param  array<int,array<string,mixed>>  $subjectRows
     * @return array<string,mixed> the row to persist — written in bulk by the
     *         caller rather than one round trip per student
     */
    private function calculateOverall(
        Assessment $assessment,
        int $studentId,
        array $subjectRows,
        GradingService $grader,
        ?PassRule $passRule,
        ?GpaRule $gpaRule,
        array $placement = ['class_id' => null, 'section_id' => null],
    ): array {
        $counted = array_filter($subjectRows, fn ($r) => $r['counts_toward_total']);

        $totalObtained = 0.0;
        $totalFull     = 0.0;
        $failed = $absent = $incomplete = 0;

        foreach ($counted as $row) {
            if ($row['status'] === 'absent')     { $absent++; }
            if ($row['status'] === 'incomplete') { $incomplete++; }
            if ($row['is_pass'] === false)       { $failed++; }

            if ($row['status'] === 'entered') {
                $totalObtained += (float) $row['obtained'];
                $totalFull     += (float) $row['full_marks'];
            }
        }

        $percentage = $totalFull > 0 ? round($totalObtained / $totalFull * 100, 2) : null;
        $grade      = $percentage !== null ? ($grader->bandFor($percentage)['name'] ?? null) : null;

        // Pass: null when the school has no pass concept; otherwise every
        // counted subject must pass. A single failed practical therefore fails
        // the student even on a high total — which is the real-world rule.
        $isPass = $passRule ? ($failed === 0 && $incomplete === 0) : null;

        // GPA only when switched on, and only from subjects that count toward it.
        $gpa = null;
        if ($gpaRule && $gpaRule->is_enabled) {
            $gpaRows = array_values(array_filter(
                $subjectRows,
                fn ($r) => $r['counts_toward_gpa']
                    && ($gpaRule->include_optional_subjects || ! $r['is_optional'])
            ));

            $gpa = $this->computeGpa($gpaRows, $grader, $gpaRule);
        }

        // tenant_id explicitly: an upsert bypasses model events, so
        // HasTenantScope cannot stamp it and the row would belong to nobody.
        return [
            'tenant_id'           => $assessment->tenant_id,
            'assessment_id'       => $assessment->id,
            'student_id'          => $studentId,
            'class_id'            => $placement['class_id'] ?? null,
            'section_id'          => $placement['section_id'] ?? null,
            'total_obtained'      => $totalObtained,
            'total_full_marks'    => $totalFull,
            'percentage'          => $percentage,
            'grade'               => $grade,
            'gpa'                 => $gpa,
            'is_pass'             => $isPass,
            'subjects_counted'    => count($counted),
            'subjects_failed'     => $failed,
            'subjects_absent'     => $absent,
            'subjects_incomplete' => $incomplete,
            'calculated_at'       => now(),
            'created_at'          => now(),
            'updated_at'          => now(),
        ];
    }

    /**
     * GPA via GradingService so the methodology (simple / credit-weighted /
     * CGPA) stays defined in exactly one place.
     *
     * @param  array<int,array<string,mixed>>  $rows
     */
    private function computeGpa(array $rows, GradingService $grader, GpaRule $gpaRule): ?float
    {
        if ($rows === []) {
            return null;
        }

        $payload = array_map(fn ($r) => [
            'letter_grade' => $r['grade'] ?? 'NG',
            'grade_point'  => (float) ($r['grade_point'] ?? 0),
            'credit_hour'  => (float) ($r['credit_hours'] ?? 0),
        ], $rows);

        $result = $grader->calculateGpa($payload);

        return round((float) ($result['gpa'] ?? 0), $gpaRule->decimals);
    }

    // ── Configuration resolution ─────────────────────────────────────────────

    /** Null = this assessment has no pass concept at all. */
    private function passRule(Assessment $assessment): ?PassRule
    {
        if (! $assessment->pass_rule_id) {
            return null;
        }

        $rule = PassRule::with('conditions')->find($assessment->pass_rule_id);

        return ($rule && $rule->is_enabled) ? $rule : null;
    }

    private function gpaRule(Assessment $assessment): ?GpaRule
    {
        return $assessment->gpa_rule_id ? GpaRule::find($assessment->gpa_rule_id) : null;
    }

    /**
     * Class/section for each student, read once rather than per subject.
     *
     * @param  array<int,int>  $studentIds
     * @return array<int,array{class_id:?int, section_id:?int}>
     */
    private function studentPlacement(array $studentIds): array
    {
        if ($studentIds === []) {
            return [];
        }

        return \App\Models\User::whereIn('id', $studentIds)
            ->get(['id', 'class_id', 'section_id'])
            ->mapWithKeys(fn ($u) => [(int) $u->id => [
                'class_id'   => $u->class_id !== null ? (int) $u->class_id : null,
                'section_id' => $u->section_id !== null ? (int) $u->section_id : null,
            ]])
            ->all();
    }

    /**
     * Every entry for this exam, indexed [student_id][assessment_subject_id].
     *
     * `component` is eager-loaded because passContext() reads it per entry; a
     * lazy load there was a query per mark, which is the largest N+1 the module
     * had.
     *
     * @param  array<int,int>  $students
     * @return array<int,array<int,\Illuminate\Support\Collection>>
     */
    private function entriesFor(Assessment $assessment, array $students): array
    {
        if ($students === []) {
            return [];
        }

        return AssessmentEntry::where('assessment_id', $assessment->id)
            ->whereIn('student_id', $students)
            ->with('component')
            ->get()
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->groupBy('assessment_subject_id')->all())
            ->all();
    }

    /**
     * Write every result row in bulk.
     *
     * upsert() rather than updateOrCreate() per student: the unique keys are
     * the same ones the tables already carry, so a recalculation still
     * converges instead of duplicating — it just does it in a handful of
     * statements rather than one per student per subject.
     *
     * Chunked because a single statement with thousands of rows exceeds
     * MySQL's max_allowed_packet on a school-sized exam.
     *
     * @param  array<int,array<string,mixed>>  $subjectRows
     * @param  array<int,array<string,mixed>>  $overallRows
     */
    private function writeResults(array $subjectRows, array $overallRows): void
    {
        foreach (array_chunk($subjectRows, 500) as $chunk) {
            AssessmentSubjectResult::upsert(
                $chunk,
                ['tenant_id', 'assessment_subject_id', 'student_id'],
                [
                    'assessment_id', 'obtained', 'full_marks', 'percentage',
                    'grade', 'grade_point', 'credit_hours', 'is_pass', 'status',
                    'updated_at',
                ],
            );
        }

        foreach (array_chunk($overallRows, 500) as $chunk) {
            AssessmentResult::upsert(
                $chunk,
                ['tenant_id', 'assessment_id', 'student_id'],
                [
                    'class_id', 'section_id', 'total_obtained', 'total_full_marks',
                    'percentage', 'grade', 'gpa', 'is_pass',
                    'subjects_counted', 'subjects_failed', 'subjects_absent',
                    'subjects_incomplete', 'calculated_at', 'updated_at',
                ],
            );
        }
    }

    /** @return array<int,int> */
    private function studentsWithEntries(Assessment $assessment, array $studentIds): array
    {
        $query = AssessmentEntry::where('assessment_id', $assessment->id);

        if ($studentIds !== []) {
            $query->whereIn('student_id', $studentIds);
        }

        return $query->distinct()->pluck('student_id')->map(fn ($id) => (int) $id)->all();
    }
}
