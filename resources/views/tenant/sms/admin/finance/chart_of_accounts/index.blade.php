@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-journal-text me-2 text-primary"></i>Chart of Accounts</h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAccountModal">
                        <i class="bi bi-plus-circle me-1"></i> Add Account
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

            @php
                $types = ['asset' => 'Assets', 'liability' => 'Liabilities', 'equity' => 'Equity', 'revenue' => 'Revenue', 'expense' => 'Expenses'];
                $colors = ['asset' => 'primary', 'liability' => 'danger', 'equity' => 'success', 'revenue' => 'info', 'expense' => 'warning'];
            @endphp

            @foreach($types as $type => $label)
                @php $typeAccounts = $accounts->where('type', $type); @endphp
                @if($typeAccounts->isNotEmpty())
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-{{ $colors[$type] }} bg-opacity-10 border-0">
                        <h6 class="mb-0 fw-semibold text-{{ $colors[$type] }}">{{ $label }}</h6>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="100">Code</th>
                                    <th>Account Name</th>
                                    <th>Description</th>
                                    <th width="80">System</th>
                                    <th width="80">Status</th>
                                    <th width="100">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($typeAccounts as $account)
                                <tr>
                                    <td><code>{{ $account->code }}</code></td>
                                    <td class="fw-semibold">{{ $account->name }}</td>
                                    <td class="text-muted">{{ $account->description ?? '—' }}</td>
                                    <td>
                                        @if($account->is_system)
                                            <span class="badge bg-secondary">System</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($account->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        @unless($account->is_system)
                                            <button class="btn btn-sm btn-outline-primary edit-account-btn"
                                                data-id="{{ $account->id }}"
                                                data-name="{{ $account->name }}"
                                                data-description="{{ $account->description }}"
                                                data-is-active="{{ $account->is_active }}"
                                                data-bs-toggle="modal" data-bs-target="#editAccountModal">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form action="{{ route('admin.finance.chart-of-accounts.destroy', $account) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this account?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endunless
                                    </td>
                                </tr>
                                    @foreach($account->children as $child)
                                    <tr class="table-light">
                                        <td class="ps-4"><code>{{ $child->code }}</code></td>
                                        <td class="ps-4">↳ {{ $child->name }}</td>
                                        <td class="text-muted">{{ $child->description ?? '—' }}</td>
                                        <td>@if($child->is_system)<span class="badge bg-secondary">System</span>@endif</td>
                                        <td>@if($child->is_active)<span class="badge bg-success">Active</span>@else<span class="badge bg-secondary">Inactive</span>@endif</td>
                                        <td>
                                            @unless($child->is_system)
                                                <form action="{{ route('admin.finance.chart-of-accounts.destroy', $child) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete?')">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                                </form>
                                            @endunless
                                        </td>
                                    </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            @endforeach
        </div>
    </div>
</main>

{{-- Add Account Modal --}}
<div class="modal fade" id="addAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.finance.chart-of-accounts.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" placeholder="e.g. 1030" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Account Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="asset">Asset</option>
                            <option value="liability">Liability</option>
                            <option value="equity">Equity</option>
                            <option value="revenue">Revenue</option>
                            <option value="expense">Expense</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Parent Account</label>
                        <select name="parent_id" class="form-select">
                            <option value="">— None (Top Level) —</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Account</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Edit Account Modal --}}
<div class="modal fade" id="editAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editAccountForm" method="POST">
            @csrf @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Account Name</label>
                        <input type="text" name="name" id="editName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" id="editDescription" class="form-control">
                    </div>
                    <div class="form-check mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" id="editIsActive" class="form-check-input">
                        <label class="form-check-label" for="editIsActive">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.edit-account-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('editAccountForm').action = '{{ url("admin/finance/chart-of-accounts") }}/' + btn.dataset.id;
        document.getElementById('editName').value = btn.dataset.name;
        document.getElementById('editDescription').value = btn.dataset.description;
        document.getElementById('editIsActive').checked = btn.dataset.isActive === '1';
    });
});
</script>
@endsection
