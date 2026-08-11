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
        // ── Prefer the V2 engine when it has results ───────────────────────
        // (replacement map row 12). Same output shape either way, so the
        // prompt is untouched; V1 stays the fallback until retirement.
        if ($v2 = self::collectFromAssessments()) {
            return $v2;
        }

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

    /**
     * The same stats from the V2 result tables — real pass judgements instead
     * of the 40% heuristic, and percentages instead of raw mark sums. Returns
     * null when no V2 assessment has results yet, so V1 remains the source.
     */
    private static function collectFromAssessments(): ?array
    {
        $assessment = \App\Models\Assessment\Assessment::active()
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->orderByDesc('id')
            ->first();

        if (! $assessment) {
            return null;
        }

        $results = \App\Models\Assessment\AssessmentResult::forAssessment($assessment->id)->get();
        if ($results->isEmpty()) {
            return null;
        }

        $scored = $results->filter(fn ($r) => $r->percentage !== null);
        $judged = $results->whereNotNull('is_pass');

        // Real judgements when a pass rule ran; the V1 40% heuristic on
        // percentage otherwise — the prompt expects a number either way.
        $passRate = $judged->isNotEmpty()
            ? round($judged->where('is_pass', true)->count() / $judged->count() * 100, 1)
            : ($scored->isNotEmpty()
                ? round($scored->where('percentage', '>=', 40)->count() / $scored->count() * 100, 1)
                : 0.0);

        $classNames = ClassModel::whereIn('id', $results->pluck('class_id')->filter()->unique())
            ->pluck('name', 'id');

        $classWise = $results->groupBy('class_id')->map(function ($rows, $classId) use ($classNames) {
            $avg = $rows->pluck('percentage')->filter(fn ($v) => $v !== null);

            return [
                'class'    => $classNames[$classId] ?? "Class #{$classId}",
                'students' => $rows->count(),
                'avg'      => $avg->isEmpty() ? 0.0 : round((float) $avg->avg(), 1),
                'absent'   => $rows->where('subjects_absent', '>', 0)->count(),
            ];
        })->sortByDesc('avg')->values()->toArray();

        $names = User::whereIn('id', $results->pluck('student_id'))->pluck('name', 'id');
        $row   = fn ($r) => [
            'name'  => $names[$r->student_id] ?? "Student #{$r->student_id}",
            'marks' => round((float) $r->percentage, 1),
        ];

        return [
            'has_data'            => true,
            'exam_name'           => $assessment->name,
            'total_students'      => $results->count(),
            'total_marks_entries' => \App\Models\Assessment\AssessmentSubjectResult::where('assessment_id', $assessment->id)->count(),
            'absent_count'        => $results->where('subjects_absent', '>', 0)->count(),
            'average_score'       => $scored->isEmpty() ? 0.0 : round((float) $scored->avg('percentage'), 1),
            'pass_rate'           => $passRate,
            'class_wise'          => $classWise,
            'top_performers'      => $scored->sortByDesc('percentage')->take(self::PERFORMER_LIMIT)->map($row)->values()->toArray(),
            'at_risk'             => $scored->sortBy('percentage')->take(self::PERFORMER_LIMIT)->map($row)->values()->toArray(),
        ];
    }
}
