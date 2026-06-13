@extends('tenant.sms.layouts.app')

@section('style') @include('tenant.sms.admin.office_accounting._styles') @endsection

@php
    $isDeposit = $type === 'deposit';
    $title = $isDeposit ? 'New Deposit' : 'New Expense';
    $active = $isDeposit ? 'deposits' : 'expenses';
@endphp

@section('content')
<div class="office-shell">
    <div class="office-hero">
        <div class="office-title">
            <div class="office-icon"><i class="bi {{ $isDeposit ? 'bi-arrow-down-circle' : 'bi-arrow-up-circle' }}"></i></div>
            <div>
                <h3>{{ $title }}</h3>
                <p>{{ $isDeposit ? 'Record income received by the office.' : 'Record office expenses and deductions.' }}</p>
            </div>
        </div>
        <a href="{{ route('admin.office-accounting.transactions') }}" class="btn btn-success"><i class="bi bi-list-ol me-1"></i> All Transactions</a>
    </div>

    <x-alert />
    @include('tenant.sms.admin.office_accounting.partials.tabs', ['active' => $active])

    <div class="office-grid">
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-receipt"></i></span><div><span>{{ $isDeposit ? 'Deposits' : 'Expenses' }}</span><strong>{{ number_format($totals['count']) }}</strong></div></div>
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-cash"></i></span><div><span>Total Amount</span><strong>Rs. {{ number_format($totals['total'], 2) }}</strong></div></div>
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-calendar2-check"></i></span><div><span>Today</span><strong>{{ bs_date(now(), 'd M Y') }}</strong></div></div>
    </div>

    <div class="office-panel mb-4">
        <div class="panel-head"><h6 class="panel-title"><i class="bi bi-pencil-square"></i>Add {{ $isDeposit ? 'Deposit' : 'Expense' }}</h6></div>
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.office-accounting.transactions.store', $type) }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-md-6"><label class="form-label">Account *</label><select name="office_account_id" class="form-select" required><option value="">Select</option>@foreach($accounts as $account)<option value="{{ $account->id }}">{{ $account->account_name }} - Rs. {{ number_format($account->current_balance, 2) }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Voucher Head *</label><select name="office_voucher_head_id" class="form-select" required><option value="">Select</option>@foreach($heads as $head)<option value="{{ $head->id }}">{{ $head->name }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label">Ref No</label><input name="ref_no" class="form-control" value="{{ old('ref_no') }}"></div>
                <div class="col-md-4"><label class="form-label">Amount *</label><input name="amount" type="number" min="0.01" step="0.01" class="form-control" value="{{ old('amount') }}" required></div>
                <div class="col-md-4"><label class="form-label">Date *</label><input name="transaction_date" type="date" class="form-control" value="{{ old('transaction_date', now()->toDateString()) }}" required></div>
                <div class="col-md-4"><label class="form-label">Pay Via *</label><select name="pay_via" class="form-select" required><option value="">Select</option><option>Cash</option><option>Cheque</option><option>Bank Transfer</option><option>QR Payment</option><option>Card</option><option>Online</option></select></div>
                <div class="col-md-8"><label class="form-label">Attachment</label><input name="attachment" type="file" class="form-control"></div>
                <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control">{{ old('description') }}</textarea></div>
                <div class="col-md-4"><button class="btn btn-success w-100"><i class="bi bi-save me-1"></i>Save {{ $isDeposit ? 'Deposit' : 'Expense' }}</button></div>
            </form>
        </div>
    </div>

    <div class="office-panel">
        <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-ul"></i>{{ $isDeposit ? 'Deposit' : 'Expense' }} List</h6></div>
        <div class="table-responsive">
            <table class="table office-table">
                <thead><tr><th class="ps-3">Account</th><th>Voucher Head</th><th>Ref No</th><th>Description</th><th>Pay Via</th><th>Amount</th><th>Date</th><th>Attachment</th></tr></thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td class="ps-3 fw-bold">{{ $transaction->account?->account_name }}</td>
                            <td>{{ $transaction->voucherHead?->name }}</td>
                            <td>{{ $transaction->ref_no ?: '-' }}</td>
                            <td>{{ $transaction->description ?: '-' }}</td>
                            <td>{{ $transaction->pay_via ?: '-' }}</td>
                            <td class="fw-bold">Rs. {{ number_format($transaction->amount, 2) }}</td>
                            <td>{{ bs_date($transaction->transaction_date, 'd M Y') }}</td>
                            <td>@if($transaction->attachment_url)<a href="{{ $transaction->attachment_url }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>@else<span class="text-muted">-</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="office-empty">No {{ strtolower($title) }} records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
