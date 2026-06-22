<?php

namespace App\Helpers;

use App\Models\User;
use App\Models\AcademicSessionModel;

class AdmissionNumber
{
    public static function prepareStudentData($user)
    {
        // Only applies to students
        if ($user->user_type != 3) {
            return $user;
        }

        // ── 1. Auto-assign current session ──
        if (empty($user->session_id)) {
            $currentSession   = AcademicSessionModel::getCurrent();
            $user->session_id = $currentSession?->id;
        }

        // ── 2. Admission Number (Tenant-based) ──
        if (empty($user->admission_number)) {
            $user->admission_number = self::generateAdmissionNumber(tenant('id'));
        }

        return $user;
    }

    // 🔥 SAME FILE function
    /**
     * Generate the next admission number from the school's configured format
     * (School Settings → Admission). Tokens:
     *   {YEAR}   → current B.S. year      {YYYY} → AD year     {YY} → 2-digit AD year
     *   {SEQ}    → running sequence (3 digits)   {SEQ:n} → n-digit sequence
     * Default 'ADM-{YEAR}-{SEQ}' — unchanged behaviour for schools that never set one.
     */
    public static function generateAdmissionNumber($tenantId)
    {
        $format = trim((string) \App\Models\SiteSetting::get('admission_number_format', '')) ?: 'ADM-{YEAR}-{SEQ}';

        // Resolve year tokens.
        $resolved = strtr($format, [
            '{YEAR}' => (string) NepaliCalendar::currentYear(),
            '{YYYY}' => date('Y'),
            '{YY}'   => date('y'),
        ]);

        // Sequence width from {SEQ} / {SEQ:n}; ensure a SEQ token exists.
        $seqWidth = 3;
        if (preg_match('/\{SEQ(?::(\d+))?\}/', $resolved, $m)) {
            $seqWidth = isset($m[1]) ? max(1, (int) $m[1]) : 3;
        } else {
            $resolved .= '{SEQ}';
        }

        [$prefix, $suffix] = array_pad(preg_split('/\{SEQ(?::\d+)?\}/', $resolved, 2), 2, '');

        // Highest existing sequence for this prefix/suffix (tenant-scoped).
        $max = 0;
        $candidates = User::where('user_type', 3)
            ->where('tenant_id', $tenantId)
            ->where('admission_number', 'like', addcslashes($prefix, '%_\\') . '%')
            ->pluck('admission_number');

        foreach ($candidates as $num) {
            $num = (string) $num;
            if (! str_starts_with($num, $prefix) || ($suffix !== '' && ! str_ends_with($num, $suffix))) {
                continue;
            }
            $mid = substr($num, strlen($prefix), strlen($num) - strlen($prefix) - strlen($suffix));
            if (is_numeric($mid)) {
                $max = max($max, (int) $mid);
            }
        }

        return $prefix . str_pad((string) ($max + 1), $seqWidth, '0', STR_PAD_LEFT) . $suffix;
    }
}