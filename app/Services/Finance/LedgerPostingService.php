<?php

namespace App\Services\Finance;

use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\JournalEntry;
use App\Models\InventoryPurchase;
use App\Models\InventorySale;
use App\Models\OfficeTransaction;
use App\Models\StaffPayslip;
use Illuminate\Support\Facades\Log;

/**
 * LedgerPostingService — Phase 2.
 *
 * The single bridge from operational modules → the double-entry General Ledger.
 * Every method posts ONE balanced JournalEntry per economic event and is
 * IDEMPOTENT: if a journal entry already exists for the source record, it
 * is skipped (no double posting).
 *
 * Accounting (cash basis):
 *   Office income  : DR Cash/Bank            / CR Income head account
 *   Office expense : DR Expense head account / CR Cash/Bank
 *   Salary paid    : DR Salaries (5000)      / CR Statutory Payable (2110) + CR Cash/Bank (net)
 *   Inventory buy  : DR Inventory/Purchases  / CR Cash/Bank      (paid portion)
 *   Inventory sale : DR Cash/Bank            / CR Inventory Sales (paid portion)
 */
class LedgerPostingService
{
    public function __construct(private AccountingService $accounting) {}

    // ── Idempotency guard ────────────────────────────────────────────────────

    private function alreadyPosted(object $source): bool
    {
        return JournalEntry::where('source_type', get_class($source))
            ->where('source_id', $source->id)
            ->where('is_reversed', false)
            ->exists();
    }

    private function code(string $code): ?int
    {
        return ChartOfAccount::where('code', $code)->value('id');
    }

    // ── OFFICE: manual income / expense ──────────────────────────────────────

    public function postOfficeIncome(OfficeTransaction $txn): ?JournalEntry
    {
        if ($this->alreadyPosted($txn)) return null;

        $cashAccId   = $txn->account?->chart_account_id ?? $this->code('1000');
        $incomeAccId = $txn->voucherHead?->chart_account_id ?? $this->code('4900');
        $amount      = (float) $txn->amount;
        if ($amount <= 0 || !$cashAccId || !$incomeAccId) return null;

        return $this->safe(fn () => $this->accounting->createEntry(
            $txn->transaction_date ?? now(),
            'Office Income: ' . ($txn->description ?: $txn->voucherHead?->name ?? 'Income'),
            [
                ['account_id' => $cashAccId,   'debit' => $amount, 'credit' => 0,       'description' => $txn->ref_no],
                ['account_id' => $incomeAccId, 'debit' => 0,       'credit' => $amount, 'description' => $txn->voucherHead?->name],
            ],
            $txn
        ));
    }

    public function postOfficeExpense(OfficeTransaction $txn): ?JournalEntry
    {
        if ($this->alreadyPosted($txn)) return null;

        $cashAccId    = $txn->account?->chart_account_id ?? $this->code('1000');
        $expenseAccId = $txn->voucherHead?->chart_account_id ?? $this->code('5900');
        $amount       = (float) $txn->amount;
        if ($amount <= 0 || !$cashAccId || !$expenseAccId) return null;

        return $this->safe(fn () => $this->accounting->createEntry(
            $txn->transaction_date ?? now(),
            'Office Expense: ' . ($txn->description ?: $txn->voucherHead?->name ?? 'Expense'),
            [
                ['account_id' => $expenseAccId, 'debit' => $amount, 'credit' => 0,       'description' => $txn->voucherHead?->name],
                ['account_id' => $cashAccId,    'debit' => 0,       'credit' => $amount, 'description' => $txn->ref_no],
            ],
            $txn
        ));
    }

    // ── PAYROLL: salary payment (gross / deductions / net) ───────────────────

