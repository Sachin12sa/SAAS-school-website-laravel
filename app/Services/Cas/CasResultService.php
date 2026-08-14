<?php

namespace App\Services\Cas;

use App\Models\Cas\CasAssessment;
use App\Models\Cas\CurriculumUnit;
use App\Models\StudentAttendanceModel;
use App\Models\Subject;
use App\Services\GradingService;
use Illuminate\Support\Collection;

/**
 * CasResultService — computes CAS results exactly per the CDC guideline
 * (विद्यार्थी मूल्याङ्कन मार्गदर्शन २०८३, Basic Level 4-5).
 *
 * Formulas (guideline annex 1, §5-6):
 *   Unit %    = sum(effective ratings) / (4 × indicators assessed) × 100
 *   Subject % = sum(effective ratings across ALL indicators) / (4 × total assessed) × 100
 *   % → letter grade / GPA via the school's grade scale (NEB table on p.15
 *   matches GradingService's built-in fallback exactly).
 *
 * "Effective rating" = support (re-assessment) rating when present, else the
 * regular rating — the remedial re-assessment supersedes.
 */
class CasResultService
{
    public function __construct(private GradingService $grader) {}

    // ── Unit-level result (Annex 3 sheet) ────────────────────────────────────

    /**
     * One student's result for one unit.
     *
     * @return array{rows: Collection, assessed: int, total: int, sum: int, percent: float|null, level: string|null}
     */
    public function unitResult(int $studentId, CurriculumUnit $unit, int $sessionId): array
    {
        $outcomes = $unit->activeOutcomes;
        $ratings  = CasAssessment::where('student_id', $studentId)
            ->where('academic_session_id', $sessionId)
            ->whereIn('learning_outcome_id', $outcomes->pluck('id'))
            ->get()
            ->keyBy('learning_outcome_id');

        $rows = $outcomes->map(fn ($lo) => [
            'outcome'    => $lo,
            'assessment' => $ratings[$lo->id] ?? null,
            'effective'  => ($ratings[$lo->id] ?? null)?->effective_rating,
        ]);

        return $this->summarize($rows);
    }

    // ── Subject-level result ────────────────────────────────────────────────

    /**
     * One student's overall result for one subject: all units, all indicators.
     * Percent per the guideline formula; letter grade + GPA via the grade scale.
     *
     * @return array{units: Collection, assessed: int, total: int, sum: int, percent: float|null, grade: ?array}
     */
    public function subjectResult(int $studentId, int $classId, int $subjectId, int $sessionId): array
    {
        $units = CurriculumUnit::forClassSubject($classId, $subjectId)->load('activeOutcomes');

        $outcomeIds = $units->flatMap(fn ($u) => $u->activeOutcomes->pluck('id'));
        $ratings = $outcomeIds->isEmpty() ? collect() : CasAssessment::where('student_id', $studentId)
            ->where('academic_session_id', $sessionId)
            ->whereIn('learning_outcome_id', $outcomeIds)
            ->get()
            ->keyBy('learning_outcome_id');

        $sum = 0; $assessed = 0; $total = 0;
        $unitSummaries = $units->map(function ($unit) use ($ratings, &$sum, &$assessed, &$total) {
            $rows = $unit->activeOutcomes->map(fn ($lo) => [
                'outcome'    => $lo,
                'assessment' => $ratings[$lo->id] ?? null,
                'effective'  => ($ratings[$lo->id] ?? null)?->effective_rating,
            ]);
            $s = $this->summarize($rows);
            $sum      += $s['sum'];
            $assessed += $s['assessed'];
            $total    += $s['total'];

            return ['unit' => $unit] + $s;
        });

        // CDC is the default and its arithmetic is untouched: every indicator
        // counts equally, so a unit contributes in proportion to how many
        // indicators it has. That is the government rule.
        //
        // A school running its own scheme declares each unit's contribution
        // instead — Homework 20%, Project 50% — which is a different question,
        // not a refinement of the same one.
        $percent = CasSettings::modeFor($classId) === CasSettings::MODE_CUSTOM
            ? $this->weightedPercent($unitSummaries)
            : ($assessed > 0 ? round($sum / (CasSettings::maxLevel() * $assessed) * 100, 2) : null);

        return [
            'units'    => $unitSummaries,
            'assessed' => $assessed,
            'total'    => $total,
            'sum'      => $sum,
            'percent'  => $percent,
            'mode'     => CasSettings::modeFor($classId),
            'grade'    => $percent !== null ? $this->gradeFor($percent) : null,
        ];
    }

    /**
     * Weighted subject percentage, for a school's own scheme.
     *
     * Each unit is scored on the same level arithmetic, then combined by its
     * declared weight rather than by its indicator count.
     *
     * Two deliberate choices:
     *
     *   - A unit with NO ratings is excluded from both the numerator and the
     *     weight total, so an unassessed area does not silently drag the result
     *     down. Half a term's work scored 100% reads as 100%, not 50%.
     *   - A unit with no weight declared falls back to 1, so a half-configured
     *     scheme still produces a defensible number instead of nothing.
     *
     * @param  Collection<int,array>  $unitSummaries
     */
    private function weightedPercent(Collection $unitSummaries): ?float
    {
        $weighted = 0.0;
        $weights  = 0.0;

        foreach ($unitSummaries as $row) {
            if (($row['assessed'] ?? 0) <= 0) {
                continue;   // nothing rated in this unit yet
            }

            $unitPercent = round($row['sum'] / (CasSettings::maxLevel() * $row['assessed']) * 100, 2);
            $weight      = (float) ($row['unit']->weight ?? 0);
            $weight      = $weight > 0 ? $weight : 1.0;

            $weighted += $unitPercent * $weight;
            $weights  += $weight;
        }

        return $weights > 0 ? round($weighted / $weights, 2) : null;
    }

