<?php

namespace App\Services\AI\Proactive;

use Illuminate\Support\Facades\DB;

/**
 * When a school has several overdue fee records, propose posting a fee-reminder
 * notice (via post_notice, which still needs admin approval before publishing).
 */
class OverdueFeesNoticeRule implements ProactiveRule
{
    /** Only propose once at least this many fees are overdue. */
    private const THRESHOLD = 5;

    public function key(): string
    {
        return 'overdue_fees_notice';
    }

    public function evaluate(): ?array
    {
        $today = now()->toDateString();

        // Raw query — scope by tenant explicitly (DB::table bypasses HasTenantScope).
        $overdue = DB::table('student_fees')
            ->where('tenant_id', tenant('id'))
            ->where('is_delete', 0)
            ->whereIn('status', ['pending', 'partial'])
            ->where('due_date', '<', $today)
            ->count();

        if ($overdue < self::THRESHOLD) {
            return null;
        }

        return [
            'tool' => 'post_notice',
            'args' => [
                'title'   => 'Fee Payment Reminder',
                'message' => "Our records show {$overdue} fee payment(s) are now overdue. "
                           . 'Guardians are kindly requested to clear any outstanding dues at the earliest. '
                           . 'Please contact the school office if you have already paid.',
            ],
            'summary' => "Post a fee-reminder notice — {$overdue} overdue payment(s).",
        ];
    }
}
