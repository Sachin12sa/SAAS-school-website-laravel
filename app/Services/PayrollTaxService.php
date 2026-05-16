<?php

namespace App\Services;

use App\Models\PayrollTaxConfig;
use App\Models\User;
use Illuminate\Support\Collection;

class PayrollTaxService
{
    // SSF split constants (Nepal)
    const SSF_EMPLOYEE_RATE = 11.0;
    const SSF_EMPLOYER_RATE = 20.0;
    const SST_RATE          = 1.0;  // Social Security Tax

    // ══════════════════════════════════════════════════════════════════
    // PUBLIC API
    // ══════════════════════════════════════════════════════════════════

    /**
     * Calculate all statutory deductions for one monthly payslip.
     *
     * Returns:
     *   social_security_tax  – 1% of monthly gross
     *   pf_amount            – 10% of basic (PF regime) OR 0 (SSF regime)
     *   ssf_amount           – 11% of gross (SSF regime employee share) OR 0 (PF regime)
     *   cit_amount           – Fixed CIT from employee record
     *   income_tax           – Monthly share of annual income tax
     *   taxable_income       – Annual taxable income used for slab lookup
     */
    public function calculateTax(User $employee, float $monthlyGross, float $basicSalary, string $fiscalYear): array
    {
        $annualGross = $monthlyGross * 12;

        // Step 1: Social Security Tax (1% of monthly gross, everyone)
        $sst = round($monthlyGross * (self::SST_RATE / 100), 2);

        // Step 2: PF or SSF
        $pfAmount  = 0.0;
        $ssfAmount = 0.0;

        if ($employee->ssf_or_pf === 'ssf') {
            $ssfAmount = round($monthlyGross * (self::SSF_EMPLOYEE_RATE / 100), 2);
        } else {
            $pfAmount = round($basicSalary * ($employee->pf_rate / 100), 2);
        }

        // Step 3: CIT (fixed monthly deduction from employee record)
        $citMonthly = (float) $employee->cit_amount;

        // Step 4: Annual taxable income = AnnualGross − (Annual PF + Annual CIT + LifeInsurance)
        $annualPf            = $pfAmount * 12;
        $annualCit           = $citMonthly * 12;
        $lifeInsurance       = (float) $employee->life_insurance_annual;
        $taxableIncome       = $this->getTaxableIncome($annualGross, $annualPf, $annualCit, $lifeInsurance);

        // Step 5: Women get additional Rs 10,000 exemption
        if ($employee->gender === 'female') {
            $taxableIncome = max(0, $taxableIncome - 10000);
        }

        // Step 6: Look up slabs and compute annual income tax
        $slabs      = $this->getTaxSlabs($employee->gender, $employee->marital_status, $fiscalYear);
        $annualTax  = $this->applySlabs($taxableIncome, $slabs);
        $monthlyTax = round($annualTax / 12, 2);

        return [
            'social_security_tax' => $sst,
            'pf_amount'           => $pfAmount,
            'ssf_amount'          => $ssfAmount,
            'cit_amount'          => $citMonthly,
            'income_tax'          => $monthlyTax,
            'taxable_income'      => $taxableIncome,
        ];
    }

    public function getTaxableIncome(float $annualGross, float $annualPf, float $annualCit, float $lifeInsurance): float
    {
        return max(0, $annualGross - ($annualPf + $annualCit + $lifeInsurance));
    }

    // ══════════════════════════════════════════════════════════════════
    // PRIVATE HELPERS
    // ══════════════════════════════════════════════════════════════════

    private function getTaxSlabs(string $gender, string $maritalStatus, string $fiscalYear): Collection
    {
        $tenantId = tenancy()->initialized ? tenant('id') : null;

        // Prefer tenant-specific overrides, fall back to global defaults (tenant_id = null)
        $slabs = PayrollTaxConfig::active()
            ->forFiscalYear($fiscalYear)
            ->where('gender', $gender)
            ->where('marital_status', $maritalStatus)
            ->where(function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->orderByRaw('tenant_id IS NULL ASC') // tenant-specific first, globals second
            ->orderBy('slab_min')
            ->get();

        // If still empty, fall back to global male/single slabs as last resort
        if ($slabs->isEmpty()) {
            $slabs = PayrollTaxConfig::active()
                ->forFiscalYear($fiscalYear)
                ->where('gender', 'male')
                ->where('marital_status', 'single')
                ->whereNull('tenant_id')
                ->orderBy('slab_min')
                ->get();
        }

        return $slabs;
    }

    private function applySlabs(float $taxableIncome, Collection $slabs): float
    {
        if ($slabs->isEmpty()) {
            return 0.0;
        }

        $tax       = 0.0;
        $remaining = $taxableIncome;

        foreach ($slabs as $slab) {
            if ($remaining <= 0) {
                break;
            }

            $slabWidth = $slab->slab_max !== null
                ? ($slab->slab_max - $slab->slab_min)
                : $remaining;

            $taxableInSlab = min($remaining, $slabWidth);
            $tax          += $taxableInSlab * ($slab->rate / 100);
            $remaining    -= $taxableInSlab;
        }

        return round($tax, 2);
    }
}
