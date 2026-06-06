<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Finance\AdvanceDeposit;
use App\Models\Finance\BadDebtRecord;
use App\Models\Finance\CreditNote;
use App\Models\Finance\DebitNote;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Models\Finance\DiscountRegistry;
use App\Models\Finance\FeeStructureMatrix;
use App\Models\FeeType;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\StaffPayslip;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinanceWorkspaceController extends Controller
{
    public function dashboard()
    {
        $tenant = tenant();

        if ($tenant && !$tenant->hasPlan()) {
            return response()->view('tenant.errors.no-plan', [
                'feature' => 'finance',
                'tenant'  => $tenant,
            ], 403);
        }

        $hasFeeManagement    = (bool) ($tenant?->hasFeature('fee_management') ?? false);
        $hasOfficeAccounting = (bool) ($tenant?->hasFeature('office_accounting') ?? false);

        if (!$hasFeeManagement && !$hasOfficeAccounting) {
            return response()->view('tenant.errors.feature-locked', [
                'feature' => 'finance',
                'tenant'  => $tenant,
            ], 403);
        }

        return view('tenant.sms.admin.finance.dashboard', [
            'hasFeeManagement'    => $hasFeeManagement,
            'hasOfficeAccounting' => $hasOfficeAccounting,
            'invoiceStats'        => $hasFeeManagement ? $this->invoiceStats() : [],
            'adjustmentStats'     => $hasFeeManagement ? $this->adjustmentStats() : [],
            'feeConfigStats'      => $hasFeeManagement ? $this->feeConfigStats() : [],
            'officeStats'         => $hasOfficeAccounting ? $this->officeStats() : [],
            'payrollStats'        => $hasOfficeAccounting ? $this->payrollStats() : [],
            'todayCollected'      => $hasFeeManagement ? $this->todayCollected() : 0,
            'monthCollected'      => $hasFeeManagement ? $this->monthCollected() : 0,
        ]);
    }

    // ── v2 Invoice Stats ──────────────────────────────────────────────────────

    private function invoiceStats(): array
    {
        try {
            $base = Invoice::query();

            $totalPublished  = (clone $base)->whereIn('status', ['published', 'partial', 'paid'])->count();
            $totalOutstanding = (float)(clone $base)->whereIn('status', ['published', 'partial'])->sum('balance');
            $totalPaid       = (clone $base)->where('status', 'paid')->count();
            $overdueCount    = (clone $base)->overdue()->count();
            $overdueBalance  = (float)(clone $base)->overdue()->sum('balance');
            $draftCount      = (clone $base)->where('status', 'draft')->count();

            // v2 payments this month
            $monthlyRevenue = (float) Payment::whereMonth('payment_date', now()->month)
                ->whereYear('payment_date', now()->year)
                ->sum('amount');

            return compact(
                'totalPublished', 'totalOutstanding', 'totalPaid',
                'overdueCount', 'overdueBalance', 'draftCount', 'monthlyRevenue'
            );
        } catch (\Throwable) {
            return array_fill_keys([
                'totalPublished', 'totalOutstanding', 'totalPaid',
                'overdueCount', 'overdueBalance', 'draftCount', 'monthlyRevenue'
            ], 0);
        }
    }

    private function todayCollected(): float
    {
        try {
            return (float) Payment::whereDate('payment_date', today())->sum('amount');
        } catch (\Throwable) {
            return 0;
        }
    }

    private function monthCollected(): float
    {
        try {
            return (float) Payment::whereMonth('payment_date', now()->month)
                ->whereYear('payment_date', now()->year)
                ->sum('amount');
        } catch (\Throwable) {
            return 0;
        }
    }

    // ── Adjustment Stats ──────────────────────────────────────────────────────

    private function adjustmentStats(): array
    {
        try {
            $advanceBalance    = (float) AdvanceDeposit::withBalance()->sum('remaining_amount');
            $advanceCount      = AdvanceDeposit::withBalance()->count();
            $pendingCreditNotes = CreditNote::where('status', 'draft')->count();
            $pendingDebitNotes  = DebitNote::where('status', 'draft')->count();
            $badDebtTotal      = (float) BadDebtRecord::sum('written_off_amount');
            $badDebtRecovered  = (float) BadDebtRecord::sum('recovered_amount');
            $activeDiscounts   = DiscountRegistry::active()->count();

            return compact(
                'advanceBalance', 'advanceCount',
                'pendingCreditNotes', 'pendingDebitNotes',
                'badDebtTotal', 'badDebtRecovered', 'activeDiscounts'
            );
        } catch (\Throwable) {
            return array_fill_keys([
                'advanceBalance', 'advanceCount', 'pendingCreditNotes',
                'pendingDebitNotes', 'badDebtTotal', 'badDebtRecovered', 'activeDiscounts'
            ], 0);
        }
    }

    // ── Fee Config Stats ──────────────────────────────────────────────────────

    private function feeConfigStats(): array
    {
        try {
            $feeTypes       = FeeType::where('is_delete', 0)->where('status', 1)->count();
            $matrixEntries  = FeeStructureMatrix::count();
            $scholarships   = DiscountRegistry::active()->count();

            return compact('feeTypes', 'matrixEntries', 'scholarships');
        } catch (\Throwable) {
            return ['feeTypes' => 0, 'matrixEntries' => 0, 'scholarships' => 0];
        }
    }

    // ── Office Accounting Stats ───────────────────────────────────────────────

    private function officeStats(): array
    {
        try {
            $accounts     = $this->safeCount(OfficeAccount::class);
            $transactions = $this->safeCount(OfficeTransaction::class);
            $balance      = $this->safeSum(OfficeAccount::class, 'current_balance');
            $payslips     = $this->safeCount(StaffPayslip::class);

            return compact('accounts', 'transactions', 'balance', 'payslips');
        } catch (\Throwable) {
            return ['accounts' => 0, 'transactions' => 0, 'balance' => 0, 'payslips' => 0];
        }
    }

    // ── Payroll Stats ─────────────────────────────────────────────────────────

    private function payrollStats(): array
    {
        try {
            $payslipsThisMonth = StaffPayslip::whereMonth('created_at', now()->month)->count();
            $totalPayslips     = $this->safeCount(StaffPayslip::class);

            return compact('payslipsThisMonth', 'totalPayslips');
        } catch (\Throwable) {
            return ['payslipsThisMonth' => 0, 'totalPayslips' => 0];
        }
    }

    // ── Safe Helpers ──────────────────────────────────────────────────────────

    private function safeCount(string $model): int
    {
        try { return (int) $model::query()->count(); } catch (\Throwable) { return 0; }
    }

    private function safeSum(string $model, string $column): float
    {
        try { return (float) $model::query()->sum($column); } catch (\Throwable) { return 0.0; }
    }
}
