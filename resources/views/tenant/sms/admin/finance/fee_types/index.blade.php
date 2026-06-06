@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-tags-fill me-2 text-primary"></i>Fee Types & Groups</h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <a href="{{ route('admin.finance.fee-types.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> Add Fee Type
                    </a>
                    <a href="{{ route('admin.finance.fee-structure.index') }}" class="btn btn-outline-info btn-sm ms-1">
                        <i class="bi bi-grid-3x3 me-1"></i> Structure Matrix
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            {{-- Fee Types Table --}}
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-header bg-primary bg-opacity-10 border-0">
                    <h6 class="mb-0 fw-semibold text-primary">Fee Types</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Fee Name</th>
                                <th>Default Amt</th>
                                <th>Frequency</th>
                                <th>Category</th>
                                <th class="text-center">Recurring</th>
                                <th class="text-center">Discountable</th>
                                <th class="text-center">Advanceable</th>
                                <th>Ledger Account</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($feeTypes as $ft)
                            <tr>
                                <td class="fw-semibold">{{ $ft->name }}</td>
                                <td>Rs. {{ number_format($ft->amount, 2) }}</td>
                                <td><span class="badge bg-info text-dark">{{ $ft->frequency_label }}</span></td>
                                <td><span class="badge bg-secondary">{{ ucfirst($ft->fee_category ?? 'academic') }}</span></td>
                                <td class="text-center">{!! $ft->is_recurring ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-dash text-muted"></i>' !!}</td>
                                <td class="text-center">{!! $ft->is_discountable ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle text-danger"></i>' !!}</td>
                                <td class="text-center">{!! $ft->is_advanceable ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-dash text-muted"></i>' !!}</td>
                                <td class="text-muted small">{{ $ft->chartAccount?->code ?? '—' }}</td>
                                <td>
                                    <a href="{{ route('admin.finance.fee-types.edit', $ft->id) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form action="{{ route('admin.finance.fee-types.destroy', $ft->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Permanently delete fee type \'{{ addslashes($ft->name) }}\'?\n\nThis cannot be undone. Fee types used in existing invoices cannot be deleted.')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Permanently Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">No fee types found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Fee Groups --}}
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-warning bg-opacity-10 border-0 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold text-warning">Fee Groups</h6>
                    <button class="btn btn-sm btn-warning text-dark" data-bs-toggle="modal" data-bs-target="#addGroupModal">
                        <i class="bi bi-plus-circle me-1"></i>New Group
                    </button>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Group Name</th>
                                <th>Fee Items</th>
                                <th>Total Amount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($feeGroups as $grp)
                            <tr>
                                <td class="fw-semibold">{{ $grp->name }}</td>
                                <td>
                                    @foreach($grp->itemsWithType as $item)
                                        <span class="badge bg-light text-dark border me-1">{{ $item->feeType?->name }} — Rs. {{ number_format($item->amount, 2) }}</span>
                                    @endforeach
                                </td>
                                <td>Rs. {{ number_format($grp->total_amount, 2) }}</td>
                                <td>
                                    @if($grp->status == 1)<span class="badge bg-success">Active</span>@else<span class="badge bg-secondary">Inactive</span>@endif
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm btn-outline-primary edit-group-btn"
                                            data-id="{{ $grp->id }}"
                                            data-name="{{ $grp->name }}"
                                            data-description="{{ $grp->description }}"
                                            data-bs-toggle="modal" data-bs-target="#editGroupModal"
                                            title="Edit Group">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('admin.finance.fee-groups.destroy', $grp) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Delete fee group \'{{ $grp->name }}\'?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">No fee groups found. <a href="{{ route('admin.fee_group.add') }}">Create one →</a></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

{{-- Add Group Modal --}}
<div class="modal fade" id="addGroupModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('admin.finance.fee-groups.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Create Fee Group</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Group Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Annual Package, Term 1 Fees" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control">
                    </div>
                    <hr>
                    <h6 class="fw-semibold mb-2">Add Fee Types to This Group</h6>
                    <div id="groupItemRows">
                        <div class="row g-2 mb-2 group-item-row">
                            <div class="col-6">
                                <select name="fee_type_ids[]" class="form-select form-select-sm">
                                    <option value="">— Select Fee Type —</option>
                                    @foreach($feeTypes as $ft)
                                        <option value="{{ $ft->id }}" data-amount="{{ $ft->amount }}">{{ $ft->name }} (Rs. {{ number_format($ft->amount,2) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-3">
                                <input type="number" name="amounts[]" class="form-control form-control-sm" placeholder="Amount" step="0.01" min="0">
                            </div>
                            <div class="col-3">
                                <input type="date" name="due_dates[]" class="form-control form-control-sm" placeholder="Due Date">
                            </div>
                        </div>
                    </div>
                    <button type="button" id="addGroupRow" class="btn btn-sm btn-outline-secondary mt-1">
                        <i class="bi bi-plus me-1"></i>Add Another Fee Type
                    </button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning text-dark">Create Group</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Edit Group Modal --}}
<div class="modal fade" id="editGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editGroupForm" method="POST">
            @csrf @method('PUT')
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Edit Fee Group</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Group Name</label>
                        <input type="text" name="name" id="editGroupName" class="form-control" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" id="editGroupDesc" class="form-control">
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
// Auto-fill amount when fee type is selected
document.addEventListener('change', function(e) {
    if (e.target.matches('select[name="fee_type_ids[]"]')) {
        const amount = e.target.selectedOptions[0]?.dataset.amount;
        const row = e.target.closest('.group-item-row');
        if (amount && row) {
            row.querySelector('input[name="amounts[]"]').value = amount;
        }
    }
});

document.getElementById('addGroupRow')?.addEventListener('click', function() {
    const template = document.querySelector('.group-item-row').cloneNode(true);
    template.querySelectorAll('select, input').forEach(el => el.value = '');
    document.getElementById('groupItemRows').appendChild(template);
});

const feeGroupBaseUrl = '{{ url("admin/finance/fee-groups") }}';

document.querySelectorAll('.edit-group-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('editGroupForm').action = feeGroupBaseUrl + '/' + btn.dataset.id;
        document.getElementById('editGroupName').value = btn.dataset.name;
        document.getElementById('editGroupDesc').value = btn.dataset.description || '';
    });
});
</script>
@endsection
