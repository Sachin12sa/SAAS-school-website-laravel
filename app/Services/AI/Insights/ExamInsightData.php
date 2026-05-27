<?php

namespace App\Services\AI\Insights;

use App\Models\ClassModel;
use App\Models\ExamModel;
use App\Models\MarksRegisterModel;
use App\Models\Subject;
use App\Models\User;

/**
 * Collects and summarises examination results for the AI insight prompt.
 *
 * Targets the most recently created exam for the current tenant and returns
 * a compact stats array that the ExamInsightPrompt turns into a
 * natural-language analysis.
 *
 * All queries are automatically tenant-scoped via HasTenantScope.
 */
class ExamInsightData
{
    /** How many top/bottom performers to surface. */
    private const PERFORMER_LIMIT = 8;

    /**
     * Build and return the stats array.
     * If no exam data exists, returns an empty snapshot flag.
     *
     * @return array{
     *     has_data: bool,
     *     exam_name: string,
     *     total_students: int,
     *     total_marks_entries: int,
     *     absent_count: int,
     *     average_score: float,
     *     pass_rate: float,
     *     class_wise: array,
     *     top_performers: array,
     *     at_risk: array,
     * }
     */
    public static function collect(): array
    {
        // ── Pick the most recent exam ──────────────────────────────────────
        $exam = ExamModel::orderByDesc('id')->first();

        if (! $exam) {
            return ['has_data' => false];
        }

        // ── Overall summary for this exam ──────────────────────────────────
        $overall = MarksRegisterModel::where('exam_id', $exam->id)
            ->selectRaw('
                COUNT(DISTINCT student_id)          AS unique_students,
                COUNT(*)                            AS total_entries,
                SUM(is_absent)                      AS absent_count,
                AVG(theory_obtained + practical_obtained) AS avg_score,
                MAX(theory_obtained + practical_obtained) AS max_score
            ')
            ->first();

        if (! $overall || (int) $overall->unique_students === 0) {
            return ['has_data' => false];
        }

        $uniqueStudents = (int)   $overall->unique_students;
        $totalEntries   = (int)   $overall->total_entries;
        $absentCount    = (int)   $overall->absent_count;
        $avgScore       = round((float) $overall->avg_score, 1);
        $maxScore       = (float) ($overall->max_score ?? 100);

        // Pass = scored >= 40% of max score (heuristic)
        $passThreshold = $maxScore * 0.40;
        $passCount = MarksRegisterModel::where('exam_id', $exam->id)
            ->where('is_absent', false)
            ->whereRaw('(theory_obtained + practical_obtained) >= ?', [$passThreshold])
            ->distinct('student_id')
            ->count('student_id');

        $passRate = $uniqueStudents > 0
            ? round($passCount / $uniqueStudents * 100, 1)
            : 0.0;

        // ── Class-wise averages ────────────────────────────────────────────
        $classWiseRaw = MarksRegisterModel::where('exam_id', $exam->id)
            ->selectRaw('
                class_id,
                COUNT(DISTINCT student_id)          AS students,
                AVG(theory_obtained + practical_obtained) AS avg_score,
                SUM(is_absent)                      AS absent
            ')
            ->groupBy('class_id')
            ->get();

        $classIds   = $classWiseRaw->pluck('class_id')->unique()->filter()->values();
        $classNames = ClassModel::whereIn('id', $classIds)->pluck('name', 'id');

        $classWise = $classWiseRaw->map(function ($row) use ($classNames) {
            return [
                'class'    => $classNames[$row->class_id] ?? "Class #{$row->class_id}",
                'students' => (int) $row->students,
                'avg'      => round((float) $row->avg_score, 1),
                'absent'   => (int) $row->absent,
            ];
        })->sortByDesc('avg')->values()->toArray();

        // ── Top performers ─────────────────────────────────────────────────
        $topRaw = MarksRegisterModel::where('exam_id', $exam->id)
            ->where('is_absent', false)
            ->selectRaw('
                student_id,
                SUM(theory_obtained + practical_obtained) AS total_marks
            ')
            ->groupBy('student_id')
            ->orderByDesc('total_marks')
            ->limit(self::PERFORMER_LIMIT)
            ->get();

        // ── At-risk (bottom performers) ────────────────────────────────────
        $bottomRaw = MarksRegisterModel::where('exam_id', $exam->id)
            ->where('is_absent', false)
            ->selectRaw('
                student_id,
                SUM(theory_obtained + practical_obtained) AS total_marks
            ')
            ->groupBy('student_id')
            ->orderBy('total_marks')
            ->limit(self::PERFORMER_LIMIT)
            ->get();

        $allStudentIds = $topRaw->pluck('student_id')
            ->merge($bottomRaw->pluck('student_id'))
            ->unique()->toArray();
        $studentNames  = User::whereIn('id', $allStudentIds)->pluck('name', 'id');

        $topPerformers = $topRaw->map(fn ($r) => [
            'name'  => $studentNames[$r->student_id] ?? "Student #{$r->student_id}",
            'marks' => round((float) $r->total_marks, 1),
        ])->toArray();

        $atRisk = $bottomRaw->map(fn ($r) => [
            'name'  => $studentNames[$r->student_id] ?? "Student #{$r->student_id}",
            'marks' => round((float) $r->total_marks, 1),
        ])->toArray();

        return [
            'has_data'           => true,
            'exam_name'          => $exam->name,
            'total_students'     => $uniqueStudents,
            'total_marks_entries'=> $totalEntries,
            'absent_count'       => $absentCount,
            'average_score'      => $avgScore,
            'pass_rate'          => $passRate,
            'class_wise'         => $classWise,
            'top_performers'     => $topPerformers,
            'at_risk'            => $atRisk,
        ];
    }
}
