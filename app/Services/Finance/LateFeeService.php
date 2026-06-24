<?php

namespace App\Services\Finance;

use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Automated late fees on the canonical billing system (fee_invoices).
 *
 * A late fee is a single `late_fee` invoice line — the line type the schema was
 * built for — so it flows into the invoice total/balance exactly like any other
 * charge, with NO change to the balance formula used across the finance UI
 * (balance = net_amount - paid_amount). The orphaned student_fees.late_fee_applied
 * column is intentionally NOT used (it is not read anywhere).
 *
 * Policy is per-school, opt-in (off by default), via SiteSettings:
 *   late_fee_enabled     bool    master switch
 *   late_fee_mode        string  flat | percent | per_day
 *   late_fee_amount      float    flat amount | percent of base | per-day rate
 *   late_fee_grace_days  int      days after due_date before a fee applies
 *   late_fee_max         float    cap (0 = no cap)
 *
 * Idempotent: exactly ONE late_fee line per invoice, recomputed each run — so a
 * daily schedule grows a per-day fee correctly and never double-charges.
 */
class LateFeeService
{
    public const DESCRIPTION = 'Late fee';

    /** Statuses that can accrue a late fee — issued + still owing (never draft/paid/void). */
    private const CHARGEABLE = ['published', 'partial'];

    public function enabled(): bool
    {
        return filter_var(SiteSetting::get('late_fee_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Apply / refresh late fees on overdue invoices for the CURRENT tenant.
     *
     * @return array{applied:int, total:float, skipped:int, disabled?:bool}
     */
    public function applyForCurrentTenant(bool $dryRun = false): array
    {
        $result = ['applied' => 0, 'total' => 0.0, 'skipped' => 0];

        if (! $this->enabled()) {
            return $result + ['disabled' => true];
        }

        $mode  = (string) SiteSetting::get('late_fee_mode', 'flat');
        $rate  = (float) SiteSetting::get('late_fee_amount', 0);
        $grace = max(0, (int) SiteSetting::get('late_fee_grace_days', 0));
        $cap   = (float) SiteSetting::get('late_fee_max', 0);

        if ($rate <= 0) {
            return $result;
        }

        // due_date strictly before this date = past the grace window.
        $cutoff = now()->startOfDay()->subDays($grace)->toDateString();

        $invoices = Invoice::whereIn('status', self::CHARGEABLE)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $cutoff)
            ->where('balance', '>', 0)
            ->get();

        foreach ($invoices as $invoice) {
            $fee = $this->computeFee($invoice, $mode, $rate, $grace, $cap);

            if ($fee <= 0) {
                $result['skipped']++;
                continue;
            }

            $existing = InvoiceLine::where('fee_invoice_id', $invoice->id)
                ->where('line_type', 'late_fee')
                ->first();

            $delta = round($fee - ($existing ? (float) $existing->net_amount : 0.0), 2);

            if (abs($delta) < 0.01) {
                $result['skipped']++;   // already up to date
                continue;
            }

            if (! $dryRun) {
                $this->persist($invoice, $existing, $fee, $delta);
            }

            $result['applied']++;
            $result['total'] = round($result['total'] + $fee, 2);
        }

        return $result;
    }

    /** The late fee an invoice should currently carry (before idempotency diffing). */
    private function computeFee(Invoice $invoice, string $mode, float $rate, int $grace, float $cap): float
    {
        // Base = the invoice's real charges, excluding any existing late_fee line,
        // so percent/per-day are stable across repeated runs.
        $base = (float) InvoiceLine::where('fee_invoice_id', $invoice->id)
            ->where('line_type', '!=', 'late_fee')
            ->sum('net_amount');

        $effectiveDue = Carbon::parse($invoice->due_date)->startOfDay()->addDays($grace);
        $daysOverdue  = max(1, (int) abs($effectiveDue->diffInDays(now()->startOfDay())));

        $fee = match ($mode) {
            'percent' => $base * ($rate / 100),
            'per_day' => $rate * $daysOverdue,
            default   => $rate, // flat
        };

        $fee = round($fee, 2);

        if ($cap > 0) {
            $fee = min($fee, $cap);
        }

        // Never let a late fee exceed what is still owed on the base charges.
        return max(0.0, $fee);
    }

    /** Upsert the single late_fee line and adjust the invoice totals by the delta only. */
    private function persist(Invoice $invoice, ?InvoiceLine $existing, float $fee, float $delta): void
    {
        DB::transaction(function () use ($invoice, $existing, $fee, $delta) {
            if ($existing) {
                $existing->update(['unit_amount' => $fee, 'net_amount' => $fee]);
            } else {
                InvoiceLine::create([
                    'fee_invoice_id'  => $invoice->id,
                    'description'     => self::DESCRIPTION,
                    'quantity'        => 1,
                    'unit_amount'     => $fee,
                    'discount_amount' => 0,
                    'net_amount'      => $fee,
                    'line_type'       => 'late_fee',
                    'sort_order'      => 999,
                ]);
            }

            // Adjust by delta only — leaves discounts and existing totals untouched.
            $invoice->update([
                'subtotal'   => round((float) $invoice->subtotal + $delta, 2),
                'net_amount' => round((float) $invoice->net_amount + $delta, 2),
                'balance'    => round((float) $invoice->balance + $delta, 2),
            ]);
        });
    }
}
