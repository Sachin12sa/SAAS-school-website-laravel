<?php

namespace App\Services\Admission;

use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Generates a new student's initial password per School Settings → Admission →
 * admission_default_password (dob / mobile / random / custom). Used when an
 * admin leaves the password blank at admission. Every scheme falls back to a
 * strong random password when its source value is missing, so this never
 * returns an empty/blank password. Students are always forced to change it on
 * first login (must_change_password), so the weaker schemes are safe as a
 * one-time temporary password.
 */
class AdmissionPassword
{
    /** The configured scheme, validated; 'random' when unset/invalid. */
    public function scheme(): string
    {
        try {
            $s = (string) SiteSetting::get('admission_default_password', 'random');
        } catch (\Throwable) {
            $s = 'random';
        }

        return in_array($s, ['dob', 'mobile', 'random', 'custom'], true) ? $s : 'random';
    }

    public function generate(?string $dob = null, ?string $mobile = null): string
    {
        return match ($this->scheme()) {
            'dob'    => $this->fromDob($dob),
            'mobile' => $this->fromMobile($mobile),
            'custom' => $this->custom(),
            default  => $this->random(),
        };
    }

    private function fromDob(?string $dob): string
    {
        if ($dob) {
            try {
                return Carbon::parse($dob)->format('dmY'); // e.g. 09052010
            } catch (\Throwable) {
                // unparseable — fall through to random
            }
        }

        return $this->random();
    }

    private function fromMobile(?string $mobile): string
    {
        $digits = preg_replace('/\D/', '', (string) $mobile);

        return strlen($digits) >= 6 ? $digits : $this->random();
    }

    private function custom(): string
    {
        try {
            $c = trim((string) SiteSetting::get('admission_custom_password', ''));
        } catch (\Throwable) {
            $c = '';
        }

        return $c !== '' ? $c : $this->random();
    }

    private function random(): string
    {
        return Str::password(10, letters: true, numbers: true, symbols: false, spaces: false);
    }
}
