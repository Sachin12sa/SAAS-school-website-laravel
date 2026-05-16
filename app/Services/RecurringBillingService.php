<?php

namespace App\Services;

use App\Models\BusAllotment;
use App\Models\FeeType;
use App\Models\HostelAllotment;
use App\Models\HostelFeeCollection;
use App\Models\RecurringBillingRun;
use App\Models\RecurringBillingSchedule;
use App\Models\StudentFee;
use App\Models\TransportFeeCollection;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RecurringBillingService
{
    public function createHostelSchedule(HostelAllotment $allotment, array $options = []): ?RecurringBillingSchedule
    {
        $allotment->loadMissing(['room', 'hostel', 'student']);
        $amount = (float) ($options['amount'] ?? $allotment->room?->monthly_fee ?? 0);

        if ($amount <= 0) {
            return null;
        }

        $schedule = $this->upsertStudentSchedule([
            'module' => 'hostel',
            'title' => 'Hostel Fee - '.($allotment->hostel?->name ?? 'Hostel'),
            'billable_id' => $allotment->student_id,
            'fee_type_id' => $this->feeType('Hostel Fee', $amount, $options['frequency'] ?? 'monthly')->id,
            'amount' => $amount,
            'frequency' => $options['frequency'] ?? 'monthly',
            'start_date' => $options['start_date'] ?? $allotment->allotted_at ?? now()->toDateString(),
            'due_day' => (int) ($options['due_day'] ?? 1),
            'source_type' => HostelAllotment::class,
            'source_id' => $allotment->id,
            'metadata' => [
                'hostel_id' => $allotment->hostel_id,
                'hostel_room_id' => $allotment->hostel_room_id,
            ],
        ]);

        if (($options['generate_now'] ?? true) === true) {
            $this->generateScheduleForPeriod($schedule, Carbon::parse($schedule->start_date)->startOfMonth());
        }

        return $schedule;
    }

    public function createTransportSchedule(BusAllotment $allotment, array $options = []): ?RecurringBillingSchedule
    {
        $allotment->loadMissing(['route', 'bus', 'student']);
        $amount = (float) ($options['amount'] ?? $allotment->route?->monthly_fee ?? 0);

        if ($amount <= 0) {
            return null;
        }

        $schedule = $this->upsertStudentSchedule([
            'module' => 'transport',
            'title' => 'Transport Fee - '.($allotment->route?->route_name ?? 'Bus Route'),
            'billable_id' => $allotment->student_id,
            'fee_type_id' => $this->feeType('Transport Fee', $amount, $options['frequency'] ?? 'monthly')->id,
            'amount' => $amount,
            'frequency' => $options['frequency'] ?? 'monthly',
            'start_date' => $options['start_date'] ?? now()->toDateString(),
            'due_day' => (int) ($options['due_day'] ?? 1),
            'source_type' => BusAllotment::class,
            'source_id' => $allotment->id,
            'metadata' => [
                'bus_id' => $allotment->bus_id,
                'bus_route_id' => $allotment->bus_route_id,
                'bus_stop_id' => $allotment->bus_stop_id,
            ],
        ]);

        if (($options['generate_now'] ?? true) === true) {
            $this->generateScheduleForPeriod($schedule, Carbon::parse($schedule->start_date)->startOfMonth());
        }

        return $schedule;
    }

    public function generateDue(?Carbon $today = null): int
    {
        $today ??= today();
        $created = 0;

        RecurringBillingSchedule::where('status', 'active')
            ->where('billable_type', 'student')
            ->whereDate('next_run_date', '<=', $today->toDateString())
            ->orderBy('next_run_date')
            ->chunkById(100, function ($schedules) use (&$created) {
                foreach ($schedules as $schedule) {
                    $period = Carbon::parse($schedule->next_run_date)->startOfMonth();
                    $created += $this->generateScheduleForPeriod($schedule, $period) ? 1 : 0;
                    $schedule->update(['next_run_date' => $this->nextRunDate($period, $schedule->frequency)->toDateString()]);
                }
            });

        return $created;
    }

    public function generateScheduleForPeriod(RecurringBillingSchedule $schedule, Carbon $period): ?StudentFee
    {
        return DB::transaction(function () use ($schedule, $period) {
            $period = $period->copy()->startOfMonth();
            $dueDate = $period->copy()->day(min((int) $schedule->due_day, $period->daysInMonth));

            $run = RecurringBillingRun::firstOrCreate(
                [
                    'recurring_billing_schedule_id' => $schedule->id,
                    'billing_period' => $period->toDateString(),
                ],
                [
                    'due_date' => $dueDate->toDateString(),
                    'status' => 'generated',
                ]
            );

            if ($run->student_fee_id) {
                return StudentFee::find($run->student_fee_id);
            }

            $student = User::find($schedule->billable_id);
            if (! $student) {
                $run->update(['status' => 'failed', 'message' => 'Student not found.']);
                return null;
            }

            $exists = StudentFee::where('recurring_billing_schedule_id', $schedule->id)
                ->where('billing_period', $period->toDateString())
                ->where('is_delete', 0)
                ->first();

            if ($exists) {
                $run->update(['student_fee_id' => $exists->id, 'status' => 'skipped', 'message' => 'Fee already exists.']);
                return $exists;
            }

            $fee = StudentFee::create([
                'student_id' => $student->id,
                'class_id' => $student->class_id ?: 0,
                'fee_type_id' => $schedule->fee_type_id,
                'recurring_billing_schedule_id' => $schedule->id,
                'source_type' => $schedule->source_type,
                'source_id' => $schedule->source_id,
                'billing_period' => $period->toDateString(),
                'amount' => $schedule->amount,
                'final_amount' => $schedule->amount,
                'due_date' => $dueDate->toDateString(),
                'paid_amount' => 0,
                'status' => 'pending',
                'remarks' => $schedule->title,
                'created_by' => $schedule->created_by,
            ]);

            $this->syncServiceCollection($schedule, $fee, $period);
            $run->update(['student_fee_id' => $fee->id, 'status' => 'generated', 'message' => null]);

            return $fee;
        });
    }

    private function upsertStudentSchedule(array $data): RecurringBillingSchedule
    {
        $start = Carbon::parse($data['start_date'])->startOfDay();

        return RecurringBillingSchedule::updateOrCreate(
            [
                'module' => $data['module'],
                'billable_type' => 'student',
                'billable_id' => $data['billable_id'],
                'source_type' => $data['source_type'],
                'source_id' => $data['source_id'],
            ],
            [
                'title' => $data['title'],
                'fee_type_id' => $data['fee_type_id'],
                'amount' => $data['amount'],
                'frequency' => $data['frequency'],
                'start_date' => $start->toDateString(),
                'due_day' => max(1, min(28, (int) $data['due_day'])),
                'next_run_date' => $this->nextRunDate($start->copy()->startOfMonth(), $data['frequency'])->toDateString(),
                'status' => 'active',
                'metadata' => $data['metadata'] ?? [],
                'created_by' => Auth::id(),
            ]
        );
    }

    private function syncServiceCollection(RecurringBillingSchedule $schedule, StudentFee $fee, Carbon $period): void
    {
        if ($schedule->source_type === HostelAllotment::class) {
            $allotment = HostelAllotment::with('room')->find($schedule->source_id);
            if (! $allotment) {
                return;
            }

            HostelFeeCollection::updateOrCreate(
                ['student_id' => $fee->student_id, 'billing_month' => $period->toDateString()],
                [
                    'hostel_id' => $allotment->hostel_id,
                    'hostel_allotment_id' => $allotment->id,
                    'student_fee_id' => $fee->id,
                    'recurring_billing_schedule_id' => $schedule->id,
                    'amount' => $fee->final_amount,
                    'paid_amount' => $fee->paid_amount,
                    'status' => $fee->status,
                ]
            );
        }

        if ($schedule->source_type === BusAllotment::class) {
            $allotment = BusAllotment::find($schedule->source_id);
            if (! $allotment) {
                return;
            }

            TransportFeeCollection::updateOrCreate(
                [
                    'student_id' => $fee->student_id,
                    'billing_month' => $period->toDateString(),
                    'bus_route_id' => $allotment->bus_route_id,
                ],
                [
                    'bus_id' => $allotment->bus_id,
                    'bus_allotment_id' => $allotment->id,
                    'student_fee_id' => $fee->id,
                    'recurring_billing_schedule_id' => $schedule->id,
                    'amount' => $fee->final_amount,
                    'paid_amount' => $fee->paid_amount,
                    'status' => $fee->status,
                ]
            );
        }
    }

    private function feeType(string $name, float $amount, string $frequency): FeeType
    {
        return FeeType::firstOrCreate(
            ['name' => $name, 'is_delete' => 0],
            [
                'amount' => $amount,
                'frequency' => $frequency,
                'description' => 'Auto-created for recurring '.$name.' billing.',
                'status' => 1,
                'created_by' => Auth::id(),
            ]
        );
    }

    private function nextRunDate(Carbon $period, string $frequency): Carbon
    {
        return match ($frequency) {
            'quarterly' => $period->copy()->addMonthsNoOverflow(3),
            'yearly' => $period->copy()->addYearNoOverflow(),
            'one_time' => $period->copy()->addYearsNoOverflow(100),
            default => $period->copy()->addMonthNoOverflow(),
        };
    }
}
