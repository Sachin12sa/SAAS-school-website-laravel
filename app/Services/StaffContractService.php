<?php

namespace App\Services;

use App\Models\PayrollAdjustment;
use App\Models\StaffAvailability;
use App\Models\StaffContract;
use App\Models\StaffDuty;
use App\Models\TeacherWorkloadAdjustment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class StaffContractService
{
    public function activeContract(int $staffId): ?StaffContract
    {
        return StaffContract::where('staff_id', $staffId)
            ->where('status', 'active')
            ->latest('contract_start_date')
            ->latest('id')
            ->first();
    }

    public function availabilityConflict(int $staffId, int $weekId, ?string $startTime = null, ?string $endTime = null): ?string
    {
        $contract = $this->activeContract($staffId);
        if (! $contract) {
            return null;
        }

        $availability = StaffAvailability::with('week')
            ->where('staff_id', $staffId)
            ->where('week_id', $weekId)
            ->first();

        $staffName = User::whereKey($staffId)->value('name') ?? 'Selected staff';

        // No availability row configured for this day = no restriction. We only
        // block when the admin has explicitly set availability for this teacher.
        if (! $availability) {
            return null;
        }

        $dayName = $availability->week?->name ?? 'this day';

        if (! $availability->is_available) {
            return "{$staffName} is marked unavailable on {$dayName} in Staff Availability. Change their availability or pick another teacher.";
        }

        if ($startTime && $availability->start_time && $startTime < substr($availability->start_time, 0, 5)) {
            return "{$staffName} is only available from ".substr($availability->start_time, 0, 5)." on {$dayName}, but this period starts at {$startTime}.";
        }

        if ($endTime && $availability->end_time && $endTime > substr($availability->end_time, 0, 5)) {
            return "{$staffName} is only available until ".substr($availability->end_time, 0, 5)." on {$dayName}, but this period ends at {$endTime}.";
        }

        return null;
    }

    public function availableStaffQuery(int $weekId, ?string $startTime = null, ?string $endTime = null)
    {
        return User::whereIn('user_type', [1, 2])
            ->where('is_delete', 0)
            ->where('status', 1)
            ->where(function ($query) use ($weekId, $startTime, $endTime) {
                $query->whereDoesntHave('activeStaffContract')
                    ->orWhereHas('staffAvailabilities', function ($availability) use ($weekId, $startTime, $endTime) {
                        $availability->where('week_id', $weekId)
                            ->where('is_available', true)
                            ->when($startTime, fn ($q) => $q->where(function ($time) use ($startTime) {
                                $time->whereNull('start_time')->orWhere('start_time', '<=', $startTime);
                            }))
                            ->when($endTime, fn ($q) => $q->where(function ($time) use ($endTime) {
                                $time->whereNull('end_time')->orWhere('end_time', '>=', $endTime);
                            }));
                    });
            });
    }

    public function generatePayrollAdjustments(CarbonInterface $from, CarbonInterface $to, ?int $staffId = null): Collection
    {
        $created = collect();

        $contracts = StaffContract::with('staff')
            ->where('status', 'active')
            ->when($staffId, fn ($q) => $q->where('staff_id', $staffId))
            ->get();

        foreach ($contracts as $contract) {
            $this->createDutyAdjustments($contract, $from, $to)->each(fn ($row) => $created->push($row));
            $this->createWorkloadAdjustments($contract, $from, $to)->each(fn ($row) => $created->push($row));
        }

        return $created;
    }

    private function createDutyAdjustments(StaffContract $contract, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return StaffDuty::where('staff_id', $contract->staff_id)
            ->whereIn('status', ['scheduled', 'completed'])
            ->whereBetween('duty_date', [$from->toDateString(), $to->toDateString()])
            ->where('payable_amount', '>', 0)
            ->get()
            ->map(function (StaffDuty $duty) use ($contract, $from, $to) {
                return PayrollAdjustment::firstOrCreate([
                    'staff_id' => $contract->staff_id,
                    'source' => 'duty',
                    'source_record_type' => StaffDuty::class,
                    'source_record_id' => $duty->id,
                ], [
                    'staff_contract_id' => $contract->id,
                    'type' => 'earning',
                    'title' => 'Duty: '.$duty->title,
                    'amount' => $duty->payable_amount,
                    'minutes' => $duty->weighted_minutes,
                    'period_start' => $from->toDateString(),
                    'period_end' => $to->toDateString(),
                    'status' => 'pending',
                    'approval_status' => 'pending',
                    'created_by' => auth()->id(),
                ]);
            });
    }

    private function createWorkloadAdjustments(StaffContract $contract, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return TeacherWorkloadAdjustment::where('teacher_id', $contract->staff_id)
            ->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])
            ->where('amount', '>', 0)
            ->get()
            ->map(function (TeacherWorkloadAdjustment $adjustment) use ($contract, $from, $to) {
                $isDeduction = $adjustment->type === 'leave_deduction';

                return PayrollAdjustment::firstOrCreate([
                    'staff_id' => $contract->staff_id,
                    'source' => $isDeduction ? 'leave' : 'substitution',
                    'source_record_type' => TeacherWorkloadAdjustment::class,
                    'source_record_id' => $adjustment->id,
                ], [
                    'staff_contract_id' => $contract->id,
                    'type' => $isDeduction ? 'deduction' : 'earning',
                    'title' => $isDeduction ? 'Timetable Leave Deduction' : 'Timetable Extra Classes',
                    'amount' => $adjustment->amount,
                    'minutes' => (int) round(((float) $adjustment->periods) * 45),
                    'period_start' => $from->toDateString(),
                    'period_end' => $to->toDateString(),
                    'status' => 'pending',
                    'approval_status' => 'pending',
                    'created_by' => auth()->id(),
                    'remarks' => $adjustment->remarks,
                ]);
            });
    }
}