    public function postSalaryPayment(StaffPayslip $payslip, ?int $cashChartAccountId = null): ?JournalEntry
    {
        if ($this->alreadyPosted($payslip)) return null;

        $salaryExp   = $this->code('5000'); // Salaries & Wages
        $statutory   = $this->code('2110'); // Statutory Deductions Payable
        $cashAccId   = $cashChartAccountId ?? $this->code('1010') ?? $this->code('1000');

        $gross      = (float) ($payslip->total_earnings ?? $payslip->net_salary);
        $deductions = (float) ($payslip->total_deductions ?? 0);
        $net        = (float) $payslip->net_salary;

        if ($gross <= 0 || !$salaryExp || !$cashAccId) return null;

        $lines = [
            ['account_id' => $salaryExp, 'debit' => $gross, 'credit' => 0, 'description' => 'Gross salary ' . $payslip->payslip_no],
        ];
        if ($deductions > 0 && $statutory) {
            $lines[] = ['account_id' => $statutory, 'debit' => 0, 'credit' => $deductions, 'description' => 'Deductions ' . $payslip->payslip_no];
        }
        $lines[] = ['account_id' => $cashAccId, 'debit' => 0, 'credit' => $net, 'description' => 'Net paid ' . $payslip->payslip_no];

        // If deductions don't reconcile (gross != deductions + net), fall back to a simple net entry.
        $sumCredit = $deductions + $net;
        if (round($sumCredit, 2) !== round($gross, 2)) {
            $lines = [
                ['account_id' => $salaryExp, 'debit' => $net, 'credit' => 0, 'description' => 'Salary ' . $payslip->payslip_no],
                ['account_id' => $cashAccId, 'debit' => 0, 'credit' => $net, 'description' => 'Net paid ' . $payslip->payslip_no],
            ];
        }

        return $this->safe(fn () => $this->accounting->createEntry(
            $payslip->payment_date ?? now(),
            'Salary paid: ' . $payslip->payslip_no,
            $lines,
            $payslip
        ));
    }

    // ── INVENTORY: purchase / sale (paid portion, cash basis) ────────────────

    public function postInventoryPurchase(InventoryPurchase $purchase, ?int $cashChartAccountId = null): ?JournalEntry
    {
        if ($this->alreadyPosted($purchase)) return null;

        $invExpense = $this->code('5220'); // Inventory / Purchases
        $cashAccId  = $cashChartAccountId
            ?? ($purchase->office_account_id ? \App\Models\OfficeAccount::find($purchase->office_account_id)?->chart_account_id : null)
            ?? $this->code('1000');

        $amount = (float) $purchase->paid_amount;
        if ($amount <= 0 || !$invExpense || !$cashAccId) return null;

        return $this->safe(fn () => $this->accounting->createEntry(
            $purchase->purchase_date ?? now(),
            'Inventory purchase: ' . ($purchase->bill_no ?? '#' . $purchase->id),
            [
                ['account_id' => $invExpense, 'debit' => $amount, 'credit' => 0,       'description' => $purchase->bill_no],
                ['account_id' => $cashAccId,  'debit' => 0,       'credit' => $amount, 'description' => 'Paid'],
            ],
            $purchase
        ));
    }

    public function postInventorySale(InventorySale $sale, ?int $cashChartAccountId = null): ?JournalEntry
    {
        if ($this->alreadyPosted($sale)) return null;

        $salesRev  = $this->code('4060'); // Canteen & Inventory Sales
        $cashAccId = $cashChartAccountId
            ?? ($sale->office_account_id ? \App\Models\OfficeAccount::find($sale->office_account_id)?->chart_account_id : null)
            ?? $this->code('1000');

        $amount = (float) $sale->paid_amount;
        if ($amount <= 0 || !$salesRev || !$cashAccId) return null;

        return $this->safe(fn () => $this->accounting->createEntry(
            $sale->sale_date ?? now(),
            'Inventory sale: ' . ($sale->bill_no ?? '#' . $sale->id),
            [
                ['account_id' => $cashAccId, 'debit' => $amount, 'credit' => 0,       'description' => 'Received'],
                ['account_id' => $salesRev,  'debit' => 0,       'credit' => $amount, 'description' => $sale->bill_no],
            ],
            $sale
        ));
    }

    // ── safe wrapper: never let a posting failure break the operational flow ─

    private function safe(callable $fn): ?JournalEntry
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            Log::error('[LedgerPostingService] ' . $e->getMessage());
            return null;
        }
    }
}
