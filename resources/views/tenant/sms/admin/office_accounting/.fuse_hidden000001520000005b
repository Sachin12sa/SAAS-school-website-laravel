@extends('tenant.sms.layouts.app')

@section('style') @include('tenant.sms.admin.office_accounting._styles') @endsection

@section('content')
<div class="office-shell">
    <div class="office-hero">
        <div class="office-title">
            <div class="office-icon"><i class="bi bi-tags"></i></div>
            <div><h3>Voucher Heads</h3><p>Create income and expense categories for office transactions.</p></div>
        </div>
        <a href="{{ route('admin.office-accounting.accounts') }}" class="btn btn-success"><i class="bi bi-wallet2 me-1"></i> Accounts</a>
    </div>

    <x-alert />
    @include('tenant.sms.admin.office_accounting.partials.tabs', ['active' => 'voucher-heads'])

    <div class="row g-4">
        <div class="col-xl-5">
            <form method="POST" action="{{ route('admin.office-accounting.voucher-heads.store') }}" class="office-panel">
                @csrf
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-pencil-square"></i>Add Voucher Head</h6></div>
                <div class="panel-body">
                    <div class="mb-3"><label class="form-label">Name *</label><input name="name" class="form-control" required></div>
                    <div class="mb-4"><label class="form-label">Type *</label><select name="type" class="form-select" required><option value="">Select</option><option value="income">Income</option><option value="expense">Expense</option></select></div>
                    <button class="btn btn-success w-100"><i class="bi bi-save me-1"></i>Save Voucher Head</button>
                </div>
            </form>
        </div>
        <div class="col-xl-7">
            <div class="office-panel">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-ul"></i>Voucher Head List</h6></div>
                <div class="table-responsive">
                    <table class="table office-table">
                        <thead><tr><th class="ps-3">Name</th><th>Type</th><th class="text-end pe-3">Action</th></tr></thead>
                        <tbody>
                            @forelse($heads as $head)
                                <tr>
                                    <td class="ps-3 fw-bold">{{ $head->name }}</td>
                                    <td><span class="office-badge {{ $head->type === 'income' ? 'bg-success text-white' : 'bg-danger text-white' }}">{{ ucfirst($head->type) }}</span></td>
                                    <td class="text-end pe-3">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editHead{{ $head->id }}"><i class="bi bi-pencil"></i></button>
                                        <form method="POST" action="{{ route('admin.office-accounting.voucher-heads.destroy', $head) }}" class="d-inline" onsubmit="return confirm('Delete this voucher head?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                        <div class="modal fade text-start" id="editHead{{ $head->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <form method="POST" action="{{ route('admin.office-accounting.voucher-heads.update', $head) }}" class="modal-content">
                                                    @csrf @method('PUT')
                                                    <div class="modal-header"><h5 class="modal-title">Edit Voucher Head</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                    <div class="modal-body">
                                                        <div class="mb-3"><label class="form-label">Name *</label><input name="name" class="form-control" value="{{ $head->name }}" required></div>
                                                        <div><label class="form-label">Type *</label><select name="type" class="form-select" required><option value="income" @selected($head->type === 'income')>Income</option><option value="expense" @selected($head->type === 'expense')>Expense</option></select></div>
                                                    </div>
                                                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Update Voucher Head</button></div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="office-empty">No voucher heads found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3">{{ $heads->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
