<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeePayment;
use App\Models\FeeType;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\StaffPayslip;
use App\Models\StudentFee;

class FinanceWorkspaceController extends Controller
{
    public function dashboard()
    {
        $tenant = tenant();

        if ($tenant && ! $tenant->hasPlan()) {
            return response()->view('tenant.errors.no-plan', [
                'feature' => 'finance',
                'tenant' => $tenant,
            ], 403);
        }

        $hasFeeManagement = (bool) ($tenant?->hasFeature('fee_management') ?? false);
        $hasOfficeAccounting = (bool) ($tenant?->hasFeature('office_accounting') ?? false);

        if (! $hasFeeManagement && ! $hasOfficeAccounting) {
            return response()->view('tenant.errors.feature-locked', [
                'feature' => 'finance',
                'tenant' => $tenant,
            ], 403);
        }

        return view('tenant.sms.admin.finance.dashboard', [
            'hasFeeManagement' => $hasFeeManagement,
            'hasOfficeAccounting' => $hasOfficeAccounting,
            'feeStats' => $hasFeeManagement ? $this->feeStats() : [],
            'officeStats' => $hasOfficeAccounting ? $this->officeStats() : [],
        ]);
    }

    private function feeStats(): array
    {
        return [
            'fee_types' => $this->count(FeeType::class),
            'assigned' => $this->count(StudentFee::class),
            'collected' => $this->sum(FeePayment::class, 'amount'),
            'pending' => $this->pendingFees(),
        ];
    }

    private function officeStats(): array
    {
        return [
            'accounts' => $this->count(OfficeAccount::class),
            'transactions' => $this->count(OfficeTransaction::class),
            'balance' => $this->sum(OfficeAccount::class, 'current_balance'),
            'payslips' => $this->count(StaffPayslip::class),
        ];
    }

    private function pendingFees(): float
    {
        try {
            return (float) StudentFee::query()
                ->where('is_delete', 0)
                ->selectRaw('COALESCE(SUM(final_amount - paid_amount), 0) as pending')
                ->value('pending');
        } catch (\Throwable) {
            return 0.0;
        }
    }

    private function count(string $model): int
    {
        try {
            return (int) $model::query()->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function sum(string $model, string $column): float
    {
        try {
            return (float) $model::query()->sum($column);
        } catch (\Throwable) {
            return 0.0;
        }
    }
}
