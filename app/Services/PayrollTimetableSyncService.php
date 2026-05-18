<?php

namespace App\Services;

use App\Models\AssignClassTeacherModel;
use App\Models\ClassSubjectTimetableModel;
use App\Models\PayrollAdjustment;
use App\Models\StaffSalaryAssignment;
use App\Models\TeacherAttendanceModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PayrollTimetableSyncService
{
    // ══════════════════════════════════════════════════════════════════
    // SUBSTITUTION SYNC
    // ══════════════════════════════════════════════════════════════════

    /**
     * Find timetable slots where a substitute teacher covered a period
     * and create pending earning adjustments for them.
     *
     * Requires timetable records to have a substituted_by field.
     * If your timetable model doesn't track substitutions yet, this
     * will produce zero records until that field is added.
     */
    public function syncSubstitutions(string $period): int
    {
        [$year, $month] = explode('-', $period);
        $created = 0;

        $substitutions = ClassSubjectTimetableModel::whereNotNull('substituted_by')
            ->whereYear('substitution_date', $year)
            ->whereMonth('substitution_date', $month)
            ->get();

        foreach ($substitutions as $slot) {
            $already = PayrollAdjustment::where('staff_id', $slot->substituted_by)
                ->where('source', 'substitution')
                ->where('source_record_type', ClassSubjectTimetableModel::class)
                ->where('source_record_id', $slot->id)
                ->exists();

            if ($already) {
                continue;
            }

            $rate = $this->getSubstitutionRate($slot->substituted_by);

            PayrollAdjustment::create([
                'staff_id' => $slot->substituted_by,
                'type' => 'earning',
                'title' => 'Substitution — ' . Carbon::parse($slot->substitution_date)->format('d M'),
                'amount' => $rate,
                'source' => 'substitution',
                'source_record_type' => ClassSubjectTimetableModel::class,
                'source_record_id' => $slot->id,
                'period_start' => Carbon::parse($slot->substitution_date)->toDateString(),
                'period_end' => Carbon::parse($slot->substitution_date)->toDateString(),
                'status' => 'pending',
                'approval_status' => 'pending',
                'created_by' => null,
            ]);

            $created++;
        }

        return $created;
    }

    // ══════════════════════════════════════════════════════════════════
    // WORKLOAD DISCREPANCY REPORT
    // ══════════════════════════════════════════════════════════════════

    /**
     * Return an array of discrepancies where a teacher's scheduled periods
     * differ from their actual attendance records for a given month.
     *
     * Format: [['employee_id', 'name', 'scheduled', 'attended', 'diff']]
     */
    public function getWorkloadDiscrepancies(string $period): array
    {
        [$year, $month] = explode('-', $period);
        $discrepancies  = [];

        $teachers = User::where('user_type', 2)->where('status', 1)->get();

        foreach ($teachers as $teacher) {
            $scheduled = $this->countScheduledPeriods($teacher->id, (int) $year, (int) $month);
            $attended  = TeacherAttendanceModel::where('teacher_id', $teacher->id)
                ->whereYear('attendance_date', $year)
                ->whereMonth('attendance_date', $month)
                ->whereIn('attendance_type', [1, 3]) // Present + Late
                ->count();

            if ($scheduled !== $attended) {
                $discrepancies[] = [
                    'employee_id' => $teacher->id,
                    'name'        => $teacher->name,
                    'scheduled'   => $scheduled,
                    'attended'    => $attended,
                    'diff'        => $attended - $scheduled,
                ];
            }
        }

        return $discrepancies;
    }

    // ══════════════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════════════

    private function getSubstitutionRate(int $employeeId): float
    {
        $assignment = StaffSalaryAssignment::where('employee_id', $employeeId)
            ->where('status', true)
            ->with('template')
            ->first();

        return $assignment && $assignment->template
            ? (float) $assignment->template->overtime_rate
            : 0.0;
    }

    private function countScheduledPeriods(int $teacherId, int $year, int $month): int
    {
        // Count unique timetable slots for the teacher across weeks in this month
        $weeksInMonth = 4;
        $slotsPerWeek = ClassSubjectTimetableModel::where('teacher_id', $teacherId)
            ->where('is_break', false)
            ->whereNull('deleted_at')
            ->count();

        return $slotsPerWeek * $weeksInMonth;
    }
}
