@extends('tenant.sms.layouts.app')
@php $header_title = 'Hostels'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-buildings me-2 text-primary"></i>Hostels</h4>
            <p class="text-muted small mb-0">Manage hostel buildings and their wardens</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addHostelModal">
            <i class="bi bi-plus-lg me-1"></i>Add Hostel
        </button>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Warden</th>
                            <th>Warden Phone</th>
                            <th>Rooms</th>
                            <th>Occupied</th>
                            <th>Status</th>
                            <th class="text-center pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($hostels as $hostel)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td class="fw-semibold">{{ $hostel->name }}</td>
                            <td>
                                @php
                                    $typeColors = ['Boys' => 'primary', 'Girls' => 'danger', 'Mixed' => 'success', 'Staff' => 'warning'];
                                    $tc = $typeColors[$hostel->type] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $tc }} bg-opacity-15 text-{{ $tc }}">{{ $hostel->type }}</span>
                            </td>
                            <td>{{ $hostel->warden_name ?? '—' }}</td>
                            <td>{{ $hostel->warden_phone ?? '—' }}</td>
                            <td>{{ $hostel->rooms_count }}</td>
                            <td>{{ $hostel->allotments_count }}</td>
                            <td>
                                <span class="badge {{ $hostel->is_active ? 'bg-success' : 'bg-secondary' }} bg-opacity-85">
                                    {{ $hostel->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-center pe-4">
                                <button class="btn btn-sm btn-outline-primary px-2 btn-edit-hostel"
                                    data-id="{{ $hostel->id }}"
                                    data-name="{{ $hostel->name }}"
                                    data-type="{{ $hostel->type }}"
                                    data-warden_name="{{ $hostel->warden_name }}"
                                    data-warden_phone="{{ $hostel->warden_phone }}"
                                    data-address="{{ $hostel->address }}"
                                    data-capacity="{{ $hostel->capacity }}"
                                    data-is_active="{{ $hostel->is_active ? 1 : 0 }}"
                                    data-bs-toggle="modal" data-bs-target="#editHostelModal">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-building fs-2 d-block mb-2"></i>No hostels added yet
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add Hostel Modal --}}
<div class="modal fade" id="addHostelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Hostel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.hostel.hostels.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Hostel Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g. Boys Hostel Block A">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required>
                                <option value="Boys">Boys</option>
                                <option value="Girls">Girls</option>
                                <option value="Mixed">Mixed</option>
                                <option value="Staff">Staff</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Warden Name</label>
                            <input type="text" name="warden_name" class="form-control" placeholder="Warden full name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Warden Phone</label>
                            <input type="text" name="warden_phone" class="form-control" placeholder="e.g. 9800000000">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Address</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Hostel address"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="is_active" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Hostel Modal --}}
<div class="modal fade" id="editHostelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-fill me-2 text-primary"></i>Edit Hostel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editHostelForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Hostel Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_hostel_name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
                            <select name="type" id="edit_hostel_type" class="form-select" required>
                                <option value="Boys">Boys</option>
                                <option value="Girls">Girls</option>
                                <option value="Mixed">Mixed</option>
                                <option value="Staff">Staff</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Warden Name</label>
                            <input type="text" name="warden_name" id="edit_warden_name" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Warden Phone</label>
                            <input type="text" name="warden_phone" id="edit_warden_phone" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Address</label>
                            <textarea name="address" id="edit_hostel_address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="is_active" id="edit_hostel_active" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.querySelectorAll('.btn-edit-hostel').forEach(btn => {
    btn.addEventListener('click', function () {
        const d = this.dataset;
        document.getElementById('editHostelForm').action = '/admin/hostel/hostel/' + d.id;
        document.getElementById('edit_hostel_name').value = d.name;
        document.getElementById('edit_hostel_type').value = d.type;
        document.getElementById('edit_warden_name').value = d.warden_name || '';
        document.getElementById('edit_warden_phone').value = d.warden_phone || '';
        document.getElementById('edit_hostel_address').value = d.address || '';
        document.getElementById('edit_hostel_active').value = d.is_active;
    });
});
</script>
@endpush
@endsection
