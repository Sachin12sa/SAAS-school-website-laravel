<?php

namespace App\Services\Academic;

use App\Models\Academic\LessonPlan;
use App\Models\SubstituteAssignment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * LessonCascadeService
 *
 * Handles two disruption scenarios:
 *
 * 1. CLASS CANCELLED / TEACHER ABSENT
 *    When a class is cancelled (weather, holiday, sick leave), every
 *    un-executed lesson plan from that date forward for that class+teacher
 *    is shifted +1 school day. The calendar stays in sync automatically.
 *
 * 2. PROXY TEACHER ASSIGNMENT
 *    When a SubstituteAssignment is created for a class period, this service
 *    finds the lesson plan scheduled for that slot and grants the proxy
 *    teacher read access to it.
 */
class LessonCascadeService
{
    /**
     * Shift all unexecuted lesson plans for a class forward by one school day,
     * starting from (and including) $fromDate.
     *
     * Called when:
     *  - A class is marked as cancelled in the attendance log
     *  - A teacher is marked absent and no substitute is found
     *  - A public holiday is declared retroactively
     *
     * @param  int    $classId
     * @param  string $fromDate  YYYY-MM-DD — the missed date
     * @param  int    $teacherId (optional filter — use 0 for all teachers of the class)
     * @return int    Number of lesson plans shifted
     */
    public function shiftForward(int $classId, string $fromDate, int $teacherId = 0): int
    {
        $nextSchoolDay = $this->nextSchoolDay(Carbon::parse($fromDate));

        $query = LessonPlan::where('class_id', $classId)
            ->where('planned_date', '>=', $fromDate)
            ->whereNotIn('status', [LessonPlan::STATUS_EXECUTED])
            ->orderBy('planned_date')
            ->orderBy('period_number');

        if ($teacherId > 0) {
            $query->where('teacher_id', $teacherId);
        }

        $plans = $query->get();
        if ($plans->isEmpty()) {
            return 0;
        }

        // Build a date shift map: each unique date gets pushed to next working day
        $shiftedDates = [];
        foreach ($plans as $plan) {
            $d = $plan->planned_date->toDateString();
            if (! isset($shiftedDates[$d])) {
                $shiftedDates[$d] = $this->nextSchoolDay(Carbon::parse($d))->toDateString();
            }
        }

        DB::transaction(function () use ($plans, $shiftedDates) {
            foreach ($plans as $plan) {
                $original = $plan->planned_date->toDateString();
                if (isset($shiftedDates[$original])) {
                    $plan->update(['planned_date' => $shiftedDates[$original]]);
                }
            }
        });

        Log::info("[LessonCascade] Shifted {$plans->count()} plans for class {$classId} from {$fromDate}");
        return $plans->count();
    }

    /**
     * When a substitute assignment is created, find the lesson plan for that
     * class+teacher+date and grant the proxy teacher read access.
     *
     * Called from SubstituteAssignment observer or explicitly after save.
     */
    public function applyProxyAccess(SubstituteAssignment $assignment): void
    {
        $timetableSlot = $assignment->timetableSlot ?? null;
        if (! $timetableSlot) return;

        $plan = LessonPlan::where('class_id', $timetableSlot->class_id)
            ->where('teacher_id', $assignment->absent_teacher_id)
            ->where('planned_date', $assignment->assignment_date)
            ->whereNotIn('status', [LessonPlan::STATUS_EXECUTED])
            ->first();

        if ($plan) {
            $plan->update([
                'proxy_teacher_id'         => $assignment->substitute_teacher_id,
                'substitute_assignment_id' => $assignment->id,
            ]);
            Log::info("[LessonCascade] Proxy #{$assignment->substitute_teacher_id} granted access to lesson plan #{$plan->id}");
        }
    }

    /**
     * Returns the next working day (Mon–Fri) starting from the given date.
     * Skips the given date itself and any weekend days.
     */
    private function nextSchoolDay(Carbon $from): Carbon
    {
        $next = $from->copy()->addDay();
        while ($next->isWeekend()) {
            $next->addDay();
        }
        return $next;
    }
}
