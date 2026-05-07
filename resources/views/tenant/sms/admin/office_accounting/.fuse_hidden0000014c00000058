@extends('tenant.sms.layouts.app')

@section('style') @include('tenant.sms.admin.office_accounting._styles') @endsection

@section('content')
<div class="office-shell">
    <div class="office-hero">
        <div class="office-title">
            <div class="office-icon"><i class="bi bi-wallet2"></i></div>
            <div>
                <h3>Office Accounting</h3>
                <p>Manage bank and cash accounts with optional QR payment images.</p>
            </div>
        </div>
        <a href="{{ route('admin.office-accounting.deposits') }}" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i> New Deposit</a>
    </div>

    <x-alert />
    @include('tenant.sms.admin.office_accounting.partials.tabs', ['active' => 'accounts'])

    <div class="office-grid">
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-bank"></i></span><div><span>Accounts</span><strong>{{ number_format($totals['accounts']) }}</strong></div></div>
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-cash-stack"></i></span><div><span>Current Balance</span><strong>Rs. {{ number_format($totals['balance'], 2) }}</strong></div></div>
        <div class="office-stat"><span class="stat-icon"><i class="bi bi-qr-code"></i></span><div><span>QR Enabled</span><strong>{{ number_format($totals['qr']) }}</strong></div></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-5">
            <form method="POST" action="{{ route('admin.office-accounting.accounts.store') }}" enctype="multipart/form-data" class="office-panel">
                @csrf
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-pencil-square"></i>Create Account</h6></div>
                <div class="panel-body">
                    <div class="mb-3"><label class="form-label">Account Name *</label><input name="account_name" class="form-control" value="{{ old('account_name') }}" required></div>
                    <div class="mb-3"><label class="form-label">Account Number</label><input name="account_number" class="form-control" value="{{ old('account_number') }}"></div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control">{{ old('description') }}</textarea></div>
                    <div class="mb-3"><label class="form-label">Opening Balance</label><input name="opening_balance" type="number" min="0" step="0.01" class="form-control" value="{{ old('opening_balance', 0) }}"></div>
                    <div class="mb-4"><label class="form-label">Bank QR Image</label><input name="qr_code" type="file" accept="image/*" class="form-control"><div class="form-text">Optional. Upload QR for bank or wallet payment.</div></div>
                    <button class="btn btn-success w-100"><i class="bi bi-save me-1"></i>Save Account</button>
                </div>
            </form>
        </div>
        <div class="col-xl-7">
            <div class="office-panel">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-ul"></i>Account List</h6></div>
                <div class="table-responsive">
                    <table class="table office-table">
                        <thead><tr><th class="ps-3">Account</th><th>Number</th><th>Balance</th><th>QR</th><th class="text-end pe-3">Action</th></tr></thead>
                        <tbody>
                            @forelse($accounts as $account)
                                <tr>
                                    <td class="ps-3 fw-bold">{{ $account->account_name }}<div class="small text-muted">{{ $account->description }}</div></td>
                                    <td>{{ $account->account_number ?: '-' }}</td>
                                    <td class="fw-bold">Rs. {{ number_format($account->current_balance, 2) }}</td>
                                    <td>@if($account->qr_code_url)<img src="{{ $account->qr_code_url }}" class="qr-thumb" alt="QR">@else<span class="text-muted">No QR</span>@endif</td>
                                    <td class="text-end pe-3">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editAccount{{ $account->id }}"><i class="bi bi-pencil"></i></button>
                                        <form method="POST" action="{{ route('admin.office-accounting.accounts.destroy', $account) }}" class="d-inline" onsubmit="return confirm('Delete this account?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                        <div class="modal fade text-start" id="editAccount{{ $account->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                                <form method="POST" action="{{ route('admin.office-accounting.accounts.update', $account) }}" enctype="multipart/form-data" class="modal-content">
                                                    @csrf @method('PUT')
                                                    <div class="modal-header"><h5 class="modal-title">Edit Account</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                    <div class="modal-body">
                                                        <div class="row g-3">
                                                            <div class="col-md-6"><label class="form-label">Account Name *</label><input name="account_name" class="form-control" value="{{ $account->account_name }}" required></div>
                                                            <div class="col-md-6"><label class="form-label">Account Number</label><input name="account_number" class="form-control" value="{{ $account->account_number }}"></div>
                                                            <div class="col-md-6"><label class="form-label">Opening Balance</label><input name="opening_balance" type="number" min="0" step="0.01" class="form-control" value="{{ $account->opening_balance }}" {{ $account->transactions()->exists() ? 'disabled' : '' }}></div>
                                                            <div class="col-md-6"><label class="form-label">Replace QR Image</label><input name="qr_code" type="file" accept="image/*" class="form-control"></div>
                                                            <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control">{{ $account->description }}</textarea></div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Update Account</button></div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="office-empty">No office accounts found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3">{{ $accounts->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
