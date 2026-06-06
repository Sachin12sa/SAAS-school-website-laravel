<?php

namespace App\Services\Academic;

use App\Models\Academic\CoursePlan;
use App\Models\Academic\CoursePlanUnit;
use App\Models\Academic\LessonPlan;
use App\Models\ExamTerm;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * CoursePlanAnalyticsService
 *
 * Real-time telemetry: compares planned vs actual progress,
 * detects "behind schedule" units, and produces the coordinator dashboard data.
 */
class CoursePlanAnalyticsService
{
    /**
     * Full progress report for a single course plan.
     * Includes per-unit status, overall velocity, and any red-flag conditions.
     */
    public function progressReport(CoursePlan $plan): array
    {
        $plan->loadMissing(['units', 'units.targetTerm', 'lessonPlans']);
        $units = $plan->units;

        $totalPlanned  = $units->sum('estimated_teaching_periods');
        $totalExecuted = $units->sum('actual_periods_executed');
        $overallPct    = $totalPlanned > 0
            ? round(($totalExecuted / $totalPlanned) * 100, 1) : 0;

        $unitReports = $units->map(function (CoursePlanUnit $unit) {
            $pct = $unit->estimated_teaching_periods > 0
                ? round(($unit->actual_periods_executed / $unit->estimated_teaching_periods) * 100, 1) : 0;

            return [
                'id'                => $unit->id,
                'title'             => $unit->title,
                'planned'           => $unit->estimated_teaching_periods,
                'executed'          => $unit->actual_periods_executed,
                'remaining'         => $unit->remainingPeriods(),
                'percentage'        => $pct,
                'status'            => $unit->completion_status,
                'is_behind'         => $unit->isBehindSchedule(),
                'target_term'       => $unit->targetTerm?->name,
                'target_date'       => $unit->target_completion_date?->format('d M Y'),
                'weightage_marks'   => $unit->exam_weightage_marks,
            ];
        });

        $behindUnits = $unitReports->filter(fn ($u) => $u['is_behind'] || $u['status'] === 'not_started');

        return [
            'plan_id'          => $plan->id,
            'title'            => $plan->title,
            'level_track'      => $plan->level_track,
            'status'           => $plan->status,
            'total_planned'    => $totalPlanned,
            'total_executed'   => $totalExecuted,
            'overall_pct'      => $overallPct,
            'velocity'         => $this->velocityStatus($plan, $overallPct),
            'units'            => $unitReports->values(),
            'behind_count'     => $behindUnits->count(),
            'red_flag'         => $behindUnits->count() > 0,
        ];
    }

    /**
     * Class-wide view for a coordinator: all course plans for a session.
     * Returns a per-subject summary sorted by progress (slowest first).
     */
    public function classOverview(int $classId, int $sessionId): Collection
    {
        return CoursePlan::with(['subject:id,name', 'teacher:id,name', 'units'])
            ->where('class_id', $classId)
            ->where('academic_session_id', $sessionId)
            ->get()
            ->map(function (CoursePlan $plan) {
                $totalPlanned  = $plan->units->sum('estimated_teaching_periods');
                $totalExecuted = $plan->units->sum('actual_periods_executed');
                $pct = $totalPlanned > 0 ? round(($totalExecuted / $totalPlanned) * 100, 1) : 0;
                $behind = $plan->units->filter(fn ($u) => $u->completion_status === 'behind_schedule')->count();

                return [
                    'plan_id'     => $plan->id,
                    'subject'     => $plan->subject?->name,
                    'teacher'     => $plan->teacher?->name,
                    'track'       => $plan->level_track,
                    'status'      => $plan->status,
                    'percentage'  => $pct,
                    'behind'      => $behind,
                    'alert'       => $pct < 50 && $behind > 0,
                ];
            })
            ->sortBy('percentage');
    }

    /**
     * Determine velocity health relative to the current date in the academic year.
     * Returns: 'on_track' | 'slightly_behind' | 'critically_behind'
     */
    private function velocityStatus(CoursePlan $plan, float $pct): string
    {
        // Approximate expected progress based on current date
        $session = $plan->academicSession;
        if (! $session?->start_date || ! $session?->end_date) {
            return 'on_track';
        }

        $totalDays    = Carbon::parse($session->start_date)->diffInDays($session->end_date);
        $elapsed      = Carbon::parse($session->start_date)->diffInDays(now());
        $expectedPct  = $totalDays > 0 ? round(($elapsed / $totalDays) * 100, 1) : 0;
        $gap          = $expectedPct - $pct;

        if ($gap <= 5)  return 'on_track';
        if ($gap <= 20) return 'slightly_behind';
        return 'critically_behind';
    }

    /**
     * Pending approval queue for coordinators.
     * Returns lesson plans + course plans awaiting review.
     */
    public function pendingApprovals(int $coordinatorClassIds = null): array
    {
        $lpQuery = LessonPlan::with(['teacher:id,name', 'unit:id,title', 'coursePlan.subject:id,name'])
            ->where('status', LessonPlan::STATUS_PENDING)
            ->latest('updated_at');

        $cpQuery = CoursePlan::with(['teacher:id,name', 'subject:id,name', 'classModel:id,name'])
            ->where('status', CoursePlan::STATUS_PENDING_REVIEW)
            ->latest('updated_at');

        return [
            'lesson_plans' => $lpQuery->limit(50)->get(),
            'course_plans' => $cpQuery->limit(20)->get(),
        ];
    }
}
