@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-calendar-range me-2 text-success"></i>Fiscal Years</h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFiscalYearModal">
                        <i class="bi bi-plus-circle me-1"></i> Add Fiscal Year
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
                                <th>Name</th>
                                <th>B.S. Label</th>
                                <th>Start Date (A.D.)</th>
                                <th>End Date (A.D.)</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($fiscalYears as $fy)
                            <tr>
                                <td class="fw-semibold">{{ $fy->name }}</td>
                                <td>{{ $fy->bs_label ?? '—' }}</td>
                                <td>{{ $fy->start_date->format('Y-m-d') }}</td>
                                <td>{{ $fy->end_date->format('Y-m-d') }}</td>
                                <td>
                                    @if($fy->is_current)
                                        <span class="badge bg-success">Current</span>
                                    @endif
                                    @if($fy->is_locked)
                                        <span class="badge bg-dark">Locked</span>
                                    @endif
                                </td>
                                <td>
                                    @if($fy->is_locked)
                                        <form action="{{ route('admin.finance.fiscal-years.unlock', $fy->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-warning" title="Unlock"><i class="bi bi-unlock"></i></button>
                                        </form>
                                    @else
                                        <button class="btn btn-sm btn-outline-primary edit-fy-btn"
                                            data-id="{{ $fy->id }}"
                                            data-name="{{ $fy->name }}"
                                            data-start="{{ $fy->start_date->format('Y-m-d') }}"
                                            data-end="{{ $fy->end_date->format('Y-m-d') }}"
                                            data-bs-label="{{ $fy->bs_label }}"
                                            data-is-current="{{ $fy->is_current ? '1' : '0' }}"
                                            data-bs-toggle="modal" data-bs-target="#editFiscalYearModal">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('admin.finance.fiscal-years.lock', $fy->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-dark" title="Lock"><i class="bi bi-lock"></i></button>
                                        </form>
                                        <form action="{{ route('admin.finance.fiscal-years.destroy', $fy->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this fiscal year?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No fiscal years configured. Create one to start.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-3 mt-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-2"><i class="bi bi-info-circle me-1"></i> Nepal Fiscal Year Reference</h6>
                    <p class="text-muted mb-0 small">
                        The Nepal government fiscal year runs from <strong>Shrawan 1</strong> (mid-July) to <strong>Ashadh end</strong> (mid-July next year).
                        The academic year typically runs from <strong>Baisakh</strong> (mid-April) to <strong>Chaitra</strong> (mid-April next year).
                        Configure both to ensure your financial reports and student billing are correctly separated.
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

{{-- Add Fiscal Year Modal --}}
<div class="modal fade" id="addFiscalYearModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.finance.fiscal-years.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Fiscal Year</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. FY 2082/83" required>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label">Start Date (A.D.) <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">End Date (A.D.) <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">B.S. Label</label>
                        <input type="text" name="bs_label" class="form-control" placeholder="e.g. 2082/2083">
                        <small class="text-muted">Auto-generated if left blank</small>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_current" value="1" class="form-check-input" id="addIsCurrent">
                        <label class="form-check-label" for="addIsCurrent">Set as current fiscal year</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Edit Fiscal Year Modal --}}
<div class="modal fade" id="editFiscalYearModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editFyForm" method="POST">
            @csrf @method('PUT')
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Edit Fiscal Year</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" id="editFyName" class="form-control" required>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label">Start Date (A.D.)</label>
                            <input type="date" name="start_date" id="editFyStart" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">End Date (A.D.)</label>
                            <input type="date" name="end_date" id="editFyEnd" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">B.S. Label</label>
                        <input type="text" name="bs_label" id="editFyBsLabel" class="form-control">
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_current" value="1" id="editFyIsCurrent" class="form-check-input">
                        <label class="form-check-label" for="editFyIsCurrent">Set as current fiscal year</label>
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
document.querySelectorAll('.edit-fy-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('editFyForm').action = '{{ url("admin/finance/fiscal-years") }}/' + btn.dataset.id;
        document.getElementById('editFyName').value = btn.dataset.name;
        document.getElementById('editFyStart').value = btn.dataset.start;
        document.getElementById('editFyEnd').value = btn.dataset.end;
        document.getElementById('editFyBsLabel').value = btn.dataset.bsLabel;
        document.getElementById('editFyIsCurrent').checked = btn.dataset.isCurrent === '1';
    });
});
</script>
@endsection
