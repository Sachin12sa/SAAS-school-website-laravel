<?php

namespace App\Services\Finance;

use App\Models\Finance\Payment;
use App\Models\InventoryPurchase;
use App\Models\InventorySale;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\StaffPayslip;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * FinancialConsolidationService — CASH BASIS.
 *
 * The single source of truth for "how much money came in and went out"
 * across EVERY module of the school, with no double counting.
 *
 * Money-in sources:
 *   - Fee collections        (fee_payments_v2)          → not in office book
 *   - Office/manual income   (office_transactions type=deposit)
 *   - Inventory sales        (inventory_sales paid)     → informational module card
 *
 * Money-out sources:
 *   - Office/manual expense  (office_transactions type=expense)
 *     ↳ Payroll + Inventory purchases already post here when posted-to-ledger
 *   - Salaries paid          (staff_payslips status=paid) → informational module card
 *
 * To avoid double counting in the consolidated P&L the canonical ledgers are:
 *   INCOME   = fee_payments_v2  +  office_transactions(deposit)
 *   EXPENSE  = office_transactions(expense)
 * Payroll & Inventory are shown as MODULE BREAKDOWN cards (drill-downs),
 * not re-summed into the P&L, because their cash movements already land
 * in office_transactions when posted.
 */
class FinancialConsolidationService
{
    // ── Date helpers ─────────────────────────────────────────────────────────

    private function range(?string $from, ?string $to): array
    {
        $from = $from ? Carbon::parse($from)->startOfDay() : now()->startOfYear();
        $to   = $to   ? Carbon::parse($to)->endOfDay()     : now()->endOfDay();
        return [$from, $to];
    }

    // ── INCOME STATEMENT (Profit & Loss) — cash basis ────────────────────────

