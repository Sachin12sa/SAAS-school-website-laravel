<?php

namespace App\Services;

use App\Models\ClassModel;
use App\Models\FeeGroup;
use App\Models\FeeGroupItem;
use App\Models\FeePayment;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\OfficeVoucherHead;
use App\Models\FeeType;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FeeService
{
    // ══════════════════════════════════════════════════════════════════
    // FEE TYPE
    // ══════════════════════════════════════════════════════════════════

    public function createFeeType(array $data): FeeType
    {
        return FeeType::create([
            'name'        => $data['name'],
            'amount'      => $data['amount'],
            'frequency'   => $data['frequency'],
            'description' => $data['description'] ?? null,
            'status'      => $data['status'] ?? 1,
            'created_by'  => Auth::id(),
        ]);
    }

    public function updateFeeType(FeeType $ft, array $data): FeeType
    {
        $ft->update([
            'name'        => $data['name'],
            'amount'      => $data['amount'],
            'frequency'   => $data['frequency'],
            'description' => $data['description'] ?? null,
            'status'      => $data['status'] ?? 1,
        ]);
        return $ft;
    }

    public function deleteFeeType(FeeType $ft): void
    {
        $ft->update(['is_delete' => 1, 'status' => 0]);
    }

    // ══════════════════════════════════════════════════════════════════
    // FEE GROUP
    // ══════════════════════════════════════════════════════════════════

    public function createFeeGroup(array $data): FeeGroup
    {
        return DB::transaction(function () use ($data) {
            $group = FeeGroup::create([
                'name'        => $data['name'],
                'description' => $data['description'] ?? null,
                'status'      => $data['status'] ?? 1,
                'created_by'  => Auth::id(),
            ]);
            $this->syncGroupItems($group, $data['items'] ?? []);
            return $group;
        });
    }

    public function updateFeeGroup(FeeGroup $group, array $data): FeeGroup
    {
        return DB::transaction(function () use ($group, $data) {
            $group->update([
                'name'        => $data['name'],
                'description' => $data['description'] ?? null,
                'status'      => $data['status'] ?? 1,
            ]);
            $group->items()->delete();
            $this->syncGroupItems($group, $data['items'] ?? []);
            return $group;
        });
    }

    private function syncGroupItems(FeeGroup $group, array $items): void
    {
        foreach ($items as $item) {
            if (empty($item['fee_type_id'])) {
                continue;
            }
            $ft = FeeType::find($item['fee_type_id']);
            FeeGroupItem::create([
                'fee_group_id' => $group->id,
                'fee_type_id'  => $item['fee_type_id'],
                'amount'       => $item['amount'] ?? ($ft?->amount ?? 0),
                'due_date'     => $item['due_date'] ?? null,
            ]);
        }
    }

    public function deleteFeeGroup(FeeGroup $group): void
    {
        $group->update(['is_delete' => 1, 'status' => 0]);
    }

    // ══════════════════════════════════════════════════════════════════
    // ASSIGN FEES TO STUDENTS
    // ══════════════════════════════════════════════════════════════════

    /**
     * Assign a single fee type to one or many students.
     * Called from FeeController::store().
     */
    public function assignFees(array $data): int
    {
        $studentIds = $data['student_ids'] ?? [];
        if (empty($studentIds)) {
            return 0;
        }

        $gross    = (float) $data['amount'];
        $discType = $data['discount_type']  ?? null;
        $discVal  = (float) ($data['discount_value'] ?? 0);
        $final    = $data['final_amount'] ?? $this->calcFinal($gross, $discType, $discVal);

        $count = 0;
        foreach ($studentIds as $sid) {
            $student = User::find($sid);
            if (!$student) {
                continue;
            }
            StudentFee::create([
                'student_id'      => $sid,
                'class_id'        => $data['class_id'] ?? $student->class_id,
                'fee_type_id'     => $data['fee_type_id'],
                'amount'          => $gross,
                'discount_type'   => $discType ?: null,
                'discount_value'  => $discVal,
                'discount_reason' => $data['discount_reason'] ?? null,
                'final_amount'    => $final,
                'due_date'        => $data['due_date'] ?? null,
                'paid_amount'     => 0,
                'status'          => 'pending',
                'remarks'         => $data['remarks'] ?? null,
                'created_by'      => Auth::id(),
            ]);
            $count++;
        }
        return $count;
    }

    /**
     * Allocate a fee group (all its items) to a set of students.
     * Called from FeeGroupController::allocate().
     */
    public function allocateGroup(int $groupId, array $studentIds): int
    {
        $group = FeeGroup::with('itemsWithType')->findOrFail($groupId);
        $count = 0;

        DB::transaction(function () use ($group, $studentIds, &$count) {
            foreach ($studentIds as $sid) {
                $student = User::find($sid);
                if (!$student) {
                    continue;
                }
                foreach ($group->itemsWithType as $item) {
                    // Skip if this student already has this fee type with same due_date
                    $exists = StudentFee::where('student_id', $sid)
                        ->where('fee_type_id', $item->fee_type_id)
                        ->where('due_date', $item->due_date)
                        ->where('is_delete', 0)
                        ->exists();
                    if ($exists) {
                        continue;
                    }
                    StudentFee::create([
                        'student_id'   => $sid,
                        'class_id'     => $student->class_id,
                        'fee_type_id'  => $item->fee_type_id,
                        'amount'       => $item->amount,
                        'final_amount' => $item->amount,
                        'due_date'     => $item->due_date,
                        'paid_amount'  => 0,
                        'status'       => 'pending',
                        'created_by'   => Auth::id(),
                    ]);
                    $count++;
                }
            }
        });

        return $count;
    }

    // ══════════════════════════════════════════════════════════════════
    // COLLECT PAYMENT (bulk — one submission covers multiple fees)
    // ══════════════════════════════════════════════════════════════════

    /**
     * $payments = [
     *   ['fee_id' => 1, 'paid_amount' => 500, 'discount_type' => 'flat', 'discount_value' => 50],
     *   ...
     * ]
     */
    public function collectPayments(
        int    $studentId,
        array  $payments,
        string $method,
        string $paymentDate,
        string $transactionId = '',
        string $remarks = ''
    ): array {
        $updated = [];

        DB::transaction(function () use (
            $studentId, $payments, $method, $paymentDate,
            $transactionId, $remarks, &$updated
        ) {
            foreach ($payments as $p) {
                $feeId   = (int) ($p['fee_id'] ?? 0);
                $paidNow = (float) ($p['paid_amount'] ?? 0);
                if ($feeId === 0 || $paidNow <= 0) {
                    continue;
                }

                /** @var StudentFee $sf */
                $sf = StudentFee::where('student_id', $studentId)
                    ->where('id', $feeId)
                    ->where('is_delete', 0)
                    ->lockForUpdate()
                    ->first();

                if (!$sf || $sf->status === 'paid') {
                    continue;
                }

                // Apply any per-fee discount
                $discType  = $p['discount_type']  ?? null;
                $discVal   = (float) ($p['discount_value'] ?? 0);
                if ($discType && $discVal > 0) {
                    $newFinal = $this->calcFinal($sf->final_amount, $discType, $discVal);
                    $sf->update([
                        'discount_type'  => $discType,
                        'discount_value' => $discVal,
                        'final_amount'   => $newFinal,
                    ]);
                    $sf->refresh();
                }

                // Cap payment at remaining balance
                $balance = $sf->final_amount - $sf->paid_amount;
                $paying  = min($paidNow, $balance);

                // Record individual payment
                FeePayment::create([
                    'student_fee_id' => $sf->id,
                    'amount'         => $paying,
                    'payment_method' => $method,
                    'payment_date'   => $paymentDate,
                    'transaction_id' => $transactionId ?: null,
                    'remarks'        => $remarks ?: null,
                    'collected_by'   => Auth::id(),
                ]);

                $account = OfficeAccount::first();
                if ($account && $paying > 0) {
                    $newBalance = (float) $account->current_balance + $paying;
                    $head = OfficeVoucherHead::firstOrCreate(
                        ['name' => 'Student Fee', 'type' => 'income'],
                        ['status' => true]
                    );

                    OfficeTransaction::create([
                        'tenant_id' => tenant('id'),
                        'office_account_id' => $account->id,
                        'office_voucher_head_id' => $head->id,
                        'type' => 'deposit',
                        'ref_no' => $transactionId ?: null,
                        'description' => 'Student fee collection',
                        'pay_via' => $method,
                        'amount' => $paying,
                        'debit' => 0,
                        'credit' => $paying,
                        'balance_after' => $newBalance,
                        'transaction_date' => $paymentDate,
                        'created_by' => Auth::id(),
                    ]);

                    $account->update(['current_balance' => $newBalance]);
                }

                // Update student_fee aggregate
                $newPaid    = $sf->paid_amount + $paying;
                $newStatus  = $newPaid >= $sf->final_amount ? 'paid' : 'partial';
                $sf->update([
                    'paid_amount'    => $newPaid,
                    'status'         => $newStatus,
                    'payment_date'   => $paymentDate,
                    'payment_method' => $method,
                    'transaction_id' => $transactionId ?: $sf->transaction_id,
                    'collected_by'   => Auth::id(),
                ]);

                $updated[] = $sf->fresh();
            }
        });

        return $updated;
    }

    // ══════════════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════════════

    public function calcFinal(float $amount, ?string $discType, float $discVal): float
    {
        if (!$discType || $discVal <= 0) {
            return $amount;
        }
        $discount = $discType === 'percent'
            ? $amount * ($discVal / 100)
            : $discVal;

        return max(0, round($amount - $discount, 2));
    }

    /** Generate a human-readable receipt number. */
    public function generateReceiptNo(): string
    {
        $last = FeePayment::max('id') ?? 0;
        return 'RCPT-' . str_pad($last + 1, 6, '0', STR_PAD_LEFT);
    }

    /** Generate invoice number for a student. */
    public function generateInvoiceNo(int $studentId): string
    {
        return 'INV-' . str_pad($studentId, 5, '0', STR_PAD_LEFT)
             . '-' . date('Ymd');
    }

    /** Students in a class for dropdowns. */
    public function studentsInClass(int $classId): \Illuminate\Database\Eloquent\Collection
    {
        return User::where('class_id', $classId)
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->orderBy('name')
            ->get();
    }
}
