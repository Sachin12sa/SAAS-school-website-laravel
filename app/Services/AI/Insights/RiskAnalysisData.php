<?php

namespace App\Services\AI\Insights;

use App\Models\ClassModel;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\TeacherAttendanceModel;
use App\Models\User;

/**
 * Collects cross-module risk signals for the AI Risk Analysis feature (Max plan).
 *
 * Combines:
 *   - Student dropout risk  (high absenteeism in last 14 days)
 *   - Fee default risk       (overdue fees > 30 days unpaid)
 *   - Staff absence signals  (employees with high absences this month)
 *
 * Returns a compact stats array fed to RiskAnalysisPrompt.
 */
class RiskAnalysisData
{
    private const ATTENDANCE_DAYS       = 14;   // look-back window for absences
    private const ABSENCE_RISK_THRESHOLD = 4;   // ≥ N absences in window → at-risk
    private const FEE_OVERDUE_DAYS      = 30;   // days past due date → high-risk
    private const STUDENT_LIMIT        = 15;
    private const STAFF_LIMIT          = 10;

    public static function collect(): array
    {
        $today     = now()->toDateString();
        $attFrom   = now()->subDays(self::ATTENDANCE_DAYS)->toDateString();
        $feeRiskDate = now()->subDays(self::FEE_OVERDUE_DAYS)->toDateString();

        // ── 1. Student dropout risk (repeated absences) ────────────────────
        $absentRaw = StudentAttendanceModel::whereBetween('attendance_date', [$attFrom, $today])
            ->where('attendance_type', 2) // absent
            ->selectRaw('student_id, COUNT(*) AS absent_count')
            ->groupBy('student_id')
            ->having('absent_count', '>=', self::ABSENCE_RISK_THRESHOLD)
            ->orderByDesc('absent_count')
            ->limit(self::STUDENT_LIMIT)
            ->get();

        $studentIds   = $absentRaw->pluck('student_id')->toArray();
        $studentNames = User::whereIn('id', $studentIds)->pluck('name', 'id');

        // Resolve class for each at-risk student
        $latestClass = StudentAttendanceModel::whereIn('student_id', $studentIds)
            ->selectRaw('student_id, class_id')
            ->orderByDesc('attendance_date')
            ->get()
            ->unique('student_id')
            ->keyBy('student_id');

        $classIds   = $latestClass->pluck('class_id')->unique()->filter()->values();
        $classNames = ClassModel::whereIn('id', $classIds)->pluck('name', 'id');

        $dropoutRisk = $absentRaw->map(fn ($r) => [
            'name'         => $studentNames[$r->student_id]   ?? "Student #{$r->student_id}",
            'class'        => $classNames[$latestClass[$r->student_id]?->class_id ?? 0] ?? 'Unknown',
            'absent_count' => (int) $r->absent_count,
            'window_days'  => self::ATTENDANCE_DAYS,
        ])->values()->toArray();

        // ── 2. Fee default risk (long-overdue) ─────────────────────────────
        $feeRaw = StudentFee::where('is_delete', 0)
            ->where('due_date', '<=', $feeRiskDate)
            ->whereIn('status', ['pending', 'partial'])
            ->selectRaw('
                student_id,
                COUNT(*)                                    AS overdue_count,
                SUM(final_amount - COALESCE(paid_amount,0)) AS outstanding,
                MIN(due_date)                               AS oldest_due
            ')
            ->groupBy('student_id')
            ->orderByRaw('SUM(final_amount - COALESCE(paid_amount,0)) DESC')
            ->limit(self::STUDENT_LIMIT)
            ->get();

        $feeStudentIds   = $feeRaw->pluck('student_id')->toArray();
        $feeStudentNames = User::whereIn('id', $feeStudentIds)->pluck('name', 'id');

        $feeRisk = $feeRaw->map(fn ($r) => [
            'name'          => $feeStudentNames[$r->student_id] ?? "Student #{$r->student_id}",
            'overdue_count' => (int)   $r->overdue_count,
            'outstanding'   => round((float) $r->outstanding, 2),
            'oldest_due'    => $r->oldest_due,
        ])->values()->toArray();

        // ── 3. Staff absence signals (this month) ──────────────────────────
        $monthStart  = now()->startOfMonth()->toDateString();
        $staffAbsent = [];

        if (class_exists(TeacherAttendanceModel::class)) {
            // Actual columns: teacher_id, attendance_date, attendance_type (2 = absent)
            $staffRaw = TeacherAttendanceModel::whereBetween('attendance_date', [$monthStart, $today])
                ->where('attendance_type', 2)   // 2 = absent (same convention as student attendance)
                ->selectRaw('teacher_id, COUNT(*) AS absent_days')
                ->groupBy('teacher_id')
                ->orderByDesc('absent_days')
                ->limit(self::STAFF_LIMIT)
                ->get();

            $staffIds   = $staffRaw->pluck('teacher_id')->toArray();
            $staffNames = User::whereIn('id', $staffIds)->pluck('name', 'id');

            $staffAbsent = $staffRaw->map(fn ($r) => [
                'name'        => $staffNames[$r->teacher_id] ?? "Teacher #{$r->teacher_id}",
                'absent_days' => (int) $r->absent_days,
            ])->values()->toArray();
        }

        // ── Summary counts ──────────────────────────────────────────────────
        $totalOverdueStudents = StudentFee::where('is_delete', 0)
            ->where('due_date', '<', $today)
            ->whereIn('status', ['pending', 'partial'])
            ->distinct('student_id')->count('student_id');

        $totalOverdueAmount = StudentFee::where('is_delete', 0)
            ->where('due_date', '<', $today)
            ->whereIn('status', ['pending', 'partial'])
            ->selectRaw('SUM(final_amount - COALESCE(paid_amount,0)) AS total')
            ->value('total') ?? 0;

        return [
            'analysis_date'         => $today,
            'dropout_risk'          => $dropoutRisk,
            'dropout_risk_count'    => count($dropoutRisk),
            'absence_threshold'     => self::ABSENCE_RISK_THRESHOLD,
            'attendance_window'     => self::ATTENDANCE_DAYS,
            'fee_risk'              => $feeRisk,
            'fee_risk_count'        => count($feeRisk),
            'total_overdue_students'=> $totalOverdueStudents,
            'total_overdue_amount'  => round((float) $totalOverdueAmount, 2),
            'staff_absence'         => $staffAbsent,
        ];
    }
}
