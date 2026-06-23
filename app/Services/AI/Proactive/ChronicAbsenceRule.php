<?php

namespace App\Services\AI\Proactive;

use Illuminate\Support\Facades\DB;

/**
 * When several students have been frequently absent recently, propose an
 * attendance follow-up notice (via post_notice — still needs admin approval).
 */
class ChronicAbsenceRule implements ProactiveRule
{
    /** A student is "frequently absent" with at least this many absences… */
    private const ABSENCE_DAYS = 3;
    /** …within this look-back window. */
    private const WINDOW_DAYS = 14;
    /** Only propose once at least this many students qualify. */
    private const STUDENT_THRESHOLD = 3;

    public function key(): string
    {
        return 'chronic_absence_notice';
    }

    public function evaluate(): ?array
    {
        $since = now()->subDays(self::WINDOW_DAYS)->toDateString();

        // Raw query — scope by tenant explicitly (DB::table bypasses HasTenantScope).
        $count = DB::table('student_attendances')
            ->where('tenant_id', tenant('id'))
            ->where('attendance_type', 2) // absent
            ->where('attendance_date', '>=', $since)
            ->groupBy('student_id')
            ->havingRaw('COUNT(*) >= ?', [self::ABSENCE_DAYS])
            ->get(['student_id'])
            ->count();

        if ($count < self::STUDENT_THRESHOLD) {
            return null;
        }

        $minDays = self::ABSENCE_DAYS;
        $weeks   = (int) (self::WINDOW_DAYS / 7);

        return [
            'tool' => 'post_notice',
            'args' => [
                'title'   => 'Attendance Follow-up',
                'message' => "{$count} student(s) have missed {$minDays} or more days in the last {$weeks} weeks. "
                           . 'Class teachers are requested to follow up with their guardians and update any approved leave.',
            ],
            'summary' => "Post an attendance follow-up notice — {$count} student(s) frequently absent.",
        ];
    }
}
