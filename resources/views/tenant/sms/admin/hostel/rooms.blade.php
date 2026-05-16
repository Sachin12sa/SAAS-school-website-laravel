@extends('tenant.sms.layouts.app')
@php $header_title = 'Hostel Rooms'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-door-open-fill me-2 text-primary"></i>Hostel Rooms</h4>
            <p class="text-muted small mb-0">Manage rooms across all hostels</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addRoomModal">
            <i class="bi bi-plus-lg me-1"></i>Add Room
        </button>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filter --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.hostel.rooms') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Filter by Hostel</label>
                    <select name="hostel_id" class="form-select form-select-sm">
                        <option value="">All Hostels</option>
                        @foreach($hostels as $h)
                            <option value="{{ $h->id }}" {{ request('hostel_id') == $h->id ? 'selected' : '' }}>{{ $h->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-outline-primary btn-sm me-2">
                        <i class="bi bi-funnel-fill me-1"></i>Filter
                    </button>
                    <a href="{{ route('admin.hostel.rooms') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Hostel</th>
                            <th>Room No.</th>
                            <th>Type</th>
                            <th>Capacity</th>
                            <th>Monthly Fee</th>
                            <th>AC</th>
                            <th>Occupied</th>
                            <th>Status</th>
                            <th class="text-center pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rooms as $room)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td>{{ $room->hostel->name ?? '—' }}</td>
                            <td class="fw-semibold">{{ $room->room_no }}</td>
                            <td>
                                @php
                                    $rtColors = ['single' => 'primary', 'double' => 'info', 'dormitory' => 'warning'];
                                    $rt = strtolower($room->room_type ?? 'single');
                                    $rtc = $rtColors[$rt] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $rtc }} bg-opacity-15 text-{{ $rtc }} text-capitalize">
                                    {{ $room->room_type ?? 'Single' }}
                                </span>
                            </td>
                            <td>{{ $room->capacity }}</td>
                            <td>
                                @if($room->monthly_fee)
                                    <span class="fw-semibold text-success">NPR {{ number_format($room->monthly_fee) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($room->has_ac)
                                    <span class="badge bg-info bg-opacity-15 text-info"><i class="bi bi-thermometer-snow me-1"></i>Yes</span>
                                @else
                                    <span class="text-muted small">No</span>
                                @endif
                            </td>
                            <td>
                                @php $occupied = $room->allotments_count ?? 0; @endphp
                                <span class="{{ $occupied >= $room->capacity ? 'text-danger fw-bold' : 'text-success' }}">
                                    {{ $occupied }}/{{ $room->capacity }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $room->is_active ? 'bg-success' : 'bg-secondary' }} bg-opacity-85">
                                    {{ $room->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-center pe-4">
                                <button class="btn btn-sm btn-outline-primary px-2 btn-edit-room"
                                    data-id="{{ $room->id }}"
                                    data-hostel_id="{{ $room->hostel_id }}"
                                    data-room_no="{{ $room->room_no }}"
                                    data-capacity="{{ $room->capacity }}"
                                    data-room_type="{{ $room->room_type }}"
                                    data-monthly_fee="{{ $room->monthly_fee }}"
                                    data-has_ac="{{ $room->has_ac ? 1 : 0 }}"
                                    data-is_active="{{ $room->is_active ? 1 : 0 }}"
                                    data-bs-toggle="modal" data-bs-target="#editRoomModal">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-door-closed fs-2 d-block mb-2"></i>No rooms added yet
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add Room Modal --}}
<div class="modal fade" id="addRoomModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Room</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.hostel.rooms.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Hostel <span class="text-danger">*</span></label>
                            <select name="hostel_id" class="form-select" required>
                                <option value="">Select hostel</option>
                                @foreach($hostels as $h)
                                    <option value="{{ $h->id }}">{{ $h->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Room Number <span class="text-danger">*</span></label>
                            <input type="text" name="room_no" class="form-control" required placeholder="e.g. 101">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Capacity <span class="text-danger">*</span></label>
                            <input type="number" name="capacity" class="form-control" required min="1" max="50" placeholder="e.g. 2">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Room Type</label>
                            <select name="room_type" class="form-select">
                                <option value="single">Single</option>
                                <option value="double">Double</option>
                                <option value="dormitory">Dormitory</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Monthly Fee (NPR)</label>
                            <input type="number" name="monthly_fee" class="form-control" min="0" step="0.01" placeholder="e.g. 3000">
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="has_ac" value="1" id="add_has_ac">
                                <label class="form-check-label fw-semibold" for="add_has_ac">Has AC</label>
                            </div>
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

{{-- Edit Room Modal --}}
<div class="modal fade" id="editRoomModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-fill me-2 text-primary"></i>Edit Room</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editRoomForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Hostel <span class="text-danger">*</span></label>
                            <select name="hostel_id" id="edit_room_hostel_id" class="form-select" required>
                                @foreach($hostels as $h)
                                    <option value="{{ $h->id }}">{{ $h->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Room Number <span class="text-danger">*</span></label>
                            <input type="text" name="room_no" id="edit_room_no" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Capacity <span class="text-danger">*</span></label>
                            <input type="number" name="capacity" id="edit_room_capacity" class="form-control" required min="1" max="50">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Room Type</label>
                            <select name="room_type" id="edit_room_type" class="form-select">
                                <option value="single">Single</option>
                                <option value="double">Double</option>
                                <option value="dormitory">Dormitory</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Monthly Fee (NPR)</label>
                            <input type="number" name="monthly_fee" id="edit_room_fee" class="form-control" min="0" step="0.01">
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="has_ac" value="1" id="edit_has_ac">
                                <label class="form-check-label fw-semibold" for="edit_has_ac">Has AC</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="is_active" id="edit_room_active" class="form-select">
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
document.querySelectorAll('.btn-edit-room').forEach(btn => {
    btn.addEventListener('click', function () {
        const d = this.dataset;
        document.getElementById('editRoomForm').action = '/admin/hostel/room/' + d.id;
        document.getElementById('edit_room_hostel_id').value = d.hostel_id;
        document.getElementById('edit_room_no').value = d.room_no;
        document.getElementById('edit_room_capacity').value = d.capacity;
        document.getElementById('edit_room_type').value = d.room_type || 'single';
        document.getElementById('edit_room_fee').value = d.monthly_fee || '';
        document.getElementById('edit_has_ac').checked = d.has_ac === '1';
        document.getElementById('edit_room_active').value = d.is_active;
    });
});
</script>
@endpush
@endsection
