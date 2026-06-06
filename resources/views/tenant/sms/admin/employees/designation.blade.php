@extends('tenant.sms.layouts.app')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="mb-0 fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-person-badge-fill text-primary"></i> Designations
        </h4>
        <div class="text-muted small">Manage employee designations / job titles</div>
    </div>
</div>

<x-alert />

<div class="row g-4">
    {{-- ── LEFT: Add / Edit Form ──────────────────────────────────── --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center gap-2"
                 style="border-left: 4px solid #ef4444;">
                <i class="bi bi-plus-circle-fill text-danger"></i>
                <span class="fw-semibold" id="form-title">Add Designation</span>
            </div>
            <div class="card-body">
                <form id="desig-form"
                      method="POST"
                      action="{{ route('admin.employees.designation.store') }}">
                    @csrf
                    <span id="method-field"></span>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Designation Name <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="name"
                               id="desig-name"
                               class="form-control @error('name') is-invalid @enderror"
                               placeholder="e.g. Principal, Teacher, Clerk…"
                               value="{{ old('name') }}"
                               required maxlength="120">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-save me-1"></i>
                            <span id="btn-label">Save</span>
                        </button>
                        <button type="button"
                                id="btn-cancel"
                                class="btn btn-outline-secondary d-none"
                                onclick="resetForm()">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ── RIGHT: Designation List ─────────────────────────────────── --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between"
                 style="border-left: 4px solid #3b82f6;">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-list-ul text-primary"></i>
                    <span class="fw-semibold">Designation List</span>
                </div>
                <span class="badge bg-primary bg-opacity-10 text-primary">
                    {{ $designations->count() }} total
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4" width="60">Sl</th>
                                <th>Name</th>
                                <th class="text-center pe-4" width="140">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($designations as $key => $desig)
                                <tr>
                                    <td class="ps-4 text-muted small">{{ $key + 1 }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                                 style="width:30px;height:30px;background:rgba(59,130,246,.1);color:#3b82f6;">
                                                <i class="bi bi-person-badge" style="font-size:.8rem;"></i>
                                            </div>
                                            <span class="fw-semibold small">{{ $desig->name }}</span>
                                        </div>
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary border p-1 px-2"
                                                    style="border-radius:6px;"
                                                    onclick="editItem({{ $desig->id }}, '{{ addslashes($desig->name) }}')"
                                                    title="Edit">
                                                <i class="bi bi-pencil" style="font-size:.85rem;"></i>
                                            </button>

                                            <x-confirm-modal
                                                :action="route('admin.employees.designation.destroy', $desig->id)"
                                                :message="'Delete designation &quot;' . $desig->name . '&quot;? Employees with this designation will lose their designation assignment.'"
                                                method="DELETE">
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger border p-1 px-2"
                                                        style="border-radius:6px;"
                                                        title="Delete">
                                                    <i class="bi bi-trash3" style="font-size:.85rem;"></i>
                                                </button>
                                            </x-confirm-modal>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-muted">
                                        <i class="bi bi-person-badge d-block mb-2" style="font-size:2rem;opacity:.3;"></i>
                                        <div class="small fw-semibold">No designations yet</div>
                                        <div style="font-size:.78rem;">Add your first designation using the form on the left.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const storeUrl   = '{{ route('admin.employees.designation.store') }}';
const updateBase = '{{ url('admin/employees/designation') }}/';

function editItem(id, name) {
    document.getElementById('desig-name').value = name;
    document.getElementById('form-title').textContent = 'Edit Designation';
    document.getElementById('btn-label').textContent = 'Update';
    document.getElementById('btn-cancel').classList.remove('d-none');

    const form = document.getElementById('desig-form');
    form.action = updateBase + id;

    document.getElementById('method-field').innerHTML =
        '<input type="hidden" name="_method" value="PUT">';

    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    document.getElementById('desig-name').focus();
}

function resetForm() {
    document.getElementById('desig-name').value = '';
    document.getElementById('form-title').textContent = 'Add Designation';
    document.getElementById('btn-label').textContent = 'Save';
    document.getElementById('btn-cancel').classList.add('d-none');
    document.getElementById('method-field').innerHTML = '';
    document.getElementById('desig-form').action = storeUrl;
}
</script>
@endpush
@endsection
