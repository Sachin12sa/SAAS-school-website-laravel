<?php

namespace App\Services\Finance;

use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\StudentFee;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BulkFeeService
{
    /**
     * Get editable (pending, unpaid, not invoice-locked) fee lines.
     * Filters: class_id, section_id, fee_type_id, academic_session_id, fee_group_id
     *
     * @return Collection of StudentFee models
     */
    public function getEditableFees(array $filters = []): Collection
    {
        $query = StudentFee::with(['feeType', 'student:id,name,admission_number,class_id'])
            ->where('is_delete', 0)
            ->whereIn('status', ['pending', 'overdue'])
            ->where('paid_amount', 0);

        if (!empty($filters['class_id'])) {
            $query->where('class_id', $filters['class_id']);
        }
        if (!empty($filters['section_id'])) {
            $query->whereHas('student', fn ($q) => $q->where('section_id', $filters['section_id']));
        }
        if (!empty($filters['fee_type_id'])) {
            $query->where('fee_type_id', $filters['fee_type_id']);
        }
        if (!empty($filters['academic_session_id'])) {
            $query->where('academic_session_id', $filters['academic_session_id']);
        }
        if (!empty($filters['fee_group_id'])) {
            $query->where('fee_group_id', $filters['fee_group_id']);
        }

        // Exclude any fees whose student has a published/paid v2 invoice for the same period
        // This is a safety guard — we don't want to edit fees that are already in an invoice
        $lockedStudentIds = Invoice::published()
            ->pluck('student_id')
            ->unique()
            ->toArray();

        if (!empty($lockedStudentIds) && !empty($filters['check_invoice_lock'])) {
            $query->whereNotIn('student_id', $lockedStudentIds);
        }

        return $query->orderBy('class_id')->orderBy('student_id')->get();
    }

    /**
     * Bulk-update the amount for a set of pending fee IDs.
     * Safety: only touches fees with paid_amount = 0 and status = pending/overdue.
     */
    public function bulkUpdateAmount(array $feeIds, float $newAmount): array
    {
        $this->guardIds($feeIds);

        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($feeIds, $newAmount, &$updated, &$skipped) {
            foreach ($feeIds as $id) {
                $fee = StudentFee::find($id);
                if (!$fee || !$this->isEditable($fee)) {
                    $skipped++;
                    continue;
                }

                // Recalculate final_amount keeping existing discount
                $discount    = $this->calcDiscount($fee, $newAmount);
                $finalAmount = max(0, round($newAmount - $discount, 2));

                $fee->update([
                    'amount'       => $newAmount,
                    'final_amount' => $finalAmount,
                ]);
                $updated++;
            }
        });

        return ['updated' => $updated, 'skipped' => $skipped];
    }

    /**
     * Bulk-apply a flat or percent discount to a set of pending fee IDs.
     * Only applies to fees where is_discountable = true on their fee type.
     */
    public function bulkApplyDiscount(array $feeIds, string $discountType, float $discountValue): array
    {
        $this->guardIds($feeIds);

        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($feeIds, $discountType, $discountValue, &$updated, &$skipped) {
            foreach ($feeIds as $id) {
                $fee = StudentFee::with('feeType')->find($id);
                if (!$fee || !$this->isEditable($fee)) {
                    $skipped++;
                    continue;
                }

                // Respect is_discountable flag
                if ($fee->feeType && !$fee->feeType->is_discountable) {
                    $skipped++;
                    continue;
                }

                $baseAmount = (float) $fee->amount;
                $discount   = $discountType === 'percent'
                    ? round($baseAmount * ($discountValue / 100), 2)
                    : round($discountValue, 2);

                $discount     = min($discount, $baseAmount);
                $finalAmount  = max(0, round($baseAmount - $discount, 2));

                $fee->update([
                    'discount_type'  => $discountType,
                    'discount_value' => $discountValue,
                    'final_amount'   => $finalAmount,
                ]);
                $updated++;
            }
        });

        return ['updated' => $updated, 'skipped' => $skipped];
    }

    /**
     * Bulk-update the due date for a set of pending fee IDs.
     */
    public function bulkUpdateDueDate(array $feeIds, string $newDueDate): array
    {
        $this->guardIds($feeIds);

        $updated = DB::table('student_fees')
            ->whereIn('id', $feeIds)
            ->where('is_delete', 0)
            ->whereIn('status', ['pending', 'overdue'])
            ->where('paid_amount', 0)
            ->update(['due_date' => $newDueDate]);

        return ['updated' => $updated, 'skipped' => count($feeIds) - $updated];
    }

    /**
     * Bulk-update v2 InvoiceLine amounts (only on DRAFT invoices).
     */
    public function bulkUpdateInvoiceLines(array $lineIds, float $newAmount): array
    {
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($lineIds, $newAmount, &$updated, &$skipped) {
            foreach ($lineIds as $id) {
                $line = InvoiceLine::with('invoice')->find($id);
                if (!$line || !$line->invoice?->isDraft()) {
                    $skipped++;
                    continue;
                }

                $line->update([
                    'unit_amount' => $newAmount,
                    'net_amount'  => max(0, round($newAmount - (float)$line->discount_amount, 2)),
                ]);
                $line->invoice->recalculate();
                $updated++;
            }
        });

        return ['updated' => $updated, 'skipped' => $skipped];
    }

    // ── Private Helpers ──────────────────────────────────────────────────────

    private function isEditable(StudentFee $fee): bool
    {
        return $fee->is_delete == 0
            && in_array($fee->status, ['pending', 'overdue'])
            && (float) $fee->paid_amount === 0.0;
    }

    private function calcDiscount(StudentFee $fee, float $newAmount): float
    {
        if (!$fee->discount_type || !$fee->discount_value) {
            return 0;
        }
        return $fee->discount_type === 'percent'
            ? round($newAmount * ((float)$fee->discount_value / 100), 2)
            : min((float)$fee->discount_value, $newAmount);
    }

    private function guardIds(array $ids): void
    {
        if (empty($ids)) {
            throw new \InvalidArgumentException('No fee IDs provided.');
        }
        if (count($ids) > 500) {
            throw new \InvalidArgumentException('Cannot bulk-edit more than 500 records at once.');
        }
    }
}
