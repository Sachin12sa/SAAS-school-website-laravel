<?php

namespace App\Services\AI\Insights;

use App\Models\ClassModel;
use App\Models\StudentFee;
use App\Models\User;

/**
 * Collects and summarises fee collection data for the AI insight prompt.
 *
 * Pulls outstanding, paid, and overdue fees from the current tenant's
 * student_fees table and returns a compact stats array that the
 * FeeInsightPrompt turns into a natural-language analysis.
 *
 * All queries are automatically tenant-scoped via HasTenantScope.
 */
class FeeInsightData
{
    /** Number of top defaulters to surface. */
    private const DEFAULTER_LIMIT = 10;

    /**
     * Build and return the stats array.
     *
     * @return array{
     *     total_assigned: int,
     *     total_collected: float,
     *     total_outstanding: float,
     *     collection_rate: float,
     *     overdue_count: int,
     *     overdue_amount: float,
     *     this_month_collected: float,
     *     last_month_collected: float,
     *     class_wise: array,
     *     top_defaulters: array,
     * }
     */
    public static function collect(): array
    {
        // ── Overall summary ────────────────────────────────────────────────
        $overall = StudentFee::where('is_delete', 0)
            ->selectRaw('
                COUNT(*)                                    AS total_assigned,
                SUM(final_amount)                           AS total_final,
                SUM(paid_amount)                            AS total_paid,
                SUM(CASE WHEN status IN ("paid","partial")
                         THEN paid_amount ELSE 0 END)       AS collected
            ')
            ->first();

        $totalFinal       = (float) ($overall->total_final        ?? 0);
        $totalPaid        = (float) ($overall->collected          ?? 0);
        $totalOutstanding = max(0.0, round($totalFinal - $totalPaid, 2));
        $collectionRate   = $totalFinal > 0
            ? round($totalPaid / $totalFinal * 100, 1)
            : 0.0;

        // ── Overdue fees (due_date passed, not fully paid) ─────────────────
        $overdue = StudentFee::where('is_delete', 0)
            ->where('due_date', '<', now()->toDateString())
            ->whereIn('status', ['pending', 'partial'])
            ->selectRaw('
                COUNT(*)                                    AS cnt,
                SUM(final_amount - COALESCE(paid_amount,0)) AS amount
            ')
            ->first();

        $overdueCount  = (int)   ($overdue->cnt    ?? 0);
        $overdueAmount = (float) ($overdue->amount ?? 0);

        // ── This month vs last month ───────────────────────────────────────
        $thisMonthStart = now()->startOfMonth()->toDateString();
        $lastMonthStart = now()->subMonth()->startOfMonth()->toDateString();
        $lastMonthEnd   = now()->subMonth()->endOfMonth()->toDateString();

        $thisMonth = StudentFee::where('is_delete', 0)
            ->where('payment_date', '>=', $thisMonthStart)
            ->sum('paid_amount');

        $lastMonth = StudentFee::where('is_delete', 0)
            ->whereBetween('payment_date', [$lastMonthStart, $lastMonthEnd])
            ->sum('paid_amount');

        // ── Class-wise summary ─────────────────────────────────────────────
        $classWiseRaw = StudentFee::where('is_delete', 0)
            ->selectRaw('
                class_id,
                SUM(final_amount)          AS total,
                SUM(paid_amount)           AS paid
            ')
            ->groupBy('class_id')
            ->get();

        $classIds   = $classWiseRaw->pluck('class_id')->unique()->filter()->values();
        $classNames = ClassModel::whereIn('id', $classIds)->pluck('name', 'id');

        $classWise = $classWiseRaw->map(function ($row) use ($classNames) {
            $total = (float) ($row->total ?? 0);
            $paid  = (float) ($row->paid  ?? 0);
            $rate  = $total > 0 ? round($paid / $total * 100, 1) : 0.0;
            return [
                'class'       => $classNames[$row->class_id] ?? "Class #{$row->class_id}",
                'total'       => round($total, 2),
                'paid'        => round($paid, 2),
                'outstanding' => round(max(0, $total - $paid), 2),
                'rate'        => $rate,
            ];
        })->sortBy('rate')->values()->toArray();

        // ── Top defaulters (oldest unpaid + highest amount) ────────────────
        $defaulterRaw = StudentFee::where('is_delete', 0)
            ->where('due_date', '<', now()->toDateString())
            ->whereIn('status', ['pending', 'partial'])
            ->selectRaw('
                student_id,
                MIN(due_date)                                   AS oldest_due,
                SUM(final_amount - COALESCE(paid_amount,0))     AS outstanding
            ')
            ->groupBy('student_id')
            ->orderByRaw('SUM(final_amount - COALESCE(paid_amount,0)) DESC')
            ->limit(self::DEFAULTER_LIMIT)
            ->get();

        $studentIds   = $defaulterRaw->pluck('student_id')->toArray();
        $studentNames = User::whereIn('id', $studentIds)->pluck('name', 'id');

        $topDefaulters = $defaulterRaw->map(fn ($r) => [
            'name'        => $studentNames[$r->student_id] ?? "Student #{$r->student_id}",
            'oldest_due'  => $r->oldest_due,
            'outstanding' => round((float) $r->outstanding, 2),
        ])->toArray();

        return [
            'total_assigned'      => (int) ($overall->total_assigned ?? 0),
            'total_collected'     => round($totalPaid, 2),
            'total_outstanding'   => $totalOutstanding,
            'collection_rate'     => $collectionRate,
            'overdue_count'       => $overdueCount,
            'overdue_amount'      => round($overdueAmount, 2),
            'this_month_collected'=> round((float) $thisMonth, 2),
            'last_month_collected'=> round((float) $lastMonth, 2),
            'class_wise'          => $classWise,
            'top_defaulters'      => $topDefaulters,
        ];
    }
}
