<?php

namespace App\Services\Finance;

use App\Helpers\NepaliCalendar;
use App\Models\Finance\FiscalYear;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FiscalYearService
{
    public function create(array $data): FiscalYear
    {
        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);

        if ($endDate->lte($startDate)) {
            throw new \InvalidArgumentException('End date must be after start date.');
        }

        $overlap = FiscalYear::where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('start_date', [$startDate, $endDate])
                ->orWhereBetween('end_date', [$startDate, $endDate])
                ->orWhere(function ($q2) use ($startDate, $endDate) {
                    $q2->where('start_date', '<=', $startDate)
                        ->where('end_date', '>=', $endDate);
                });
        })->exists();

        if ($overlap) {
            throw new \InvalidArgumentException('Fiscal year dates overlap with an existing fiscal year.');
        }

        $bsLabel = $data['bs_label'] ?? $this->generateBsLabel($startDate);

        return DB::transaction(function () use ($data, $bsLabel) {
            $isCurrent = $data['is_current'] ?? false;

            if ($isCurrent) {
                FiscalYear::where('is_current', true)->update(['is_current' => false]);
            }

            return FiscalYear::create([
                'name' => $data['name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'bs_label' => $bsLabel,
                'is_current' => $isCurrent,
            ]);
        });
    }

    public function update(int $id, array $data): FiscalYear
    {
        $fiscalYear = FiscalYear::findOrFail($id);

        if ($fiscalYear->is_locked) {
            throw new \RuntimeException('Cannot modify a locked fiscal year.');
        }

        return DB::transaction(function () use ($fiscalYear, $data) {
            if (isset($data['is_current']) && $data['is_current'] && !$fiscalYear->is_current) {
                FiscalYear::where('is_current', true)->update(['is_current' => false]);
            }

            $fiscalYear->update($data);
            return $fiscalYear->fresh();
        });
    }

    public function lock(int $id): FiscalYear
    {
        $fiscalYear = FiscalYear::findOrFail($id);
        $fiscalYear->update(['is_locked' => true]);
        return $fiscalYear;
    }

    public function unlock(int $id): FiscalYear
    {
        $fiscalYear = FiscalYear::findOrFail($id);
        $fiscalYear->update(['is_locked' => false]);
        return $fiscalYear;
    }

    public function delete(int $id): void
    {
        $fiscalYear = FiscalYear::findOrFail($id);

        if ($fiscalYear->is_locked) {
            throw new \RuntimeException('Cannot delete a locked fiscal year.');
        }

        if ($fiscalYear->journalEntries()->exists()) {
            throw new \RuntimeException('Cannot delete a fiscal year that has journal entries.');
        }

        $fiscalYear->delete();
    }

    public function getFiscalYearForDate(Carbon $date): ?FiscalYear
    {
        return FiscalYear::where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->first();
    }

    private function generateBsLabel(Carbon $adDate): string
    {
        $bs = NepaliCalendar::adToBs($adDate);
        return $bs['year'] . '/' . ($bs['year'] + 1);
    }
}
