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
    public static function generateAdmissionNumber($tenantId)
    {
        $currentYear = NepaliCalendar::currentYear();

        $lastStudent = User::where('user_type', 3)
            ->where('tenant_id', $tenantId)
            ->where('admission_number', 'like', "ADM-$currentYear-%")
            ->latest('id')
            ->first();

        $nextId = 1;

        if ($lastStudent) {
            $parts  = explode('-', $lastStudent->admission_number);
            $nextId = (int) end($parts) + 1;
        }

        return 'ADM-' . $currentYear . '-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
    }
}