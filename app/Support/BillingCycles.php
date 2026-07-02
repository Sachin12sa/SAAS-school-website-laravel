<?php

namespace App\Support;

use App\Models\LandingSection;
use App\Models\Plan;

/**
 * Billing cycles (Monthly / Quarterly / Yearly) for SaaS subscriptions.
 *
 * The super admin configures which cycles are offered and their discounts on
 * the landing page's pricing section (Super Admin → Landing Page → pricing).
 * This helper is the single server-side source of truth for that config and
 * for the charge math — the landing page JS mirrors the same rounding
 * (per-month = round(base × (1 − discount%)), total = per-month × months).
 */
class BillingCycles
{
    /** Months are intrinsic to the cycle name — never dependent on settings. */
    public const MONTHS = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12];

    /**
     * Cycles currently offered: key => ['label', 'months', 'discount'].
     * Monthly is always available; quarterly/yearly appear only when the
     * master toggle + the cycle's own toggle are on.
     */
    public static function enabled(): array
    {
        $cycles = ['monthly' => ['label' => 'Monthly', 'months' => 1, 'discount' => 0.0]];

        $settings = LandingSection::where('type', 'pricing')->first()?->settings ?? [];
        if (! empty($settings['billing_cycles_enabled'])) {
            if (! empty($settings['quarterly_enabled'])) {
                $cycles['quarterly'] = ['label' => 'Quarterly', 'months' => 3, 'discount' => (float) ($settings['quarterly_discount'] ?? 0)];
            }
            if (! empty($settings['yearly_enabled'])) {
                $cycles['yearly'] = ['label' => 'Yearly', 'months' => 12, 'discount' => (float) ($settings['yearly_discount'] ?? 0)];
            }
        }

        return $cycles;
    }

    /** Coerce arbitrary input to a cycle that is offered right now. */
    public static function resolve(?string $cycle): string
    {
        $cycle = strtolower(trim((string) $cycle));

        return array_key_exists($cycle, self::enabled()) ? $cycle : 'monthly';
    }

    /**
     * Months for a cycle name — safe even if the cycle has since been
     * disabled in settings (a paid quarterly must still get 3 months).
     */
    public static function months(?string $cycle): int
    {
        return self::MONTHS[strtolower(trim((string) $cycle))] ?? 1;
    }

    /**
     * Charge breakdown for a plan on a cycle.
     *
     * @return array{cycle: string, label: string, months: int, discount: float, per_month: int, total: int}
     */
    public static function charge(Plan $plan, string $cycle): array
    {
        $def = self::enabled()[$cycle] ?? ['label' => 'Monthly', 'months' => 1, 'discount' => 0.0];
        $perMonth = (int) round((float) $plan->price * (1 - $def['discount'] / 100));

        return [
            'cycle'     => $cycle,
            'label'     => $def['label'],
            'months'    => $def['months'],
            'discount'  => $def['discount'],
            'per_month' => $perMonth,
            'total'     => $perMonth * $def['months'],
        ];
    }
}
