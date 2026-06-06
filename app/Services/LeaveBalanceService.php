<?php

namespace App\Services;

use App\Models\StaffLeaveApplication;
use App\Models\StaffLeaveCategory;
use Carbon\Carbon;

/**
 * LeaveBalanceService
 *
 * Computes an employee's leave balance per category for a given year,
 * and enforces quotas when a leave application is approved.
 *
 * Quota source: staff_leave_categories.days
 * Usage source: accepted StaffLeaveApplications within the year.
 */
class LeaveBalanceService
{
    /**
     * Balance for one employee + category in a year.
     *
     * @return array{quota:int, used:int, pending:int, remaining:int}
     */
    public function balanceFor(int $employeeId, int $categoryId, ?int $year = null): array
    {
        $year ??= now()->year;
        $start = Carbon::create($year, 1, 1)->startOfDay();
        $end   = Carbon::create($year, 12, 31)->endOfDay();

        $quota = (int) (StaffLeaveCategory::where('id', $categoryId)->value('days') ?? 0);

        $base = StaffLeaveApplication::where('employee_id', $employeeId)
            ->where('staff_leave_category_id', $categoryId)
            ->whereBetween('start_date', [$start, $end]);

        $used    = (int) (clone $base)->where('status', 'accepted')->sum('days');
        $pending = (int) (clone $base)->where('status', 'pending')->sum('days');

        return [
            'quota'     => $quota,
            'used'      => $used,
            'pending'   => $pending,
            'remaining' => max(0, $quota - $used),
        ];
    }

    /**
     * Would approving this application exceed the employee's quota?
     * Returns null if OK, or an explanatory message if it would exceed.
     */
    public function checkApproval(StaffLeaveApplication $leave): ?string
    {
        $bal = $this->balanceFor($leave->employee_id, $leave->staff_leave_category_id, Carbon::parse($leave->start_date)->year);

        if ($bal['quota'] <= 0) {
            return null; // no quota defined → unlimited
        }

        $afterApproval = $bal['used'] + (int) $leave->days;
        if ($afterApproval > $bal['quota']) {
            $over = $afterApproval - $bal['quota'];
            return "Approving exceeds the {$leave->category?->name} quota of {$bal['quota']} day(s). "
                . "Already used: {$bal['used']}, this request: {$leave->days} → over by {$over} day(s). "
                . 'Reduce the days or reject this application.';
        }

        return null;
    }
}
