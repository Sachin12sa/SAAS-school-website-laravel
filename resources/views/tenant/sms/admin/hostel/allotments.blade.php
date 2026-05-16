@extends('tenant.sms.layouts.app')
@php $header_title = 'Hostel Allotments'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Hostel Allotments</h4>
            <p class="text-muted small mb-0">Assign students to hostel rooms</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#allotRoomModal">
            <i class="bi bi-plus-lg me-1"></i>Allot Room
        </button>
    </div>

    {{-- Service Allocation Filter Banner --}}
    @if($showAll)
        <div class="alert alert-warning alert-dismissible d-flex align-items-center gap-2 py-2 mb-3" role="alert">
            <i class="bi bi-funnel-fill fs-5"></i>
            <div class="flex-grow-1 small">
                Showing <strong>all {{ $students->count() }} students</strong> (service filter disabled).
                <a href="{{ request()->fullUrlWithQuery(['show_all' => null]) }}" class="alert-link ms-1">
                    Switch to hostel-allocated students only ({{ $hostelStudentCount }})
                </a>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @else
        <div class="alert alert-info d-flex align-items-center gap-2 py-2 mb-3" role="alert">
            <i class="bi bi-funnel fs-5"></i>
            <div class="flex-grow-1 small">
                Showing <strong>{{ $students->count() }} students</strong> allocated to hostel accommodation.
                <a href="{{ request()->fullUrlWithQuery(['show_all' => 1]) }}" class="alert-link ms-1">
                    Show all students instead
                </a>
                — Go to <a href="{{ route('admin.students.services') }}" class="alert-link">Student Service Allocation</a> to update transport/accommodation settings.
            </div>
        </div>
    @endif

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filter --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.hostel.allotments') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Hostel</label>
                    <select name="hostel_id" class="form-select form-select-sm">
                        <option value="">All Hostels</option>
                        @foreach($hostels as $h)
                            <option value="{{ $h->id }}" {{ request('hostel_id') == $h->id ? 'selected' : '' }}>{{ $h->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
                        <option value="Vacated" {{ request('status') === 'Vacated' ? 'selected' : '' }}>Vacated</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-outline-primary btn-sm me-2">
                        <i class="bi bi-funnel-fill me-1"></i>Filter
                    </button>
                    <a href="{{ route('admin.hostel.allotments') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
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
                            <th>Student</th>
                            <th>Hostel</th>
                            <th>Room</th>
                            <th>Allotted Date</th>
                            <th>Monthly Fee</th>
                            <th>Status</th>
                            <th class="text-center pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allotments as $allotment)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td class="fw-semibold">
                                {{ trim(($allotment->student->name ?? '') . ' ' . ($allotment->student->last_name ?? '')) }}
                            </td>
                            <td>{{ $allotment->hostel->name ?? '—' }}</td>
                            <td>{{ $allotment->room->room_no ?? '—' }}</td>
                            <td class="text-muted small">
                                {{ $allotment->allotted_at ? \Carbon\Carbon::parse($allotment->allotted_at)->format('d M Y') : '—' }}
                            </td>
                            <td>
                                @if($allotment->room?->monthly_fee)
                                    <span class="fw-semibold text-success">NPR {{ number_format($allotment->room->monthly_fee) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $allotment->status === 'Active' ? 'bg-success' : 'bg-secondary' }} bg-opacity-85">
                                    {{ $allotment->status }}
                                </span>
                            </td>
                            <td class="text-center pe-4">
                                @if($allotment->status === 'Active')
                                <form action="{{ route('admin.hostel.vacate', $allotment->id) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Vacate this student?')">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-warning px-2">
                                        <i class="bi bi-box-arrow-right"></i> Vacate
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-person-dash fs-2 d-block mb-2"></i>No allotments found
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Allot Room Modal --}}
<div class="modal fade" id="allotRoomModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2 text-primary"></i>Allot Room to Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.hostel.allot') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            {{-- Quick filter to narrow students --}}
                            <div class="mb-2">
                                @include('tenant.sms.admin._partials.he_filter', [
                                    'heClasses'  => $getClass ?? collect(),
                                    'hePrograms' => $programs ?? collect(),
                                    'heBatches'  => collect(),
                                ])
                                <script>
                                function heOnClassChange(classId) { filterHostelStudents(); }
                                document.addEventListener('DOMContentLoaded', function() {
                                    document.querySelectorAll('.he-mode-radio').forEach(r =>
                                        r.addEventListener('change', filterHostelStudents));
                                    document.getElementById('he_program_id')?.addEventListener('change', filterHostelStudents);
                                    document.getElementById('he_batch_id')?.addEventListener('change', filterHostelStudents);
                                });
                                function filterHostelStudents() {
                                    const isHE    = document.querySelector('.he-mode-radio:checked')?.value === 'higher_ed';
                                    const classId = document.getElementById('he_class_id')?.value;
                                    const progId  = document.getElementById('he_program_id')?.value;
                                    const batchId = document.getElementById('he_batch_id')?.value;
                                    document.querySelectorAll('#hostel-student-select option[data-class]').forEach(opt => {
                                        if (!opt.value) { opt.style.display = ''; return; }
                                        if (isHE) {
                                            opt.style.display = ((!progId || opt.dataset.program == progId) && (!batchId || opt.dataset.batch == batchId)) ? '' : 'none';
                                        } else {
                                            opt.style.display = (!classId || opt.dataset.class == classId) ? '' : 'none';
                                        }
                                    });
                                }
                                </script>
                            </div>
                            <label class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
                            <select name="student_id" id="hostel-student-select" class="form-select" required>
                                <option value="">Select student</option>
                                @foreach($students as $st)
                                    <option value="{{ $st->id }}"
                                        data-class="{{ $st->class_id }}"
                                        data-program="{{ $st->programEnrollments->first()?->program_id ?? '' }}"
                                        data-batch="{{ $st->programEnrollments->first()?->batch_id ?? '' }}">
                                        {{ trim($st->name . ' ' . $st->last_name) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Hostel <span class="text-danger">*</span></label>
                            <select name="hostel_id" id="allotHostelSelect" class="form-select" required>
                                <option value="">Select hostel</option>
                                @foreach($hostels as $h)
                                    <option value="{{ $h->id }}">{{ $h->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Room <span class="text-danger">*</span></label>
                            <select name="hostel_room_id" id="allotRoomSelect" class="form-select" required>
                                <option value="">Select hostel first</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Allotment Date <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="allotted_at" class="form-control"
                                value="{{ now()->format('Y-m-d\TH:i') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Monthly Fee (NPR)</label>
                            <input type="number" name="monthly_fee" class="form-control" min="0" step="0.01" placeholder="Leave blank to use room fee">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Billing</label>
                            <select name="billing_frequency" class="form-select">
                                <option value="monthly" selected>Monthly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="yearly">Yearly</option>
                                <option value="one_time">One Time</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Due Day</label>
                            <input type="number" name="billing_due_day" class="form-control" min="1" max="28" value="1">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="generate_fee_now" value="0">
                                <input class="form-check-input" type="checkbox" name="generate_fee_now" value="1" id="hostelGenerateFeeNow" checked>
                                <label class="form-check-label fw-semibold" for="hostelGenerateFeeNow">Generate first fee</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Remarks</label>
                            <textarea name="remarks" class="form-control" rows="2" placeholder="Optional remarks"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Allot Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Rooms per hostel (loaded via AJAX concept — use simple static map)
document.getElementById('allotHostelSelect').addEventListener('change', function () {
    const hostelId = this.value;
    const roomSel = document.getElementById('allotRoomSelect');
    roomSel.innerHTML = '<option value="">Loading...</option>';
    if (!hostelId) {
        roomSel.innerHTML = '<option value="">Select hostel first</option>';
        return;
    }
    fetch('/admin/hostel/rooms-by-hostel/' + hostelId)
        .then(r => r.json())
        .then(data => {
            roomSel.innerHTML = '<option value="">Select room</option>';
            (data.rooms || []).forEach(room => {
                const opt = document.createElement('option');
                opt.value = room.id;
                opt.textContent = room.room_no + ' (Cap: ' + room.capacity + ')';
                roomSel.appendChild(opt);
            });
        })
        .catch(() => {
            roomSel.innerHTML = '<option value="">Error loading rooms</option>';
        });
});
</script>
@endpush
@endsection
