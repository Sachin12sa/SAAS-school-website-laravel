@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-credit-card-2-front me-2 text-warning"></i>Payment Methods</h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addMethodModal">
                        <i class="bi bi-plus-circle me-1"></i> Map Payment Method
                    </button>
                    <a href="{{ route('admin.finance.setup.index') }}" class="btn btn-outline-secondary btn-sm ms-1">
                        <i class="bi bi-arrow-left me-1"></i> Setup
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Method Key</th>
                                <th>Display Name</th>
                                <th>Ledger Account</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($methods as $m)
                            <tr>
                                <td><code>{{ $m->method_key }}</code></td>
                                <td class="fw-semibold">{{ $m->display_name }}</td>
                                <td>
                                    <span class="text-muted">{{ $m->chartAccount->code }}</span>
                                    — {{ $m->chartAccount->name }}
                                </td>
                                <td>
                                    @if($m->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <form action="{{ route('admin.finance.payment-methods.destroy', $m) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this mapping?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No payment methods mapped. Add mappings to link payment channels to ledger accounts.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-3 mt-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-2"><i class="bi bi-info-circle me-1"></i> How This Works</h6>
                    <p class="text-muted mb-0 small">
                        Each payment method (Cash, eSewa, Khalti, Bank Transfer, etc.) is linked to a specific asset account in your Chart of Accounts.
                        When a payment is collected, the system automatically routes funds to the correct ledger account for accurate financial reporting.
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

{{-- Add Method Modal --}}
<div class="modal fade" id="addMethodModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.finance.payment-methods.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Map Payment Method</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Method Key <span class="text-danger">*</span></label>
                        <select name="method_key" class="form-select" required>
                            <option value="">— Select —</option>
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                            <option value="khalti">Khalti</option>
                            <option value="esewa">eSewa</option>
                            <option value="connectips">ConnectIPS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Display Name <span class="text-danger">*</span></label>
                        <input type="text" name="display_name" class="form-control" placeholder="e.g. Cash Counter" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ledger Account <span class="text-danger">*</span></label>
                        <select name="chart_account_id" class="form-select" required>
                            <option value="">— Select Asset Account —</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="0" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Mapping</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
