@extends('tenant.sms.layouts.app')

@section('style') @include('tenant.sms.admin.office_accounting._styles') @endsection

@section('content')
<div class="office-shell">
    <div class="office-hero">
        <div class="office-title">
            <div class="office-icon"><i class="bi bi-list-ol"></i></div>
            <div><h3>Office Transactions</h3><p>Track deposits, expenses, debit, credit, and running balances.</p></div>
        </div>
        <a href="{{ route('admin.office-accounting.deposits') }}" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i> Add Transaction</a>
    </div>

    <x-alert />
    @include('tenant.sms.admin.office_accounting.partials.tabs', ['active' => 'transactions'])

    <div class="office-grid">
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-arrow-down-circle"></i></span><div><span>Total Deposit</span><strong>Rs. {{ number_format($totals['deposit'], 2) }}</strong></div></div>
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-arrow-up-circle"></i></span><div><span>Total Expense</span><strong>Rs. {{ number_format($totals['expense'], 2) }}</strong></div></div>
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-wallet2"></i></span><div><span>Office Balance</span><strong>Rs. {{ number_format($totals['balance'], 2) }}</strong></div></div>
    </div>

    <div class="office-panel">
        <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-ul"></i>All Transactions</h6></div>
        <div class="table-responsive">
            <table class="table office-table">
                <thead><tr><th class="ps-3">Account</th><th>Type</th><th>Voucher Head</th><th>Ref No</th><th>Pay Via</th><th>Amount</th><th>Dr</th><th>Cr</th><th>Balance</th><th>Date</th></tr></thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td class="ps-3 fw-bold">{{ $transaction->account?->account_name }}</td>
                            <td><span class="office-badge {{ $transaction->type === 'deposit' ? 'bg-success text-white' : 'bg-danger text-white' }}">{{ ucfirst($transaction->type) }}</span></td>
                            <td>{{ $transaction->voucherHead?->name }}</td>
                            <td>{{ $transaction->ref_no ?: '-' }}</td>
                            <td>{{ $transaction->pay_via ?: '-' }}</td>
                            <td class="fw-bold">Rs. {{ number_format($transaction->amount, 2) }}</td>
                            <td>Rs. {{ number_format($transaction->debit, 2) }}</td>
                            <td>Rs. {{ number_format($transaction->credit, 2) }}</td>
                            <td class="fw-bold">Rs. {{ number_format($transaction->balance_after, 2) }}</td>
                            <td>{{ bs_date($transaction->transaction_date, 'd M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="office-empty">No transactions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
