<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\OfficeVoucherHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OfficeAccountingController extends Controller
{
    // ══════════════════════════════════════════════════════════════════════
    //  FINANCIAL COMMAND CENTER — consolidated, cash-basis, all modules
    // ══════════════════════════════════════════════════════════════════════

    public function commandCenter(\App\Services\Finance\FinancialConsolidationService $svc)
    {
        $from = request('from');
        $to   = request('to');

        $pl       = $svc->incomeStatement($from, $to);
        $cash     = $svc->cashPosition();
        $modules  = $svc->moduleBreakdown($from, $to);
        $cashflow = $svc->cashFlow(6);

        return view('tenant.sms.admin.office_accounting.command_center', compact(
            'pl', 'cash', 'modules', 'cashflow', 'from', 'to'
        ));
    }

    public function incomeStatement(\App\Services\Finance\FinancialConsolidationService $svc)
    {
        $pl = $svc->incomeStatement(request('from'), request('to'));
        return view('tenant.sms.admin.office_accounting.income_statement', compact('pl'));
    }

    public function cashFlow(\App\Services\Finance\FinancialConsolidationService $svc)
    {
        $months   = (int) request('months', 12);
        $cashflow = $svc->cashFlow($months);
        $cash     = $svc->cashPosition();
        return view('tenant.sms.admin.office_accounting.cash_flow', compact('cashflow', 'cash', 'months'));
    }

    public function cashBankPosition(\App\Services\Finance\CashBankService $svc)
    {
        $position = $svc->positionReport();
        return view('tenant.sms.admin.office_accounting.cash_bank_position', compact('position'));
    }

    public function generalLedger(\App\Services\Finance\FinancialConsolidationService $svc)
    {
        $from      = request('from');
        $to        = request('to');
        $direction = request('direction');
        $rows      = $svc->generalLedger($from, $to, $direction);

        $totalIn  = $rows->sum('in');
        $totalOut = $rows->sum('out');

        return view('tenant.sms.admin.office_accounting.general_ledger', compact(
            'rows', 'totalIn', 'totalOut', 'from', 'to', 'direction'
        ));
    }

    public function dashboard()
    {
        $start = now()->subMonthsNoOverflow(5)->startOfMonth();
        $months = collect(range(0, 5))->map(fn ($i) => $start->copy()->addMonthsNoOverflow($i));
        $transactionsForChart = OfficeTransaction::whereDate('transaction_date', '>=', $start)
            ->get(['type', 'amount', 'transaction_date']);

        $monthly = [
            'labels' => $months->map(fn ($date) => $date->format('M Y'))->values(),
            'deposit' => $months->map(fn ($date) => (float) $transactionsForChart
                ->where('type', 'deposit')
                ->filter(fn ($row) => $row->transaction_date?->format('Y-m') === $date->format('Y-m'))
                ->sum('amount'))->values(),
            'expense' => $months->map(fn ($date) => (float) $transactionsForChart
                ->where('type', 'expense')
                ->filter(fn ($row) => $row->transaction_date?->format('Y-m') === $date->format('Y-m'))
                ->sum('amount'))->values(),
        ];

        $totals = [
            'accounts' => OfficeAccount::count(),
            'balance' => (float) OfficeAccount::sum('current_balance'),
            'deposit' => (float) OfficeTransaction::where('type', 'deposit')->sum('amount'),
            'expense' => (float) OfficeTransaction::where('type', 'expense')->sum('amount'),
            'transactions' => OfficeTransaction::count(),
            'heads' => OfficeVoucherHead::count(),
        ];

        $accountBalances = OfficeAccount::orderByDesc('current_balance')
            ->limit(8)
            ->get(['account_name', 'current_balance']);

        $expenseHeads = OfficeTransaction::select('office_voucher_head_id', DB::raw('SUM(amount) as total'))
            ->with('voucherHead:id,name')
            ->where('type', 'expense')
            ->groupBy('office_voucher_head_id')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $recentTransactions = OfficeTransaction::with(['account', 'voucherHead'])
            ->latest('transaction_date')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('tenant.sms.admin.office_accounting.dashboard', compact(
            'totals',
            'monthly',
            'accountBalances',
            'expenseHeads',
            'recentTransactions'
        ));
    }

    public function accounts()
    {
        $accounts = OfficeAccount::orderBy('account_name')->paginate(20);
        $totals = [
            'accounts' => OfficeAccount::count(),
            'balance' => OfficeAccount::sum('current_balance'),
            'qr' => OfficeAccount::whereNotNull('qr_code')->count(),
        ];

        return view('tenant.sms.admin.office_accounting.accounts', compact('accounts', 'totals'));
    }

    public function storeAccount(Request $request)
    {
        $data = $request->validate([
            'account_name' => 'required|string|max:150',
            'account_number' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:1000',
            'opening_balance' => 'nullable|numeric|min:0',
            'qr_code' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->hasFile('qr_code')) {
            $data['qr_code'] = $request->file('qr_code')->store('tenant/'.tenant('id').'/office-accounting/qr', 'public');
        }

        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['current_balance'] = $data['opening_balance'];
        $data['created_by'] = auth()->id();

        $account = OfficeAccount::create($data);

        // Give every new cash/bank account its OWN dedicated GL chart account,
        // so it can be tracked and reconciled separately across all modules.
        app(\App\Services\Finance\CashBankService::class)->ensureGlAccount($account);

        return back()->with('success', 'Cash/Bank account saved and linked to its own ledger account.');
    }

    public function updateAccount(Request $request, OfficeAccount $account)
    {
        $data = $request->validate([
            'account_name' => 'required|string|max:150',
            'account_number' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:1000',
            'opening_balance' => 'nullable|numeric|min:0',
            'qr_code' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->hasFile('qr_code')) {
            if ($account->qr_code) {
                Storage::disk('public')->delete($account->qr_code);
            }
            $data['qr_code'] = $request->file('qr_code')->store('tenant/'.tenant('id').'/office-accounting/qr', 'public');
        }

        if (!$account->transactions()->exists()) {
            $data['opening_balance'] = $data['opening_balance'] ?? 0;
            $data['current_balance'] = $data['opening_balance'];
        } else {
            unset($data['opening_balance']);
        }

        $account->update($data);

        return back()->with('success', 'Office account updated.');
    }

    public function destroyAccount(OfficeAccount $account)
    {
        if ($account->transactions()->exists()) {
            return back()->with('error', 'This account has transactions and cannot be deleted.');
        }

        if ($account->qr_code) {
            Storage::disk('public')->delete($account->qr_code);
        }

        $account->delete();

        return back()->with('success', 'Office account deleted.');
    }

    public function deposits()
    {
        return $this->transactionPage('deposit');
    }

    public function expenses()
    {
        return $this->transactionPage('expense');
    }

    public function storeTransaction(Request $request, string $type)
    {
        abort_unless(in_array($type, ['deposit', 'expense'], true), 404);

        $headType = $type === 'deposit' ? 'income' : 'expense';
        $data = $request->validate([
            'office_account_id' => [
                'required',
                Rule::exists('office_accounts', 'id')->where('tenant_id', tenant('id')),
            ],
            'office_voucher_head_id' => [
                'required',
                Rule::exists('office_voucher_heads', 'id')
                    ->where('tenant_id', tenant('id'))
                    ->where('type', $headType),
            ],
            'ref_no' => 'nullable|string|max:120',
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'pay_via' => 'required|string|max:80',
            'description' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:4096',
        ]);

        $txn = DB::transaction(function () use ($request, $data, $type) {
            $account = OfficeAccount::lockForUpdate()->findOrFail($data['office_account_id']);
            $amount = (float) $data['amount'];
            $newBalance = $type === 'deposit'
                ? (float) $account->current_balance + $amount
                : (float) $account->current_balance - $amount;

            if ($request->hasFile('attachment')) {
                $data['attachment'] = $request->file('attachment')->store('tenant/'.tenant('id').'/office-accounting/attachments', 'public');
            }

            $txn = OfficeTransaction::create($data + [
                'type' => $type,
                'debit' => $type === 'expense' ? $amount : 0,
                'credit' => $type === 'deposit' ? $amount : 0,
                'balance_after' => $newBalance,
                'created_by' => auth()->id(),
            ]);

            $account->update(['current_balance' => $newBalance]);

            return $txn;
        });

        // Phase 2: post a balanced journal entry to the General Ledger.
        $txn->load(['account', 'voucherHead']);
        $poster = app(\App\Services\Finance\LedgerPostingService::class);
        $type === 'deposit' ? $poster->postOfficeIncome($txn) : $poster->postOfficeExpense($txn);

        return back()->with('success', ucfirst($type).' saved and posted to the General Ledger.');
    }

    public function transactions()
    {
        $transactions = OfficeTransaction::with(['account', 'voucherHead'])
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(25);
        $totals = [
            'deposit' => OfficeTransaction::where('type', 'deposit')->sum('amount'),
            'expense' => OfficeTransaction::where('type', 'expense')->sum('amount'),
            'balance' => OfficeAccount::sum('current_balance'),
        ];

        return view('tenant.sms.admin.office_accounting.transactions', compact('transactions', 'totals'));
    }

    public function voucherHeads()
    {
        $heads = OfficeVoucherHead::orderBy('type')->orderBy('name')->paginate(20);

        return view('tenant.sms.admin.office_accounting.voucher_heads', compact('heads'));
    }

    public function storeVoucherHead(Request $request)
    {
        OfficeVoucherHead::create($request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|in:income,expense',
        ]));

        return back()->with('success', 'Voucher head saved.');
    }

    public function updateVoucherHead(Request $request, OfficeVoucherHead $head)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|in:income,expense',
        ]);

        if ($head->transactions()->exists() && $head->type !== $data['type']) {
            return back()->with('error', 'Voucher type cannot be changed after transactions are recorded.');
        }

        $head->update($data);

        return back()->with('success', 'Voucher head updated.');
    }

    public function destroyVoucherHead(OfficeVoucherHead $head)
    {
        if ($head->transactions()->exists()) {
            return back()->with('error', 'This voucher head has transactions and cannot be deleted.');
        }

        $head->delete();

        return back()->with('success', 'Voucher head deleted.');
    }

    private function transactionPage(string $type)
    {
        $headType = $type === 'deposit' ? 'income' : 'expense';
        $transactions = OfficeTransaction::with(['account', 'voucherHead'])
            ->where('type', $type)
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(20);
        $accounts = OfficeAccount::where('status', true)->orderBy('account_name')->get();
        $heads = OfficeVoucherHead::where('status', true)->where('type', $headType)->orderBy('name')->get();
        $totals = [
            'total' => OfficeTransaction::where('type', $type)->sum('amount'),
            'count' => OfficeTransaction::where('type', $type)->count(),
        ];

        return view('tenant.sms.admin.office_accounting.transactions_form', compact('transactions', 'accounts', 'heads', 'totals', 'type'));
    }
}
