<?php

namespace App\Services\Attendance;

use App\Models\SiteSetting;
use Carbon\Carbon;

/**
 * Single source of truth for the School Settings → Attendance options
 * (attendance_cutoff_time, attendance_late_threshold_min,
 * attendance_notify_parents, attendance_notify_channel).
 *
 * Every read is tenant-scoped via SiteSetting and fails safe to the
 * "do nothing" default, so this never throws outside tenant context (e.g. a
 * queued notification before tenancy is restored).
 */
class AttendancePolicy
{
    public const PRESENT = 1;
    public const LATE    = 3;

    /**
     * The school-day cutoff as a Carbon time, anchored to $onDate's date so it
     * can be compared against a check-in timestamp. Null when unconfigured —
     * callers then treat every check-in as on-time.
     */
    public function cutoffTime(?Carbon $onDate = null): ?Carbon
    {
        $raw = (string) $this->get('attendance_cutoff_time', '');
        if (! preg_match('/^(\d{1,2}):(\d{2})$/', trim($raw), $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $min  = (int) $m[2];
        if ($hour > 23 || $min > 59) {
            return null;
        }

        return ($onDate ? $onDate->copy() : Carbon::now())->setTime($hour, $min, 0);
    }

    /** Grace minutes after the cutoff before a check-in counts as Late (0–120). */
    public function graceMinutes(): int
    {
        return max(0, min(120, (int) $this->get('attendance_late_threshold_min', 0)));
    }

    /**
     * Present vs Late for a given check-in time, per the school's cutoff + grace.
     * Returns Present when no cutoff is configured.
     */
    public function statusForCheckIn(Carbon $checkIn): int
    {
        $cutoff = $this->cutoffTime($checkIn);
        if (! $cutoff) {
            return self::PRESENT;
        }

        $deadline = $cutoff->copy()->addMinutes($this->graceMinutes());

        return $checkIn->lessThanOrEqualTo($deadline) ? self::PRESENT : self::LATE;
    }

    /** Whether the family should be notified when a student is marked absent. */
    public function notifyParentsOnAbsence(): bool
    {
        return $this->get('attendance_notify_parents', 'false') === 'true';
    }

    /**
     * External messaging channels for absence alerts, derived from
     * attendance_notify_channel. In-app bell + push are always sent when
     * notifications are on; this only governs mail / SMS.
     *
     * @return array<int,string>  subset of ['mail', 'sms']
     */
    public function externalChannels(): array
    {
        return match ((string) $this->get('attendance_notify_channel', 'none')) {
            'email' => ['mail'],
            'sms'   => ['sms'],
            'both'  => ['mail', 'sms'],
            default => [],
        };
    }

    /**
     * Human-readable cutoff summary for the marking screen, or null when no
     * cutoff is configured (so the view can hide the hint entirely).
     *
     * @return array{cutoff:string, grace:int, late_after:string}|null
     */
    public function cutoffSummary(): ?array
    {
        $cutoff = $this->cutoffTime();
        if (! $cutoff) {
            return null;
        }

        $grace = $this->graceMinutes();

        return [
            'cutoff'     => $cutoff->format('g:i A'),
            'grace'      => $grace,
            'late_after' => $cutoff->copy()->addMinutes($grace)->format('g:i A'),
        ];
    }

    private function get(string $key, mixed $default = null): mixed
    {
        try {
            return SiteSetting::get($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }
}
