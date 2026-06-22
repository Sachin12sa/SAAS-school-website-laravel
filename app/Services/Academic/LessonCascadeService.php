<?php

namespace App\Services\Academic;

use App\Models\Academic\LessonPlan;
use App\Models\CalendarEvent;
use App\Models\SchoolOperatingDay;
use App\Models\SubstituteAssignment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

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
    /** Cached per request: operating weekday names + holiday date set. */
    private ?array $operatingDays = null;
    private ?array $holidaySet = null;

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
     * Next actual school day after the given date — respects the school's
     * configured operating weekdays (e.g. Sun–Fri in Nepal, Saturday off) AND
     * skips holidays from the school calendar. Falls back to "Sun–Fri" when no
     * operating-day config exists (NOT Carbon's Sat+Sun weekend).
     */
    private function nextSchoolDay(Carbon $from): Carbon
    {
        $next  = $from->copy()->addDay();
        $guard = 0;
        while (! $this->isSchoolDay($next) && $guard++ < 400) {
            $next->addDay();
        }
        return $next;
    }

    /** A day the school operates on and which isn't a holiday. */
    private function isSchoolDay(Carbon $day): bool
    {
        $dayName = strtolower($day->format('l')); // sunday … saturday
        return in_array($dayName, $this->operatingDays(), true)
            && ! isset($this->holidaySet()[$day->toDateString()]);
    }

    /** Lowercase operating weekday names for this school (cached). */
    private function operatingDays(): array
    {
        if ($this->operatingDays !== null) {
            return $this->operatingDays;
        }

        try {
            if (Schema::hasTable('school_operating_days')) {
                $active = SchoolOperatingDay::where('is_active', true)->with('week')->get()
                    ->map(fn ($d) => strtolower(trim((string) ($d->week->fullcalender_day ?? $d->week->name ?? ''))))
                    ->filter()->unique()->values()->all();
                if (! empty($active)) {
                    return $this->operatingDays = $active;
                }
            }
        } catch (\Throwable) {
            // fall through to default
        }

        // Default Nepal school week: Sunday–Friday (Saturday is the weekly off).
        return $this->operatingDays = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
    }

    /** Set of holiday dates (Y-m-d) from the school calendar (cached). */
    private function holidaySet(): array
    {
        if ($this->holidaySet !== null) {
            return $this->holidaySet;
        }

        $set = [];
        try {
            if (Schema::hasTable('calendar_events')) {
                foreach (CalendarEvent::where('category', 'holiday')->get(['start_date', 'end_date']) as $event) {
                    $start = Carbon::parse($event->start_date)->startOfDay();
                    $end   = $event->end_date ? Carbon::parse($event->end_date)->startOfDay() : $start->copy();
                    if ($end->lt($start)) {
                        $end = $start->copy();
                    }
                    if ($start->diffInDays($end) > 366) {
                        $end = $start->copy()->addDays(366);
                    }
                    for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                        $set[$d->toDateString()] = true;
                    }
                }
            }
        } catch (\Throwable) {
            // no calendar → no holidays to skip
        }

        return $this->holidaySet = $set;
    }
}
