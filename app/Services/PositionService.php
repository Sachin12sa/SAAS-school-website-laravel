<?php

namespace App\Services;

use App\Models\ExamModel;
use App\Models\MarksRegisterModel;
use App\Models\User;
use App\Services\GradingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * PositionService — generates class/section ranks for an exam.
 *
 * Ranking rules (per NEB + standard school convention):
 * - Absent students (is_absent on any subject): ranked "AB", placed after all present students
 * - Failed students: ranked after passed students within the same total bracket
 * - Ties: students with equal total get the same rank (dense rank: 1,1,3 not 1,1,2)
 * - Rank is stored in exam_positions table — safe to re-run (UPSERT)
 */
class PositionService
{
    public function __construct(private GradingService $grader) {}

    /**
     * Generate positions for all students in a class for an exam.
     *
     * @param  int       $examId
     * @param  int       $classId
     * @param  int|null  $sectionId  null = all sections in the class
     * @return array{generated: int, skipped: int, errors: string[]}
     */
    public function generate(int $examId, int $classId, ?int $sectionId = null): array
    {
        $tenantId = tenant('id');

        // Load all mark records for this exam + class
        $allMarks = MarksRegisterModel::where('exam_id', $examId)
            ->where('class_id', $classId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->get();

        if ($allMarks->isEmpty()) {
            return ['generated' => 0, 'skipped' => 0, 'errors' => ['No marks found for this exam and class.']];
        }

        // Group marks by student
        $byStudent = $allMarks->groupBy('student_id');

        // Load the exam's grading system
        $exam = ExamModel::find($examId);
        if (! $exam) {
            return ['generated' => 0, 'skipped' => 0, 'errors' => ['Exam not found.']];
        }

        $results   = [];
        $errors    = [];
        $generated = 0;
        $skipped   = 0;

        foreach ($byStudent as $studentId => $marks) {
            try {
                $result = $this->buildStudentResult($studentId, $marks, $exam);
                if ($result) {
                    $results[] = $result;
                    $generated++;
                }
            } catch (\Throwable $e) {
                $errors[] = "Student #{$studentId}: " . $e->getMessage();
                $skipped++;
            }
        }

        if (empty($results)) {
            return ['generated' => 0, 'skipped' => $skipped, 'errors' => $errors];
        }

        // ── Assign class ranks ────────────────────────────────────────────────
        $results = $this->assignRanks($results, 'class_rank', 'percentage');

        // ── Assign section ranks (if multiple sections) ───────────────────────
        $sections = collect($results)->pluck('section_id')->unique()->filter();
        if ($sections->count() > 1) {
            $bySec = collect($results)->groupBy('section_id');
            foreach ($bySec as $secId => $secResults) {
                $secRanked = $this->assignRanks($secResults->toArray(), 'section_rank', 'percentage');
                foreach ($secRanked as $r) {
                    foreach ($results as &$res) {
                        if ($res['student_id'] === $r['student_id']) {
                            $res['section_rank'] = $r['section_rank'];
                        }
                    }
                }
            }
        }

        // ── Upsert to DB ──────────────────────────────────────────────────────
        DB::transaction(function () use ($results, $examId, $tenantId) {
            foreach ($results as $row) {
                DB::table('exam_positions')->upsert(
                    array_merge($row, [
                        'tenant_id'   => $tenantId,
                        'exam_id'     => $examId,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]),
                    ['tenant_id', 'exam_id', 'student_id'],
                    [
                        'total_obtained', 'total_full_marks', 'percentage', 'gpa',
                        'overall_grade', 'class_rank', 'section_rank',
                        'is_pass', 'is_absent', 'absent_subjects', 'failed_subjects',
                        'subject_results', 'updated_at',
                    ]
                );
            }
        });

        return ['generated' => $generated, 'skipped' => $skipped, 'errors' => $errors];
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function buildStudentResult(int $studentId, Collection $marks, ExamModel $exam): ?array
    {
        $totalObtained  = 0.0;
        $totalFullMarks = 0.0;
        $isAbsent       = false;
        $absentCount    = 0;
        $failedCount    = 0;
        $subjectResults = [];

        foreach ($marks as $mark) {
            $theory    = (float) ($mark->theory_obtained    ?? 0);
            $practical = (float) ($mark->practical_obtained ?? 0);
            $thFull    = (float) ($mark->theory_full_marks  ?? 75);
            $prFull    = (float) ($mark->practical_full_marks ?? 25);
            $credits   = (float) ($mark->credit_hour ?? 4);
            $thPass    = (float) ($mark->theory_pass_marks  ?? $thFull * 0.35);
            $prPass    = (float) ($mark->practical_pass_marks ?? $prFull * 0.40);

            if ($mark->is_absent) {
                $absentCount++;
            }

            $grade = $this->grader->gradeSubject(
                $theory, $practical, $thFull, $prFull,
                $credits, (bool) $mark->is_absent, $thPass, $prPass,
                $exam->grading_system
            );

            if (! $grade['passed']) $failedCount++;

            $totalObtained  += $theory + $practical;
            $totalFullMarks += $thFull + $prFull;

            $subjectResults[] = [
                'subject_id'       => $mark->subject_id ?? null,
                'exam_schedule_id' => $mark->exam_schedule_id,
                'theory'           => $theory,
                'practical'        => $practical,
                'full_marks'       => $thFull + $prFull,
                // keys aligned with GradingService return shape (used by calculateGpa)
                'grade'            => $grade['letter_grade'] ?? null,
                'letter_grade'     => $grade['letter_grade'] ?? null,
                'grade_point'      => $grade['grade_point'] ?? null,
                'credit_hour'      => $grade['credit_hour'] ?? $credits,
                'pass'             => $grade['passed'],
                'absent'           => (bool) $mark->is_absent,
            ];
        }

        // A student is "absent" overall only if they missed EVERY subject —
        // missing one subject means NG for that subject but they're still ranked.
        $isAbsent = $marks->isNotEmpty() && $absentCount === $marks->count();

        $percentage = $totalFullMarks > 0 ? round($totalObtained / $totalFullMarks * 100, 2) : 0;
        $gpaResult  = $this->grader->calculateGpa($subjectResults);
        $gpa        = (float) ($gpaResult['gpa'] ?? 0);   // scalar for the exam_positions.gpa column
        $overallGrade = $this->grader->percentageToGrade($percentage, $exam->grading_system);
        $isPass     = $failedCount === 0 && ! $isAbsent;

        return [
            'student_id'      => $studentId,
            'class_id'        => $marks->first()->class_id,
            'section_id'      => $marks->first()->section_id,
            'total_obtained'  => $totalObtained,
            'total_full_marks'=> $totalFullMarks,
            'percentage'      => $percentage,
            'gpa'             => $gpa,
            'overall_grade'   => $overallGrade,
            'class_rank'      => null,
            'section_rank'    => null,
            'is_pass'         => $isPass,
            'is_absent'       => $isAbsent,
            'absent_subjects' => $absentCount,
            'failed_subjects' => $failedCount,
            'subject_results' => json_encode($subjectResults),
        ];
    }

    /**
     * Assign dense ranks to an array of result rows.
     * Absent/failed students rank after present/passed students.
     * Ties get the same rank.
     */
    private function assignRanks(array $rows, string $rankKey, string $sortKey): array
    {
        // Sort: passed first (desc percentage), then failed, then absent
        usort($rows, function ($a, $b) use ($sortKey) {
            // Absent always last
            if ($a['is_absent'] !== $b['is_absent']) {
                return $a['is_absent'] ? 1 : -1;
            }
            // Passed before failed
            if ($a['is_pass'] !== $b['is_pass']) {
                return $a['is_pass'] ? -1 : 1;
            }
            // Higher percentage first
            return $b[$sortKey] <=> $a[$sortKey];
        });

        $rank      = 1;
        $prevPct   = null;
        $prevRank  = 1;

        foreach ($rows as &$row) {
            // Absent students get no numeric rank
            if ($row['is_absent']) {
                $row[$rankKey] = null;
                continue;
            }

            if ($prevPct !== null && abs($row[$sortKey] - $prevPct) < 0.001) {
                // Tie — same rank as previous
                $row[$rankKey] = $prevRank;
            } else {
                $row[$rankKey] = $rank;
                $prevRank = $rank;
            }

            $prevPct = $row[$sortKey];
            $rank++;
        }

        return $rows;
    }
}
