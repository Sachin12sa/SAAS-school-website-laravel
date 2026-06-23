<?php

use App\Helpers\NepaliCalendar;
use Illuminate\Support\Carbon;

if (! function_exists('bs_date')) {
    /**
     * Format a date in Bikram Sambat (Nepali calendar) for display.
     *
     * Accepts a Carbon, date string, or timestamp. Returns '—' for empty.
     * $fmt: 'Y-m-d' (default), 'd M Y', 'd M Y BS', 'd/m/Y', 'short', 'Y', 'm'.
     */
    function bs_date($date, string $fmt = 'Y-m-d'): string
    {
        // Routes through display() so School Settings → calendar_system
        // (bs / ad / both) flips date display app-wide.
        return NepaliCalendar::display($date, $fmt);
    }
}

if (! function_exists('bs_datetime')) {
    /** B.S. date + 12-hour time, e.g. "27 Ashadh 2081 03:14 PM". */
    function bs_datetime($date, string $fmt = 'd M Y'): string
    {
        if (! $date || $date === '0000-00-00 00:00:00') {
            return '—';
        }

        $carbon = ($date instanceof Carbon || $date instanceof \Carbon\Carbon)
            ? $date
            : Carbon::parse($date);

        return NepaliCalendar::display($carbon, $fmt).' '.$carbon->format('h:i A');
    }
}

if (! function_exists('money')) {
    /**
     * Format an amount using the school's configured currency symbol + position
     * (School Settings → Finance). Falls back to the legacy 'currency' setting,
     * then 'Rs'. Symbol position: 'before' (Rs 1,200.00) or 'after' (1,200.00 €).
     *
     * Reads from SiteSetting's request cache, so it's cheap to call in loops.
     */
    function money($amount, int $decimals = 2): string
    {
        $symbol = \App\Models\SiteSetting::get('currency_symbol')
            ?: \App\Models\SiteSetting::get('currency', 'Rs');
        $position = \App\Models\SiteSetting::get('currency_position', 'before') === 'after' ? 'after' : 'before';
        $number = number_format((float) $amount, $decimals);

        return $position === 'after' ? "{$number} {$symbol}" : "{$symbol} {$number}";
    }
}
