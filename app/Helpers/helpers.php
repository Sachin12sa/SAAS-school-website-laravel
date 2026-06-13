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
        return NepaliCalendar::format($date, $fmt);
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

        return NepaliCalendar::format($carbon, $fmt).' '.$carbon->format('h:i A');
    }
}
