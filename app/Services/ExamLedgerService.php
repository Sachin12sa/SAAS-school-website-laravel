<?php

namespace App\Services;

use App\Models\ExamModel;
use App\Models\ExamScheduleModel;
use App\Models\MarksRegisterModel;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * ExamLedgerService — builds the complete class result matrix for an exam:
 * one computation powering the Detail Ledger, Result Analysis (incl. Top-10
 * and Failure List), and the Comparative Ledger.
 *
 * Grading follows the exam's own mark scheme + grade scale exactly like the
 * Marks Register / Grade Sheet (single source of truth: GradingService).
 * Ranks are dense (1,1,3), pass-first then percentage, absent unranked —
 * the same convention as PositionService.
 */
class ExamLedgerService
{
    public function __construct(private GradingService $grader) {}

    /**
     * The full ledger matrix for one exam + class (+ optional section).
     *
     * @return array{exam: ?ExamModel, subjects: Collection, rows: array, stats: array}
     */
    public function classMatrix(int $examId, int $classId, ?int $sectionId = null): array
    {
        $exam     = ExamModel::getSingle($examId);
        $subjects = ExamScheduleModel::getSubject($examId, $classId, $sectionId);
        $students = User::getStudentClass($classId, $sectionId);
        $marks    = MarksRegisterModel::getRegisterMarks($classId, $examId);

        if (! $exam || $subjects->isEmpty()) {
            return ['exam' => $exam, 'subjects' => collect(), 'rows' => [], 'stats' => self::emptyStats()];
        }

        $this->grader->forScale($exam->grade_scale_id);
        $scheme = $exam->markScheme();

        $rows = [];
        foreach ($students as $student) {
            $cells = []; $results = collect();
            $obtained = 0.0; $full = 0.0;
            $entered = 0; $absentCount = 0;
            $failedSubjects = [];

            foreach ($subjects as $subject) {
                $key  = $student->id . '_' . ($subject->exam_schedule_id ?? $subject->id);
                $mark = $marks[$key] ?? null;

                $tFull = (float) ($scheme['theory_full'] ?? ($subject->theory_full_marks ?? 75));
                $pFull = (float) ($scheme['practical_full'] ?? ($subject->practical_full_marks ?? 25));
                $tPass = (float) ($scheme['theory_pass'] ?? ($subject->theory_pass_marks ?? round($tFull * .35, 2)));
                $pPass = (float) ($scheme['practical_pass'] ?? ($subject->practical_pass_marks ?? round($pFull * .40, 2)));
                $credit = (($subject->theory_credit_hour ?? 0) + ($subject->practical_credit_hour ?? 0)) ?: ($subject->credit_hour ?? 4);

                $theory    = (float) ($mark->theory_obtained ?? ($mark->exam ?? 0));
                $practical = (float) ($mark->practical_obtained ?? ($mark->test_work ?? 0));
                $absent    = (bool) ($mark->is_absent ?? false);
                $hasMark   = $mark !== null;

                $res = $this->grader->gradeSubject(
                    $theory, $practical, $tFull, $pFull, (float) $credit,
                    $absent, $tPass, $pPass, $exam->grading_system ?? null
                );

                if ($hasMark || $absent) {
                    $entered++;
                    $results->push($res);
                    $obtained += $res['total'];
                    $full     += $tFull + $pFull;
                    if ($absent) {
                        $absentCount++;
                    }
                    if (! $res['passed']) {
                        $failedSubjects[] = [
                            'name'     => $subject->subject_name,
                            'obtained' => $res['total'],
                            'needed'   => (float) ceil($tPass + $pPass),
                            'absent'   => $absent,
                        ];
                    }
                }

                $cells[] = [
                    'has_mark'  => $hasMark,
                    'absent'    => $absent,
                    'theory'    => $theory,
                    'practical' => $practical,
                    'total'     => $res['total'],
                    'grade'     => $res['letter_grade'],
                    'gp'        => $res['grade_point'],
                    'passed'    => $res['passed'],
                ];
            }

            $subjectCount = $subjects->count();
            $allEntered   = $subjectCount > 0 && $entered === $subjectCount;
            $allAbsent    = $entered > 0 && $absentCount === $entered;
            $gpa          = $this->grader->calculateGpa($results);
            $pct          = $full > 0 ? round($obtained * 100 / $full, 2) : 0.0;
            $passed       = $allEntered && empty($failedSubjects);

            $rows[] = [
                'student'         => $student,
                'cells'           => $cells,
                'obtained'        => $obtained,
                'full'            => $full,
                'pct'             => $pct,
                'gpa'             => $gpa,
                'grade'           => $entered > 0 ? $this->grader->percentageToGrade($pct, $exam->grading_system ?? null) : null,
                'entered'         => $entered,
                'all_entered'     => $allEntered,
                'is_absent'       => $allAbsent,
                'passed'          => $passed,
                'failed_subjects' => $failedSubjects,
                'status'          => $entered === 0 ? 'empty' : (! $allEntered ? 'incomplete' : ($allAbsent ? 'absent' : ($passed ? 'pass' : 'fail'))),
                'rank'            => null,
            ];
        }

        $rows = self::assignRanks($rows);

        return [
            'exam'     => $exam,
            'subjects' => $subjects,
            'rows'     => $rows,
            'stats'    => $this->buildStats($rows, $subjects),
        ];
    }