    public function incomeStatement(?string $from = null, ?string $to = null): array
    {
        [$start, $end] = $this->range($from, $to);

        // INCOME
        $feeRevenue = (float) Payment::whereBetween('payment_date', [$start, $end])->sum('amount');

        $officeIncome = OfficeTransaction::where('type', 'deposit')
            ->whereBetween('transaction_date', [$start, $end])
            ->with('voucherHead:id,name')
            ->select('office_voucher_head_id', DB::raw('SUM(amount) as total'))
            ->groupBy('office_voucher_head_id')
            ->get();

        $incomeRows = [];
        if ($feeRevenue > 0) {
            $incomeRows[] = ['label' => 'Student Fee Collections', 'amount' => $feeRevenue, 'source' => 'fee'];
        }
        foreach ($officeIncome as $row) {
            $incomeRows[] = [
                'label'  => $row->voucherHead?->name ?? 'Uncategorised Income',
                'amount' => (float) $row->total,
                'source' => 'office',
            ];
        }
        $totalIncome = array_sum(array_column($incomeRows, 'amount'));

        // EXPENSES
        $officeExpense = OfficeTransaction::where('type', 'expense')
            ->whereBetween('transaction_date', [$start, $end])
            ->with('voucherHead:id,name')
            ->select('office_voucher_head_id', DB::raw('SUM(amount) as total'))
            ->groupBy('office_voucher_head_id')
            ->get();

        $expenseRows = [];
        foreach ($officeExpense as $row) {
            $expenseRows[] = [
                'label'  => $row->voucherHead?->name ?? 'Uncategorised Expense',
                'amount' => (float) $row->total,
                'source' => 'office',
            ];
        }
        $totalExpense = array_sum(array_column($expenseRows, 'amount'));

        // sort biggest first
        usort($incomeRows,  fn ($a, $b) => $b['amount'] <=> $a['amount']);
        usort($expenseRows, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        return [
            'from'          => $start->toDateString(),
            'to'            => $end->toDateString(),
            'income'        => $incomeRows,
            'expense'       => $expenseRows,
            'total_income'  => round($totalIncome, 2),
            'total_expense' => round($totalExpense, 2),
            'net'           => round($totalIncome - $totalExpense, 2),
            'is_surplus'    => ($totalIncome - $totalExpense) >= 0,
        ];
    }

    // ── CASH POSITION (all accounts) ─────────────────────────────────────────

    public function cashPosition(): array
    {
        $accounts = OfficeAccount::orderByDesc('current_balance')
            ->get(['id', 'account_name', 'account_number', 'current_balance']);

        return [
            'accounts'      => $accounts,
            'total_balance' => round((float) $accounts->sum('current_balance'), 2),
        ];
    }

    // ── CASH FLOW (monthly in/out over a window) ─────────────────────────────

    public function cashFlow(int $months = 6): array
    {
        $start  = now()->subMonthsNoOverflow($months - 1)->startOfMonth();
        $labels = [];
        $inflow = [];
        $outflow = [];

        for ($i = 0; $i < $months; $i++) {
            $m  = $start->copy()->addMonthsNoOverflow($i);
            $a  = $m->copy()->startOfMonth();
            $b  = $m->copy()->endOfMonth();

            $feeIn  = (float) Payment::whereBetween('payment_date', [$a, $b])->sum('amount');
            $offIn  = (float) OfficeTransaction::where('type', 'deposit')->whereBetween('transaction_date', [$a, $b])->sum('amount');
            $offOut = (float) OfficeTransaction::where('type', 'expense')->whereBetween('transaction_date', [$a, $b])->sum('amount');

            $labels[]  = $m->format('M Y');
            $inflow[]  = round($feeIn + $offIn, 2);
            $outflow[] = round($offOut, 2);
        }

        return ['labels' => $labels, 'inflow' => $inflow, 'outflow' => $outflow];
    }

    // ── MODULE BREAKDOWN (per-system totals for the command center cards) ────

    public function moduleBreakdown(?string $from = null, ?string $to = null): array
    {
        [$start, $end] = $this->range($from, $to);

        return [
            'fee' => [
                'collected' => (float) Payment::whereBetween('payment_date', [$start, $end])->sum('amount'),
                'count'     => Payment::whereBetween('payment_date', [$start, $end])->count(),
            ],
            'payroll' => [
                'paid'  => (float) StaffPayslip::where('status', 'paid')
                    ->whereBetween('payment_date', [$start, $end])->sum('net_salary'),
                'count' => StaffPayslip::where('status', 'paid')
                    ->whereBetween('payment_date', [$start, $end])->count(),
            ],
            'inventory' => [
                'purchased' => (float) InventoryPurchase::whereBetween('purchase_date', [$start, $end])->sum('paid_amount'),
                'sold'      => (float) InventorySale::whereBetween('sale_date', [$start, $end])->sum('paid_amount'),
            ],
            'office' => [
                'income'  => (float) OfficeTransaction::where('type', 'deposit')->whereBetween('transaction_date', [$start, $end])->sum('amount'),
                'expense' => (float) OfficeTransaction::where('type', 'expense')->whereBetween('transaction_date', [$start, $end])->sum('amount'),
            ],
        ];
    }

    // ── GENERAL LEDGER (unified transaction list across sources) ─────────────

    public function generalLedger(?string $from = null, ?string $to = null, ?string $direction = null): \Illuminate\Support\Collection
    {
        [$start, $end] = $this->range($from, $to);
        $rows = collect();

        // Office transactions (manual + posted payroll/inventory)
        OfficeTransaction::with(['account:id,account_name', 'voucherHead:id,name'])
            ->whereBetween('transaction_date', [$start, $end])
            ->get()
            ->each(function ($t) use ($rows) {
                $rows->push((object) [
                    'date'     => $t->transaction_date,
                    'source'   => 'Office',
                    'ref'      => $t->ref_no,
                    'head'     => $t->voucherHead?->name ?? '—',
                    'account'  => $t->account?->account_name ?? '—',
                    'desc'     => $t->description,
                    'in'       => $t->type === 'deposit' ? (float) $t->amount : 0,
                    'out'      => $t->type === 'expense' ? (float) $t->amount : 0,
                ]);
            });

        // Fee collections
        Payment::with('student:id,name')
            ->whereBetween('payment_date', [$start, $end])
            ->get()
            ->each(function ($p) use ($rows) {
                $rows->push((object) [
                    'date'    => $p->payment_date,
                    'source'  => 'Fee',
                    'ref'     => $p->receipt_no,
                    'head'    => 'Student Fee',
                    'account' => $p->payment_method_key,
                    'desc'    => 'Fee from ' . ($p->student?->name ?? 'student'),
                    'in'      => (float) $p->amount,
                    'out'     => 0,
                ]);
            });

        $sorted = $rows->sortByDesc(fn ($r) => $r->date instanceof Carbon ? $r->date->timestamp : strtotime((string) $r->date));

        if ($direction === 'in')  $sorted = $sorted->filter(fn ($r) => $r->in > 0);
        if ($direction === 'out') $sorted = $sorted->filter(fn ($r) => $r->out > 0);

        return $sorted->values();
    }
}
