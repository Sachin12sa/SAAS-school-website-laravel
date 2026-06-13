@extends('tenant.sms.layouts.app')
@php $header_title = 'Buses'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-bus-front-fill me-2 text-primary"></i>Buses</h4>
            <p class="text-muted small mb-0">Manage all school buses, drivers and conductors</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addBusModal">
            <i class="bi bi-plus-lg me-1"></i>Add Bus
        </button>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Main Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Bus Number</th>
                            <th>Model</th>
                            <th>Capacity</th>
                            <th>Driver</th>
                            <th>Driver Phone</th>
                            <th>Conductor</th>
                            <th>Insurance Expiry</th>
                            <th>Status</th>
                            <th class="text-center pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($buses as $bus)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td class="fw-semibold">{{ $bus->bus_number }}</td>
                            <td>{{ $bus->model ?? '—' }}</td>
                            <td>{{ $bus->capacity }}</td>
                            <td>{{ $bus->driver_name ?? '—' }}</td>
                            <td>{{ $bus->driver_phone ?? '—' }}</td>
                            <td>{{ $bus->conductor_name ?? '—' }}</td>
                            <td>
                                @if($bus->insurance_expiry)
                                    @php $exp = \Carbon\Carbon::parse($bus->insurance_expiry); @endphp
                                    <span class="badge {{ $exp->isPast() ? 'bg-danger' : 'bg-success' }} bg-opacity-85">
                                        {{ bs_date($exp, 'd M Y') }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $bus->status ? 'bg-success' : 'bg-secondary' }} bg-opacity-85">
                                    {{ $bus->status ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-center pe-4">
                                <button class="btn btn-sm btn-outline-primary px-2 me-1 btn-edit-bus"
                                    data-id="{{ $bus->id }}"
                                    data-bus_number="{{ $bus->bus_number }}"
                                    data-model="{{ $bus->model }}"
                                    data-capacity="{{ $bus->capacity }}"
                                    data-driver_name="{{ $bus->driver_name }}"
                                    data-driver_phone="{{ $bus->driver_phone }}"
                                    data-conductor_name="{{ $bus->conductor_name }}"
                                    data-conductor_phone="{{ $bus->conductor_phone }}"
                                    data-insurance_expiry="{{ $bus->insurance_expiry }}"
                                    data-status="{{ $bus->status }}"
                                    data-bs-toggle="modal" data-bs-target="#editBusModal">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                                <form action="{{ route('admin.transport.bus.destroy', $bus->id) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this bus?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger px-2">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-bus-front fs-2 d-block mb-2"></i>No buses added yet
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add Bus Modal --}}
<div class="modal fade" id="addBusModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add New Bus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.transport.bus.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Bus Number <span class="text-danger">*</span></label>
                            <input type="text" name="bus_number" class="form-control" required placeholder="e.g. BA-1-KHA-1234">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Model</label>
                            <input type="text" name="model" class="form-control" placeholder="e.g. Tata Starbus">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Capacity <span class="text-danger">*</span></label>
                            <input type="number" name="capacity" class="form-control" required min="1" max="200" placeholder="e.g. 40">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Insurance Expiry</label>
                            <input type="date" name="insurance_expiry" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Driver Name</label>
                            <input type="text" name="driver_name" class="form-control" placeholder="Driver full name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Driver Phone</label>
                            <input type="text" name="driver_phone" class="form-control" placeholder="e.g. 9800000000">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Conductor Name</label>
                            <input type="text" name="conductor_name" class="form-control" placeholder="Conductor full name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Conductor Phone</label>
                            <input type="text" name="conductor_phone" class="form-control" placeholder="e.g. 9800000000">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Bus</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Bus Modal --}}
<div class="modal fade" id="editBusModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-fill me-2 text-primary"></i>Edit Bus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editBusForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Bus Number <span class="text-danger">*</span></label>
                            <input type="text" name="bus_number" id="edit_bus_number" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Model</label>
                            <input type="text" name="model" id="edit_model" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Capacity <span class="text-danger">*</span></label>
                            <input type="number" name="capacity" id="edit_capacity" class="form-control" required min="1" max="200">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Insurance Expiry</label>
                            <input type="date" name="insurance_expiry" id="edit_insurance_expiry" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Driver Name</label>
                            <input type="text" name="driver_name" id="edit_driver_name" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Driver Phone</label>
                            <input type="text" name="driver_phone" id="edit_driver_phone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Conductor Name</label>
                            <input type="text" name="conductor_name" id="edit_conductor_name" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Conductor Phone</label>
                            <input type="text" name="conductor_phone" id="edit_conductor_phone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" id="edit_status" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update Bus</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.querySelectorAll('.btn-edit-bus').forEach(btn => {
    btn.addEventListener('click', function () {
        const d = this.dataset;
        document.getElementById('editBusForm').action = '/admin/transport/bus/' + d.id;
        document.getElementById('edit_bus_number').value = d.bus_number;
        document.getElementById('edit_model').value = d.model || '';
        document.getElementById('edit_capacity').value = d.capacity;
        document.getElementById('edit_driver_name').value = d.driver_name || '';
        document.getElementById('edit_driver_phone').value = d.driver_phone || '';
        document.getElementById('edit_conductor_name').value = d.conductor_name || '';
        document.getElementById('edit_conductor_phone').value = d.conductor_phone || '';
        document.getElementById('edit_insurance_expiry').value = d.insurance_expiry || '';
        document.getElementById('edit_status').value = d.status;
    });
});
</script>
@endpush
@endsection