    /**
     * Comparative matrix: the same class across several exams.
     * Rows keyed per student; one summary (pct/gpa/grade/rank) per exam,
     * plus delta between the first and last exam.
     */
    public function comparative(array $examIds, int $classId, ?int $sectionId = null): array
    {
        $matrices = collect($examIds)
            ->map(fn ($id) => $this->classMatrix((int) $id, $classId, $sectionId))
            ->filter(fn ($m) => $m['exam'] !== null)
            ->values();

        $students = [];
        foreach ($matrices as $mi => $matrix) {
            foreach ($matrix['rows'] as $row) {
                $sid = $row['student']->id;
                $students[$sid] ??= ['student' => $row['student'], 'exams' => []];
                $students[$sid]['exams'][$mi] = [
                    'pct'   => $row['entered'] > 0 ? $row['pct'] : null,
                    'gpa'   => $row['entered'] > 0 ? $row['gpa']['gpa'] : null,
                    'grade' => $row['grade'],
                    'rank'  => $row['rank'],
                ];
            }
        }

        foreach ($students as &$s) {
            $pcts = collect($s['exams'])->pluck('pct')->filter(fn ($v) => $v !== null);
            $first = collect($s['exams'])->first(fn ($e) => $e['pct'] !== null);
            $last  = collect($s['exams'])->reverse()->first(fn ($e) => $e['pct'] !== null);
            $s['delta'] = ($first && $last && $first !== $last) ? round($last['pct'] - $first['pct'], 2) : null;
            $s['avg']   = $pcts->isNotEmpty() ? round($pcts->avg(), 2) : null;
        }
        unset($s);

        // Sort by latest exam's percentage, best first.
        $students = collect($students)->sortByDesc(fn ($s) => collect($s['exams'])->reverse()->first(fn ($e) => $e['pct'] !== null)['pct'] ?? -1)->values();

        return ['exams' => $matrices->pluck('exam'), 'rows' => $students];
    }

    // ── Internals ───────────────────────────────────────────────────────────

    /** Dense ranks: pass first, then pct; absent + empty rows unranked. */
    private static function assignRanks(array $rows): array
    {
        $rankable = [];
        foreach ($rows as $i => $row) {
            if ($row['entered'] > 0 && ! $row['is_absent']) {
                $rankable[] = $i;
            }
        }

        usort($rankable, function ($a, $b) use ($rows) {
            if ($rows[$a]['passed'] !== $rows[$b]['passed']) {
                return $rows[$a]['passed'] ? -1 : 1;
            }
            return $rows[$b]['pct'] <=> $rows[$a]['pct'];
        });

        $rank = 0; $prev = null; $seen = 0;
        foreach ($rankable as $i) {
            $seen++;
            $key = ($rows[$i]['passed'] ? 'P' : 'F') . '|' . number_format($rows[$i]['pct'], 2);
            if ($key !== $prev) {
                $rank = $seen;
                $prev = $key;
            }
            $rows[$i]['rank'] = $rank;
        }

        return $rows;
    }

    /** Aggregates for Result Analysis: totals, grade distribution, per-subject stats. */
    private function buildStats(array $rows, Collection $subjects): array
    {
        $appeared = collect($rows)->filter(fn ($r) => $r['entered'] > 0 && ! $r['is_absent']);
        $passed   = $appeared->where('passed', true);
        $complete = $appeared->where('all_entered', true);

        // Grade distribution across students' overall grades.
        $gradeDist = $complete->groupBy('grade')->map->count()->sortKeys();

        // Per-subject: average %, pass rate, highest.
        $subjectStats = [];
        foreach ($subjects->values() as $si => $subject) {
            $cells = collect($rows)->map(fn ($r) => $r['cells'][$si] ?? null)
                ->filter(fn ($c) => $c && ($c['has_mark'] || $c['absent']));
            $present = $cells->where('absent', false);

            $subjectStats[] = [
                'name'      => $subject->subject_name,
                'entered'   => $cells->count(),
                'avg'       => $present->isNotEmpty() ? round($present->avg('total'), 1) : null,
                'highest'   => $present->isNotEmpty() ? (float) $present->max('total') : null,
                'pass_rate' => $cells->isNotEmpty() ? (int) round($cells->where('passed', true)->count() * 100 / $cells->count()) : null,
                'failed'    => $cells->where('passed', false)->count(),
            ];
        }

        return [
            'students'  => count($rows),
            'appeared'  => $appeared->count(),
            'complete'  => $complete->count(),
            'passed'    => $passed->count(),
            'failed'    => max(0, $complete->count() - $passed->count()),
            'absent'    => collect($rows)->where('is_absent', true)->count(),
            'pass_rate' => $complete->count() ? (int) round($passed->count() * 100 / $complete->count()) : 0,
            'avg_pct'   => $appeared->isNotEmpty() ? round($appeared->avg('pct'), 1) : 0,
            'top_pct'   => $appeared->isNotEmpty() ? (float) $appeared->max('pct') : 0,
            'top_gpa'   => $appeared->isNotEmpty() ? (float) $appeared->max(fn ($r) => (float) $r['gpa']['gpa']) : 0,
            'grade_dist'    => $gradeDist,
            'subject_stats' => $subjectStats,
        ];
    }

    private static function emptyStats(): array
    {
        return [
            'students' => 0, 'appeared' => 0, 'complete' => 0, 'passed' => 0, 'failed' => 0,
            'absent' => 0, 'pass_rate' => 0, 'avg_pct' => 0, 'top_pct' => 0, 'top_gpa' => 0,
            'grade_dist' => collect(), 'subject_stats' => [],
        ];
    }
}