    // ── Annual progress report (Annex 4) ────────────────────────────────────

    /**
     * The full Annex-4 progress report for one student: attendance + one row
     * per CAS subject in the class.
     *
     * @return array{attendance: array, subjects: Collection}
     */
    public function progressReport(int $studentId, int $classId, int $sessionId): array
    {
        $subjects = $this->casSubjects($classId);

        $rows = $subjects->map(function ($subject) use ($studentId, $classId, $sessionId) {
            $result = $this->subjectResult($studentId, $classId, $subject->id, $sessionId);

            return [
                'subject'        => $subject,
                'weekly_periods' => $subject->weekly_periods ?: (int) ($subject->credit_hour ?? 0),  // पाठ्यघण्टा
                'outcome_count'  => $result['total'],
                'assessed'       => $result['assessed'],
                'percent'        => $result['percent'],
                'grade'          => $result['grade'],
                'units'          => $result['units'],
            ];
        });

        return [
            'attendance' => $this->attendanceSummary($studentId, $sessionId),
            'subjects'   => $rows,
        ];
    }

    /** Subjects of a class that have CAS curriculum defined (units exist). */
    public function casSubjects(int $classId): Collection
    {
        $subjectIds = CurriculumUnit::where('class_id', $classId)
            ->where('is_active', true)
            ->distinct()
            ->pluck('subject_id');

        return Subject::whereIn('id', $subjectIds)
            ->where('is_delete', 0)
            ->orderBy('name')
            ->get();
    }

    // ── Class overview (teacher grid / admin monitoring) ─────────────────────

    /**
     * Ratings for many students across one unit — powers the entry grid.
     * Keyed "studentId_outcomeId".
     */
    public function unitMatrix(CurriculumUnit $unit, Collection $studentIds, int $sessionId): Collection
    {
        return CasAssessment::where('academic_session_id', $sessionId)
            ->whereIn('student_id', $studentIds)
            ->whereIn('learning_outcome_id', $unit->activeOutcomes->pluck('id'))
            ->get()
            ->keyBy(fn ($a) => $a->student_id . '_' . $a->learning_outcome_id);
    }

    /**
     * Batch: subject CAS % for many students at once (exam-prefill bridge).
     * One query — returns [student_id => percent] for students with ratings.
     */
    public function subjectPercents(int $classId, int $subjectId, int $sessionId, Collection $studentIds): array
    {
        $outcomeIds = \App\Models\Cas\LearningOutcome::where('is_active', true)
            ->whereIn('curriculum_unit_id', CurriculumUnit::where('class_id', $classId)
                ->where('subject_id', $subjectId)->where('is_active', true)->pluck('id'))
            ->pluck('id');

        if ($outcomeIds->isEmpty() || $studentIds->isEmpty()) {
            return [];
        }

        return CasAssessment::where('academic_session_id', $sessionId)
            ->whereIn('student_id', $studentIds)
            ->whereIn('learning_outcome_id', $outcomeIds)
            ->whereRaw('COALESCE(support_rating, regular_rating) IS NOT NULL')
            ->selectRaw('student_id, SUM(COALESCE(support_rating, regular_rating)) as s, COUNT(*) as n')
            ->groupBy('student_id')
            ->get()
            ->mapWithKeys(fn ($r) => [(int) $r->student_id => round($r->s / (CasSettings::maxLevel() * max((int) $r->n, 1)) * 100, 2)])
            ->all();
    }

    // ── Internals ───────────────────────────────────────────────────────────

    /** Guideline formula over a set of outcome rows. */
    private function summarize(Collection $rows): array
    {
        $rated    = $rows->filter(fn ($r) => $r['effective'] !== null);
        $sum      = (int) $rated->sum('effective');
        $assessed = $rated->count();
        $total    = $rows->count();
        $percent  = $assessed > 0 ? round($sum / (CasSettings::maxLevel() * $assessed) * 100, 2) : null;

        return [
            'rows'     => $rows,
            'assessed' => $assessed,
            'total'    => $total,
            'sum'      => $sum,
            'percent'  => $percent,
            'level'    => $percent !== null ? $this->gradeFor($percent)['letter'] : null,
        ];
    }

    /** % → letter/GPA/remark via the school's chosen CAS grading system. */
    public function gradeFor(float $percent): array
    {
        $this->grader->forScale(CasSettings::gradeScaleId());
        $letter = $this->grader->percentageToGrade($percent);
        $band   = collect($this->grader->scaleForClient()['bands'])
            ->first(fn ($b) => $b['name'] === $letter);

        return [
            'letter' => $letter,
            'gpa'    => (float) ($band['gp'] ?? 0),
            'remark' => $band['remark'] ?? ($letter === 'NG' ? 'Not Graded' : $letter),
        ];
    }

    /** Attendance block for the Annex-4 header. */
    private function attendanceSummary(int $studentId, int $sessionId): array
    {
        $session = \App\Models\AcademicSessionModel::getSingle($sessionId);

        $query = StudentAttendanceModel::where('student_id', $studentId);
        if ($session && $session->start_date && $session->end_date) {
            $query->whereBetween('attendance_date', [$session->start_date, $session->end_date]);
        }

        $records   = $query->get();
        $openDays  = $records->pluck('attendance_date')->unique()->count();
        $present   = $records->whereIn('attendance_type', [1, 3, 4])->count(); // present + late + half-day

        return [
            'open_days' => $openDays,
            'present'   => $present,
            'percent'   => $openDays > 0 ? round($present / $openDays * 100, 1) : null,
        ];
    }
}
