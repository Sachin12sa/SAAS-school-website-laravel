<?php

namespace App\Services\AI\Insights;

use App\Models\ClassModel;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\TeacherAttendanceModel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Aggregates school-wide health data for the AI Insights Hub.
 *
 * Unlike the individual insight collectors (AttendanceInsightData, etc.)
 * this one accepts a $days parameter so the hub can show Today / Week /
 * Month / 6 Months / Year views using the same logic.
 *
 * All queries are automatically tenant-scoped via HasTenantScope.
 */
class SchoolHealthData
{
    public static function collect(int $days = 30): array
    {
        $today = now()->toDateString();
        $from  = now()->subDays($days)->toDateString();

        // ── School basics ──────────────────────────────────────────────────
        $totalStudents  = User::where('user_type', 3)->count();
        $totalTeachers  = User::where('user_type', 2)->count();
        $totalStaff     = User::whereIn('user_type', [5, 6])->count();
        $totalClasses   = ClassModel::count();

        // ── Student attendance ─────────────────────────────────────────────
        $attTotals = StudentAttendanceModel::whereBetween('attendance_date', [$from, $today])
            ->selectRaw('
                COUNT(*)                    AS total,
                SUM(attendance_type = 1)    AS present,
                SUM(attendance_type = 2)    AS absent,
                SUM(attendance_type = 3)    AS late,
                COUNT(DISTINCT student_id)  AS unique_students
            ')
            ->first();

        $attTotal   = (int) ($attTotals->total           ?? 0);
        $attPresent = (int) ($attTotals->present         ?? 0);
        $attAbsent  = (int) ($attTotals->absent          ?? 0);
        $attLate    = (int) ($attTotals->late            ?? 0);
        $attUnique  = (int) ($attTotals->unique_students ?? 0);
        $attRate    = $attTotal > 0 ? round(($attPresent + $attLate) / $attTotal * 100, 1) : 0.0;

        // Top absent students
        $absentStudents = StudentAttendanceModel::whereBetween('attendance_date', [$from, $today])
            ->where('attendance_type', 2)
            ->selectRaw('student_id, COUNT(*) AS cnt')
            ->groupBy('student_id')
            ->orderByDesc('cnt')
            ->limit(5)
            ->get();

        $absentIds   = $absentStudents->pluck('student_id')->toArray();
        $absentNames = User::whereIn('id', $absentIds)->pluck('name', 'id');
        $topAbsent   = $absentStudents->map(fn ($r) => [
            'name' => $absentNames[$r->student_id] ?? "Student #{$r->student_id}",
            'days' => (int) $r->cnt,
        ])->toArray();

        // ── Teacher attendance ─────────────────────────────────────────────
        $teacherAttRate = null;
        try {
            $taTotals = TeacherAttendanceModel::whereBetween('attendance_date', [$from, $today])
                ->selectRaw('COUNT(*) AS total, SUM(attendance_type = 1) AS present')
                ->first();
            $taTotal    = (int) ($taTotals->total   ?? 0);
            $taPresent  = (int) ($taTotals->present ?? 0);
            $teacherAttRate = $taTotal > 0 ? round($taPresent / $taTotal * 100, 1) : null;
        } catch (\Throwable) {}

        // ── Fee collection ─────────────────────────────────────────────────
        $feeData = StudentFee::where('is_delete', 0)
            ->selectRaw('
                COUNT(*)                                    AS total_fees,
                COALESCE(SUM(final_amount), 0)             AS total_amount,
                COALESCE(SUM(paid_amount), 0)              AS collected,
                COALESCE(SUM(CASE WHEN status="paid" OR status="partial"
                    THEN paid_amount ELSE 0 END), 0)        AS verified_collected
            ')
            ->first();

        $feeTotal     = (float) ($feeData->total_amount       ?? 0);
        $feeCollected = (float) ($feeData->verified_collected ?? 0);
        $feeRate      = $feeTotal > 0 ? round($feeCollected / $feeTotal * 100, 1) : 0.0;

        $feeOverdue = StudentFee::where('is_delete', 0)
            ->where('due_date', '<', $today)
            ->whereIn('status', ['pending', 'partial'])
            ->selectRaw('COUNT(*) AS cnt, SUM(final_amount - COALESCE(paid_amount,0)) AS amount')
            ->first();

        $overdueCount  = (int)   ($feeOverdue->cnt    ?? 0);
        $overdueAmount = (float) ($feeOverdue->amount ?? 0);

        // Period-specific fee collection (within the window)
        $periodFeeCollected = StudentFee::where('is_delete', 0)
            ->where('payment_date', '>=', $from)
            ->sum('paid_amount');

        // ── Exam / academic data (basic) ───────────────────────────────────
        $examData = [];
        try {
            // Try to get recent exam result stats if the table exists.
            // Raw DB::table() bypasses HasTenantScope — must scope by tenant
            // explicitly, else this averages EVERY school's marks together.
            $examStats = DB::table('student_results')
                ->where('tenant_id', tenant('id'))
                ->whereBetween('created_at', [$from . ' 00:00:00', $today . ' 23:59:59'])
                ->selectRaw('
                    COUNT(*) AS total,
                    AVG(obtained_marks) AS avg_marks,
                    MAX(obtained_marks) AS max_marks,
                    MIN(obtained_marks) AS min_marks
                ')
                ->first();

            if ($examStats && $examStats->total > 0) {
                $examData = [
                    'total_entries'  => (int)   $examStats->total,
                    'avg_percentage' => round((float) $examStats->avg_marks, 1),
                    'highest'        => round((float) $examStats->max_marks, 1),
                    'lowest'         => round((float) $examStats->min_marks, 1),
                ];
            }
        } catch (\Throwable) {}

        // ── Module usage (AI calls within period) ─────────────────────────
        $aiCalls = 0;
        try {
            $aiCalls = DB::table('ai_usage_logs')
                ->where('tenant_id', tenant('id'))
                ->where('status', 'success')
                ->whereBetween('created_at', [$from . ' 00:00:00', $today . ' 23:59:59'])
                ->count();
        } catch (\Throwable) {}

        // ── Recent notices ─────────────────────────────────────────────────
        $recentNotices = 0;
        try {
            $recentNotices = DB::table('notice_boards')
                ->where('tenant_id', tenant('id'))
                ->whereBetween('created_at', [$from . ' 00:00:00', $today . ' 23:59:59'])
                ->count();
        } catch (\Throwable) {}

        return [
            'period_days'         => $days,
            'from'                => $from,
            'to'                  => $today,

            // School size
            'total_students'      => $totalStudents,
            'total_teachers'      => $totalTeachers,
            'total_staff'         => $totalStaff,
            'total_classes'       => $totalClasses,

            // Attendance
            'att_total_records'   => $attTotal,
            'att_unique_students' => $attUnique,
            'att_present'         => $attPresent,
            'att_absent'          => $attAbsent,
            'att_late'            => $attLate,
            'att_rate'            => $attRate,
            'att_top_absent'      => $topAbsent,
            'teacher_att_rate'    => $teacherAttRate,

            // Fees
            'fee_total_assigned'  => round($feeTotal, 2),
            'fee_collected'       => round($feeCollected, 2),
            'fee_rate'            => $feeRate,
            'fee_overdue_count'   => $overdueCount,
            'fee_overdue_amount'  => round($overdueAmount, 2),
            'fee_period_collected'=> round((float) $periodFeeCollected, 2),

            // Academics
            'exam_data'           => $examData,

            // Activity
            'ai_calls_period'     => $aiCalls,
            'notices_period'      => $recentNotices,
        ];
    }
}
