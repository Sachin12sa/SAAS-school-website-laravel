<?php

namespace App\Helpers;

use Carbon\Carbon;

/**
 * NepaliCalendar — Bikram Sambat ↔ Gregorian (AD) Converter
 *
 * KEY RULE:
 *   - Database always stores AD dates (MySQL doesn't understand BS)
 *   - BS is ONLY used for display in the browser
 *   - When a user types a BS date, convert it to AD before saving
 *
 * DATA TABLE SOURCE:
 *   Extracted directly from nepali.datepicker.v5.0.6.min.js
 *   (sajanmaharjan.com.np) — the SAME library used by the frontend
 *   picker. Using the same table ensures PHP display always matches
 *   what the JS component shows/saves. The old table caused an 18-20
 *   day display offset because it diverged from the JS library data.
 *
 * Supported range: 2000 BS – 2099 BS  (1943 AD – 2042 AD)
 */
class NepaliCalendar
{
    // ── BS month-day table ────────────────────────────────────────
    // Each row = one BS year starting from 2000 BS
    // [0] = total days in year, [1..12] = days in each month
    // Source: nepali.datepicker.v5.0.6.min.js (sajanmaharjan)
    protected static array $data = [
        /* 2000 */ [365, 30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2001 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2002 */ [365, 31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2003 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2004 */ [365, 30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2005 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2006 */ [365, 31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2007 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2008 */ [365, 31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        /* 2009 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2010 */ [365, 31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2011 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2012 */ [365, 31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        /* 2013 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2014 */ [365, 31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2015 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2016 */ [365, 31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        /* 2017 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2018 */ [365, 31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2019 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2020 */ [365, 31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2021 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2022 */ [365, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        /* 2023 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2024 */ [365, 31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2025 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2026 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2027 */ [365, 30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2028 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2029 */ [365, 31, 31, 32, 31, 32, 30, 30, 29, 30, 29, 30, 30],
        /* 2030 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2031 */ [365, 30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2032 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2033 */ [365, 31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2034 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2035 */ [365, 30, 32, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        /* 2036 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2037 */ [365, 31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2038 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2039 */ [365, 31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        /* 2040 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2041 */ [365, 31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2042 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2043 */ [365, 31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        /* 2044 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2045 */ [365, 31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2046 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2047 */ [365, 31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2048 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2049 */ [365, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        /* 2050 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2051 */ [365, 31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2052 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2053 */ [365, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        /* 2054 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2055 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2056 */ [365, 31, 31, 32, 31, 32, 30, 30, 29, 30, 29, 30, 30],
        /* 2057 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2058 */ [365, 30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2059 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2060 */ [365, 31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2061 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2062 */ [365, 30, 32, 31, 32, 31, 31, 29, 30, 29, 30, 29, 31],
        /* 2063 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2064 */ [365, 31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2065 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2066 */ [365, 31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        /* 2067 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2068 */ [365, 31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2069 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2070 */ [365, 31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        /* 2071 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2072 */ [365, 31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2073 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        /* 2074 */ [365, 31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2075 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2076 */ [365, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        /* 2077 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2078 */ [365, 31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2079 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2080 */ [365, 31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        /* 2081 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        /* 2082 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2083 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        /* 2084 */ [365, 31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        /* 2085 */ [366, 31, 32, 31, 32, 30, 31, 30, 30, 29, 30, 30, 30],
        /* 2086 */ [365, 30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        /* 2087 */ [366, 31, 31, 32, 31, 31, 31, 30, 30, 29, 30, 30, 30],
        /* 2088 */ [365, 30, 31, 32, 32, 30, 31, 30, 30, 29, 30, 30, 30],
        /* 2089 */ [365, 30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        /* 2090 */ [365, 30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        /* 2091 */ [366, 31, 31, 32, 31, 31, 31, 30, 30, 29, 30, 30, 30],
        /* 2092 */ [365, 30, 31, 32, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        /* 2093 */ [365, 30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        /* 2094 */ [365, 31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        /* 2095 */ [366, 31, 31, 32, 31, 31, 31, 30, 29, 30, 30, 30, 30],
        /* 2096 */ [364, 30, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        /* 2097 */ [366, 31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        /* 2098 */ [365, 31, 31, 32, 31, 31, 31, 29, 30, 29, 30, 29, 31],
        /* 2099 */ [365, 31, 31, 32, 31, 31, 31, 30, 29, 29, 30, 30, 30],
    ];

    // Anchor: BS 2000 Baisakh 1 = AD 1943 April 14
    protected const AD_ANCHOR = '1943-04-14';
    protected const BS_ANCHOR = 2000;

    protected static array $months = [
        1  => 'Baisakh', 2  => 'Jestha',  3  => 'Ashadh',  4  => 'Shrawan',
        5  => 'Bhadra',  6  => 'Ashwin',  7  => 'Kartik',  8  => 'Mangsir',
        9  => 'Poush',   10 => 'Magh',    11 => 'Falgun',  12 => 'Chaitra',
    ];

    // ════════════════════════════════════════════════════════════════
    //  CORE: AD → BS
    // ════════════════════════════════════════════════════════════════

    public static function adToBs($date): array
    {
        if (!$date || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return ['year' => 0, 'month' => 0, 'day' => 0, 'month_name' => ''];
        }

        $clean = substr((string) $date, 0, 10);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean)) {
            return ['year' => 0, 'month' => 0, 'day' => 0, 'month_name' => ''];
        }

        $ad     = Carbon::parse($clean);
        $anchor = Carbon::parse(self::AD_ANCHOR);

        // Signed diff (Carbon::diffInDays is always unsigned, use timestamps)
        $diffDays = (int) round(($ad->timestamp - $anchor->timestamp) / 86400);

        if ($diffDays < 0 || $diffDays > 36524) {
            return ['year' => 0, 'month' => 0, 'day' => 0, 'month_name' => ''];
        }

        $bsYear  = self::BS_ANCHOR;
        $bsMonth = 1;
        $bsDay   = 1;
        $idx     = 0;
        $maxIdx  = count(self::$data) - 1;

        while ($diffDays > 0) {
            if ($idx > $maxIdx) {
                return ['year' => 0, 'month' => 0, 'day' => 0, 'month_name' => ''];
            }

            $daysInMonth = self::$data[$idx][$bsMonth];

            if ($diffDays < $daysInMonth) {
                $bsDay    = $diffDays + 1;
                $diffDays = 0;
            } else {
                $diffDays -= $daysInMonth;
                $bsMonth++;
                if ($bsMonth > 12) {
                    $bsMonth = 1;
                    $bsYear++;
                    $idx++;
                }
            }
        }

        return [
            'year'       => $bsYear,
            'month'      => $bsMonth,
            'day'        => $bsDay,
            'month_name' => self::$months[$bsMonth] ?? '',
        ];
    }

    // ════════════════════════════════════════════════════════════════
    //  CORE: BS → AD
    // ════════════════════════════════════════════════════════════════

    public static function bsToAd(int $y, int $m, int $d): Carbon
    {
        $totalDays = 0;
        $idx       = $y - self::BS_ANCHOR;

        for ($i = 0; $i < $idx; $i++) {
            $totalDays += self::$data[$i][0];
        }
        for ($mi = 1; $mi < $m; $mi++) {
            $totalDays += self::$data[$idx][$mi];
        }
        $totalDays += ($d - 1);

        return Carbon::parse(self::AD_ANCHOR)->addDays($totalDays);
    }

    public static function bsStringToAd(string $bs): Carbon
    {
        [$y, $m, $d] = array_map('intval', explode('-', $bs));
        return self::bsToAd($y, $m, $d);
    }

    // ════════════════════════════════════════════════════════════════
    //  DISPLAY HELPERS — use these in Blade views
    // ════════════════════════════════════════════════════════════════

    /**
     * Format AD date as BS string for display.
     * Formats: 'Y-m-d' | 'd M Y' | 'd M Y BS' | 'd/m/Y' | 'short' | 'Y' | 'm'
     */
    public static function format($date, string $fmt = 'Y-m-d'): string
    {
        if (!$date || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return '—';
        }

        $bs = self::adToBs($date);
        if ($bs['year'] === 0) return '—';

        $y  = $bs['year'];
        $m  = $bs['month'];
        $d  = $bs['day'];
        $mn = $bs['month_name'];

        return match ($fmt) {
            'Y-m-d'    => sprintf('%d-%02d-%02d', $y, $m, $d),
            'd M Y'    => "{$d} {$mn} {$y}",
            'd M Y BS' => "{$d} {$mn} {$y} B.S.",
            'F Y'      => "{$mn} {$y}",
            'M Y'      => substr($mn, 0, 3) . " {$y}",
            'd M'      => "{$d} {$mn}",
            'd/m/Y'    => sprintf('%d/%02d/%d', $d, $m, $y),
            'short'    => $d . ' ' . substr($mn, 0, 3) . ' ' . $y,
            'Y'        => (string) $y,
            'm'        => sprintf('%02d', $m),
            default    => sprintf('%d-%02d-%02d', $y, $m, $d),
        };
    }

    /**
     * School Settings → System → calendar_system: which calendar to DISPLAY in.
     * 'bs' (default) Bikram Sambat, 'ad' Gregorian, 'both' B.S. with A.D. in
     * parentheses. Fails safe to 'bs' (current behaviour) off tenant context.
     */
    public static function displaySystem(): string
    {
        try {
            $s = (string) \App\Models\SiteSetting::get('calendar_system', 'bs');
        } catch (\Throwable) {
            $s = 'bs';
        }

        return in_array($s, ['ad', 'bs', 'both'], true) ? $s : 'bs';
    }

    /**
     * System-aware display entry point — bs_date()/bs_datetime()/@bsDate route
     * through this so one setting flips dates app-wide. format() stays the pure
     * B.S. formatter.
     */
    public static function display($date, string $fmt = 'Y-m-d'): string
    {
        if (!$date || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return '—';
        }

        return match (self::displaySystem()) {
            'ad'   => self::formatAd($date, $fmt),
            'both' => self::format($date, $fmt) . ' (' . self::formatAd($date, $fmt) . ')',
            default => self::format($date, $fmt),
        };
    }

    /**
     * Format the underlying Gregorian (A.D.) date, mirroring format()'s tokens
     * so 'ad'/'both' display modes stay visually consistent with B.S. output.
     */
    public static function formatAd($date, string $fmt = 'Y-m-d'): string
    {
        if (!$date || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return '—';
        }

        try {
            $c = ($date instanceof Carbon) ? $date : Carbon::parse($date);
        } catch (\Throwable) {
            return '—';
        }

        return match ($fmt) {
            'Y-m-d'    => $c->format('Y-m-d'),
            'd M Y'    => $c->format('j M Y'),
            'd M Y BS' => $c->format('j M Y') . ' A.D.',
            'F Y'      => $c->format('F Y'),
            'M Y'      => $c->format('M Y'),
            'd M'      => $c->format('j M'),
            'd/m/Y'    => $c->format('j/n/Y'),
            'short'    => $c->format('j M Y'),
            'Y'        => $c->format('Y'),
            'm'        => $c->format('m'),
            default    => $c->format('Y-m-d'),
        };
    }

    /** Today's date in BS */
    public static function today(): array
    {
        return self::adToBs(now());
    }

    /** Current BS year (e.g. 2082) */
    public static function currentYear(): int
    {
        return self::today()['year'];
    }

    /** Days in a given BS month */
    public static function daysInMonth(int $y, int $m): int
    {
        return self::$data[$y - self::BS_ANCHOR][$m] ?? 30;
    }

    /** All month names */
    public static function monthNames(): array
    {
        return self::$months;
    }

    /** Start of a BS year as AD Carbon (for DB queries) */
    public static function startOfBsYear(int $y): Carbon
    {
        return self::bsToAd($y, 1, 1);
    }

    /** End of a BS year as AD Carbon (for DB queries) */
    public static function endOfBsYear(int $y): Carbon
    {
        $idx = $y - self::BS_ANCHOR;
        return self::bsToAd($y, 12, self::$data[$idx][12]);
    }
}