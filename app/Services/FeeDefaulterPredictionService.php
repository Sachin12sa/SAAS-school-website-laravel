<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fee Defaulter Prediction — pure SQL analysis, no AI.
 *
 * Scans payment history for each student with an upcoming fee due within
 * 14 days and assigns a risk level:
 *
 *  high    → 2+ previous late payments AND fee due ≤ 14 days
 *  medium  → 1 previous late payment AND fee due ≤ 14 days
 *  low     → no late history BUT upcoming fee > NPR 5,000 AND due ≤ 14 days
 *  none    → paid on time / no upcoming fees
 *
 * "Late" = payment_date > due_date on a previously paid fee.
 *
 * Called by FeeController::index() and passed to the fee management view
 * as $defaulterProfiles. No new route needed.
 */
class FeeDefaulterPredictionService
{
    private const UPCOMING_WINDOW_DAYS = 14;    // days ahead to scan for upcoming fees
    private const HIGH_AMOUNT_THRESHOLD = 5000; // NPR — triggers 'low' risk even with clean history

    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Return all students who have an upcoming fee within 14 days,
     * sorted by risk level (high → medium → low).
     *
     * Each item contains:
     *   student_id, student_name, class_name, risk_level,
     *   upcoming_due_date, upcoming_amount, late_payment_count, reason_text
     *
     * @return Collection<int, array>
     */
    public function getRiskProfiles(): Collection
    {
        $upcomingCutoff = now()->addDays(self::UPCOMING_WINDOW_DAYS)->toDateString();
        $today          = now()->toDateString();

        // Find students with upcoming unpaid fees
        $upcomingFees = DB::table('student_fees as sf')
            ->join('users as u', 'u.id', '=', 'sf.student_id')
            ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
            ->where('sf.is_delete', 0)
            ->where('sf.status', '!=', 'paid')
            ->whereNotNull('sf.due_date')
            ->where('sf.due_date', '>=', $today)
            ->where('sf.due_date', '<=', $upcomingCutoff)
            ->where('u.user_type', 3)
            ->where('u.is_delete', 0)
            ->select(
                'u.id as student_id',
                DB::raw("CONCAT(u.name, ' ', COALESCE(u.last_name,'')) as student_name"),
                DB::raw("COALESCE(c.name, '—') as class_name"),
                DB::raw('MIN(sf.due_date) as upcoming_due_date'),
                DB::raw('SUM(GREATEST(0, sf.final_amount - COALESCE(sf.paid_amount,0))) as upcoming_amount'),
            )
            ->groupBy('u.id', 'u.name', 'u.last_name', 'c.name')
            ->get();

        if ($upcomingFees->isEmpty()) {
            return collect();
        }

        // Calculate late payment count for each student
        $studentIds = $upcomingFees->pluck('student_id')->toArray();

        $latePaymentCounts = DB::table('student_fees')
            ->whereIn('student_id', $studentIds)
            ->where('is_delete', 0)
            ->where('status', 'paid')
            ->whereColumn('payment_date', '>', 'due_date')
            ->whereNotNull('payment_date')
            ->whereNotNull('due_date')
            ->groupBy('student_id')
            ->select('student_id', DB::raw('COUNT(*) as late_count'))
            ->pluck('late_count', 'student_id');

        $profiles = $upcomingFees->map(function ($row) use ($latePaymentCounts) {
            $lateCount = (int) ($latePaymentCounts[$row->student_id] ?? 0);
            $amount    = (float) $row->upcoming_amount;
            $dueDate   = $row->upcoming_due_date;
            $daysLeft  = now()->diffInDays($dueDate, false);

            [$risk, $reason] = $this->classify($lateCount, $amount, $daysLeft);

            return [
                'student_id'          => $row->student_id,
                'student_name'        => trim($row->student_name),
                'class_name'          => $row->class_name,
                'risk_level'          => $risk,
                'upcoming_due_date'   => $dueDate,
                'upcoming_amount'     => $amount,
                'late_payment_count'  => $lateCount,
                'reason_text'         => $reason,
                'days_until_due'      => max(0, (int) $daysLeft),
            ];
        });

        // Sort: high → medium → low
        $order = ['high' => 0, 'medium' => 1, 'low' => 2];

        return $profiles
            ->filter(fn ($p) => $p['risk_level'] !== 'none')
            ->sortBy(fn ($p) => $order[$p['risk_level']] ?? 99)
            ->values();
    }

    /**
     * Compute the risk level for one student (public for individual checks).
     *
     * @return string  'high'|'medium'|'low'|'none'
     */
    public function calculateRisk(int $studentId): string
    {
        $upcoming = DB::table('student_fees')
            ->where('student_id', $studentId)
            ->where('is_delete', 0)
            ->where('status', '!=', 'paid')
            ->whereNotNull('due_date')
            ->where('due_date', '>=', now()->toDateString())
            ->where('due_date', '<=', now()->addDays(self::UPCOMING_WINDOW_DAYS)->toDateString())
            ->exists();

        if (! $upcoming) {
            return 'none';
        }

        $lateCount = DB::table('student_fees')
            ->where('student_id', $studentId)
            ->where('is_delete', 0)
            ->where('status', 'paid')
            ->whereColumn('payment_date', '>', 'due_date')
            ->whereNotNull('payment_date')
            ->count();

        $upcomingAmount = (float) DB::table('student_fees')
            ->where('student_id', $studentId)
            ->where('is_delete', 0)
            ->where('status', '!=', 'paid')
            ->whereNotNull('due_date')
            ->where('due_date', '>=', now()->toDateString())
            ->where('due_date', '<=', now()->addDays(self::UPCOMING_WINDOW_DAYS)->toDateString())
            ->sum(DB::raw('GREATEST(0, final_amount - COALESCE(paid_amount, 0))'));

        $daysLeft = now()->diffInDays(
            DB::table('student_fees')
                ->where('student_id', $studentId)
                ->where('status', '!=', 'paid')
                ->min('due_date'),
            false
        );

        [$risk] = $this->classify($lateCount, $upcomingAmount, (int) $daysLeft);

        return $risk;
    }

    // ── Private ───────────────────────────────────────────────────────────────

    /**
     * Classify a student's risk based on late count, amount, and days to due.
     *
     * @return array{string, string}  [risk_level, reason_text]
     */
    private function classify(int $lateCount, float $amount, int $daysLeft): array
    {
        if ($lateCount >= 2) {
            return ['high', "{$lateCount} previous late payments — likely to delay again"];
        }

        if ($lateCount === 1) {
            return ['medium', '1 previous late payment — moderate risk of delay'];
        }

        if ($amount > self::HIGH_AMOUNT_THRESHOLD) {
            return ['low', 'Large upcoming amount (NPR ' . number_format($amount, 0) . ') — watch closely'];
        }

        return ['none', 'No risk indicators'];
    }
}
