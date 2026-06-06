<?php

namespace App\Services\AI\Insights;

use App\Models\ClassModel;
use App\Models\StudentAttendanceModel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Collects and summarises student attendance data for the AI insight prompt.
 *
 * Pulls the last 30 days of attendance from the current tenant's
 * student_attendances table and returns a compact stats array that the
 * AttendanceInsightPrompt turns into a natural-language analysis.
 *
 * All queries are automatically tenant-scoped via HasTenantScope.
 */
class AttendanceInsightData
{
    /** Number of days to look back. */
    private const DAYS = 30;

    /** How many at-risk students to surface. */
    private const AT_RISK_LIMIT = 10;

    /**
     * Build and return the stats array.
     *
     * @return array{
     *     period_days: int,
     *     from: string,
     *     to: string,
     *     total_students: int,
     *     total_records: int,
     *     present: int,
     *     absent: int,
     *     late: int,
     *     half_day: int,
     *     overall_rate: float,
     *     class_wise: array,
     *     at_risk: array,
     *     day_of_week: array,
     * }
     */
    public static function collect(): array
    {
        $to   = now()->toDateString();
        $from = now()->subDays(self::DAYS)->toDateString();

        // ── Overall counts ─────────────────────────────────────────────────
        $totals = StudentAttendanceModel::whereBetween('attendance_date', [$from, $to])
            ->selectRaw('
                COUNT(*)                                          AS total,
                SUM(attendance_type = 1)                         AS present,
                SUM(attendance_type = 2)                         AS absent,
                SUM(attendance_type = 3)                         AS late,
                SUM(attendance_type = 4)                         AS half_day,
                COUNT(DISTINCT student_id)                       AS unique_students
            ')
            ->first();

        $total      = (int) ($totals->total        ?? 0);
        $present    = (int) ($totals->present      ?? 0);
        $absent     = (int) ($totals->absent       ?? 0);
        $late       = (int) ($totals->late         ?? 0);
        $halfDay    = (int) ($totals->half_day     ?? 0);
        $uniqueStud = (int) ($totals->unique_students ?? 0);

        $overallRate = $total > 0
            ? round(($present + $late + $halfDay) / $total * 100, 1)
            : 0.0;

        // ── Class-wise rates ───────────────────────────────────────────────
        $classWiseRaw = StudentAttendanceModel::whereBetween('attendance_date', [$from, $to])
            ->selectRaw('
                class_id,
                COUNT(*)                     AS total,
                SUM(attendance_type = 1)     AS present,
                SUM(attendance_type = 2)     AS absent
            ')
            ->groupBy('class_id')
            ->get();

        // Resolve class names in one query
        $classIds   = $classWiseRaw->pluck('class_id')->unique()->filter()->values();
        $classNames = ClassModel::whereIn('id', $classIds)
            ->pluck('name', 'id');

        $classWise = $classWiseRaw->map(function ($row) use ($classNames) {
            $t    = (int) $row->total;
            $p    = (int) $row->present;
            $rate = $t > 0 ? round($p / $t * 100, 1) : 0.0;
            return [
                'class'   => $classNames[$row->class_id] ?? "Class #{$row->class_id}",
                'total'   => $t,
                'present' => $p,
                'absent'  => (int) $row->absent,
                'rate'    => $rate,
            ];
        })->sortBy('rate')->values()->toArray();

        // ── At-risk students (most absences) ───────────────────────────────
        $atRiskRaw = StudentAttendanceModel::whereBetween('attendance_date', [$from, $to])
            ->where('attendance_type', 2) // absent
            ->selectRaw('student_id, COUNT(*) AS absent_days')
            ->groupBy('student_id')
            ->orderByDesc('absent_days')
            ->limit(self::AT_RISK_LIMIT)
            ->get();

        $studentIds   = $atRiskRaw->pluck('student_id')->toArray();
        $studentNames = User::whereIn('id', $studentIds)->pluck('name', 'id');

        $atRisk = $atRiskRaw->map(fn ($r) => [
            'name'        => $studentNames[$r->student_id] ?? "Student #{$r->student_id}",
            'absent_days' => (int) $r->absent_days,
        ])->toArray();

        // ── Day-of-week absence pattern ────────────────────────────────────
        $dowRaw = StudentAttendanceModel::whereBetween('attendance_date', [$from, $to])
            ->where('attendance_type', 2)
            ->selectRaw('DAYOFWEEK(attendance_date) AS dow, COUNT(*) AS cnt')
            ->groupBy('dow')
            ->get()
            ->keyBy('dow');

        $dowLabels = [1 => 'Sun', 2 => 'Mon', 3 => 'Tue', 4 => 'Wed', 5 => 'Thu', 6 => 'Fri', 7 => 'Sat'];
        $dayOfWeek = [];
        foreach ($dowLabels as $num => $label) {
            $dayOfWeek[$label] = (int) ($dowRaw[$num]->cnt ?? 0);
        }

        return [
            'has_data'       => $total > 0,
            'period_days'    => self::DAYS,
            'from'           => $from,
            'to'             => $to,
            'total_students' => $uniqueStud,
            'total_records'  => $total,
            'present'        => $present,
            'absent'         => $absent,
            'late'           => $late,
            'half_day'       => $halfDay,
            'overall_rate'   => $overallRate,
            'class_wise'     => $classWise,
            'at_risk'        => $atRisk,
            'day_of_week'    => $dayOfWeek,
        ];
    }
}
