<?php

namespace App\Services\Finance;

use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\FeeType;
use App\Models\Finance\FeeStructureMatrix;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FeeStructureService
{
    /**
     * Get the full matrix for a session: grouped by fee type, then by class.
     * Returns: [fee_type_id => [class_id => amount, ...], ...]
     */
    public function getMatrix(int $sessionId, ?int $feeTypeId = null): Collection
    {
        $query = FeeStructureMatrix::forSession($sessionId)
            ->with(['feeType', 'classModel']);

        if ($feeTypeId) {
            $query->forFeeType($feeTypeId);
        }

        return $query->get();
    }

    /**
     * Build/update matrix entries for a single fee type across classes.
     *
     * @param array $classAmounts [class_id => amount, ...]
     */
    public function buildMatrix(
        int $feeTypeId,
        int $sessionId,
        array $classAmounts,
        ?int $paymentPeriodId = null,
    ): int {
        $count = 0;

        DB::transaction(function () use ($feeTypeId, $sessionId, $classAmounts, $paymentPeriodId, &$count) {
            foreach ($classAmounts as $classId => $amount) {
                if ($amount === null || $amount === '') {
                    // Remove entry if amount is empty
                    FeeStructureMatrix::where('fee_type_id', $feeTypeId)
                        ->where('class_id', $classId)
                        ->whereNull('section_id')
                        ->where('academic_session_id', $sessionId)
                        ->where('payment_period_id', $paymentPeriodId)
                        ->delete();
                    continue;
                }

                FeeStructureMatrix::updateOrCreate(
                    [
                        'fee_type_id' => $feeTypeId,
                        'class_id' => $classId,
                        'section_id' => null,
                        'academic_session_id' => $sessionId,
                        'payment_period_id' => $paymentPeriodId,
                    ],
                    ['amount' => $amount]
                );
                $count++;
            }
        });

        return $count;
    }

    /**
     * Set the same amount for ALL active classes for a given fee type.
     */
    public function setForAllGrades(
        int $feeTypeId,
        int $sessionId,
        float $amount,
        ?int $paymentPeriodId = null,
    ): int {
        $classes = ClassModel::where('is_delete', 0)
            ->where('status', 0)
            ->pluck('id');

        $classAmounts = $classes->mapWithKeys(fn ($id) => [$id => $amount])->toArray();

        return $this->buildMatrix($feeTypeId, $sessionId, $classAmounts, $paymentPeriodId);
    }

    /**
     * Get the fee amount for a specific student based on their class/section.
     * Falls back: matrix (section) → matrix (class) → fee type default.
     */
    public function getAmountForStudent(
        int $feeTypeId,
        int $classId,
        ?int $sectionId,
        int $sessionId,
        ?int $paymentPeriodId = null,
    ): float {
        $matrixAmount = FeeStructureMatrix::getAmount(
            $feeTypeId, $classId, $sectionId, $sessionId, $paymentPeriodId
        );

        if ($matrixAmount !== null) {
            return $matrixAmount;
        }

        // Fall back to fee type default amount
        $feeType = FeeType::find($feeTypeId);
        return $feeType ? (float) $feeType->amount : 0;
    }

    /**
     * Clone the entire fee structure matrix from one session to another.
     */
    public function cloneToSession(int $fromSessionId, int $toSessionId): int
    {
        $entries = FeeStructureMatrix::forSession($fromSessionId)->get();
        $count = 0;

        DB::transaction(function () use ($entries, $toSessionId, &$count) {
            foreach ($entries as $entry) {
                $exists = FeeStructureMatrix::where('fee_type_id', $entry->fee_type_id)
                    ->where('class_id', $entry->class_id)
                    ->where('section_id', $entry->section_id)
                    ->where('academic_session_id', $toSessionId)
                    ->where('payment_period_id', $entry->payment_period_id)
                    ->exists();

                if (!$exists) {
                    FeeStructureMatrix::create([
                        'fee_type_id' => $entry->fee_type_id,
                        'class_id' => $entry->class_id,
                        'section_id' => $entry->section_id,
                        'academic_session_id' => $toSessionId,
                        'payment_period_id' => $entry->payment_period_id,
                        'amount' => $entry->amount,
                    ]);
                    $count++;
                }
            }
        });

        return $count;
    }

    /**
     * Delete all matrix entries for a fee type in a session.
     */
    public function clearMatrix(int $feeTypeId, int $sessionId): int
    {
        return FeeStructureMatrix::where('fee_type_id', $feeTypeId)
            ->where('academic_session_id', $sessionId)
            ->delete();
    }
}
