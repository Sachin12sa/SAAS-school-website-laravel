<?php

namespace App\Services\Finance;

use App\Models\Finance\DiscountRegistry;
use App\Models\Finance\StudentDiscount;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DiscountService
{
    /**
     * Calculate the effective discount for a student on a given fee type.
     * Handles combination rules: stackable, highest_only, exclusive.
     *
     * @return array ['total_discount' => float, 'applied_discounts' => [...]]
     */
    public function calculateEffectiveDiscount(int $studentId, int $feeTypeId, float $baseAmount): array
    {
        $activeAssignments = StudentDiscount::forStudent($studentId)
            ->activeAssignments()
            ->with(['discountRegistry' => fn ($q) => $q->active()])
            ->get()
            ->filter(fn ($sd) => $sd->discountRegistry !== null);

        if ($activeAssignments->isEmpty()) {
            return ['total_discount' => 0, 'applied_discounts' => []];
        }

        // Group by combination rule and sort by priority (higher = applied first)
        $exclusives = collect();
        $highestOnly = collect();
        $stackables = collect();

        foreach ($activeAssignments as $assignment) {
            $registry = $assignment->discountRegistry;
            if (!$registry->appliesToFeeType($feeTypeId)) {
                continue;
            }

            $discount = $registry->calculateDiscount($baseAmount, $feeTypeId);
            if ($discount <= 0) {
                continue;
            }

            $item = [
                'registry_id' => $registry->id,
                'name' => $registry->name,
                'category' => $registry->discount_category,
                'value_type' => $registry->value_type,
                'value' => $registry->value,
                'discount_amount' => $discount,
                'combination_rule' => $registry->combination_rule,
                'priority' => $registry->priority,
            ];

            match ($registry->combination_rule) {
                'exclusive' => $exclusives->push($item),
                'highest_only' => $highestOnly->push($item),
                'stackable' => $stackables->push($item),
            };
        }

        // Rule 1: If any exclusive discount exists, use the highest-priority exclusive only
        if ($exclusives->isNotEmpty()) {
            $best = $exclusives->sortByDesc('priority')->sortByDesc('discount_amount')->first();
            return [
                'total_discount' => min($best['discount_amount'], $baseAmount),
                'applied_discounts' => [$best],
            ];
        }

        $appliedDiscounts = [];
        $totalDiscount = 0;

        // Rule 2: From highest_only group, pick the single largest discount
        if ($highestOnly->isNotEmpty()) {
            $best = $highestOnly->sortByDesc('discount_amount')->first();
            $totalDiscount += $best['discount_amount'];
            $appliedDiscounts[] = $best;
        }

        // Rule 3: Stack all stackable discounts on top
        foreach ($stackables->sortByDesc('priority') as $item) {
            $totalDiscount += $item['discount_amount'];
            $appliedDiscounts[] = $item;
        }

        // Cap at base amount
        $totalDiscount = min(round($totalDiscount, 2), $baseAmount);

        return [
            'total_discount' => $totalDiscount,
            'applied_discounts' => $appliedDiscounts,
        ];
    }

    /**
     * Assign a discount to a student.
     */
    public function assignToStudent(int $discountRegistryId, int $studentId, ?string $notes = null): StudentDiscount
    {
        return StudentDiscount::create([
            'student_id' => $studentId,
            'discount_registry_id' => $discountRegistryId,
            'assigned_by' => auth()->id(),
            'assigned_at' => now(),
            'notes' => $notes,
        ]);
    }

    /**
     * Bulk-assign a discount to multiple students.
     */
    public function assignToStudents(int $discountRegistryId, array $studentIds, ?string $notes = null): int
    {
        $count = 0;

        DB::transaction(function () use ($discountRegistryId, $studentIds, $notes, &$count) {
            foreach ($studentIds as $studentId) {
                // Prevent duplicate active assignments
                $exists = StudentDiscount::forStudent($studentId)
                    ->activeAssignments()
                    ->where('discount_registry_id', $discountRegistryId)
                    ->exists();

                if (!$exists) {
                    $this->assignToStudent($discountRegistryId, $studentId, $notes);
                    $count++;
                }
            }
        });

        return $count;
    }

    /**
     * Revoke a student's discount assignment.
     */
    public function revokeAssignment(int $assignmentId): void
    {
        $assignment = StudentDiscount::findOrFail($assignmentId);
        $assignment->update([
            'revoked_at' => now(),
            'revoked_by' => auth()->id(),
        ]);
    }

    /**
     * Get all active discounts for a student with their computed amounts for a fee type.
     */
    public function getStudentDiscounts(int $studentId): Collection
    {
        return StudentDiscount::forStudent($studentId)
            ->activeAssignments()
            ->with('discountRegistry')
            ->get()
            ->filter(fn ($sd) => $sd->discountRegistry?->is_active);
    }
}
