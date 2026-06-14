@extends('tenant.sms.layouts.app')
@php $header_title = 'Student Service Allocation'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-person-badge-fill me-2 text-primary"></i>Student Service Allocation</h4>
            <p class="text-muted small mb-0">Set transport, accommodation, coaching and canteen for each student</p>
        </div>
        <button class="btn btn-success btn-sm" id="btnSaveAll">
            <span id="saveSpinner" class="spinner-border spinner-border-sm me-1 d-none"></span>
            <i class="bi bi-floppy-fill me-1"></i>Save All
        </button>
    </div>

    @if(($selectionCount ?? 0) > 0)
        {{-- Scoped to the students picked on the directory's "Service Allocation" bulk action --}}
        <div class="alert alert-primary d-flex align-items-center justify-content-between flex-wrap gap-2 py-2">
            <span>
                <i class="bi bi-check2-square me-1"></i>
                Showing the <strong>{{ $selectionCount }}</strong> student{{ $selectionCount === 1 ? '' : 's' }} you selected.
            </span>
            <a href="{{ route('admin.students.services') }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-list-ul me-1"></i>Show all students
            </a>
        </div>
    @endif

    {{-- Filter --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.students.services') }}" class="row g-2 align-items-end">
                @if(request('ids'))
                    <input type="hidden" name="ids" value="{{ request('ids') }}">
                @endif
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Filter by Class</label>
                    <select name="class_id" class="form-select form-select-sm">
                        <option value="">All Classes</option>
                        @foreach($getClass as $class)
                            <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-outline-primary btn-sm me-2">
                        <i class="bi bi-funnel-fill me-1"></i>Filter
                    </button>
                    <a href="{{ route('admin.students.services') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Legend --}}
    <div class="d-flex flex-wrap gap-3 mb-3 small text-muted">
        <span><i class="bi bi-bus-front-fill text-primary me-1"></i>Transport</span>
        <span><i class="bi bi-house-fill text-warning me-1"></i>Accommodation / Hostel</span>
        <span><i class="bi bi-mortarboard-fill text-info me-1"></i>Coaching Center</span>
        <span><i class="bi bi-cup-hot-fill text-danger me-1"></i>Canteen</span>
    </div>

    {{-- Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle" id="servicesTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Student</th>
                            <th>Adm. No.</th>
                            <th>Class</th>
                            <th><i class="bi bi-bus-front-fill text-primary me-1"></i>Transport</th>
                            <th><i class="bi bi-house-fill text-warning me-1"></i>Accommodation</th>
                            <th><i class="bi bi-mortarboard-fill text-info me-1"></i>Coaching</th>
                            <th class="text-center"><i class="bi bi-cup-hot-fill text-danger me-1"></i>Canteen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $student)
                        <tr data-student-id="{{ $student->id }}">
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td class="fw-semibold">{{ trim($student->name . ' ' . $student->last_name) }}</td>
                            <td class="text-muted small">{{ $student->admission_number ?? '—' }}</td>
                            <td>{{ $classMap[$student->class_id] ?? '—' }}</td>

                            {{-- Transport Mode --}}
                            <td style="min-width:160px;">
                                <select class="form-select form-select-sm transport-select" data-id="{{ $student->id }}">
                                    <option value="">— Not set —</option>
                                    <option value="bus"               {{ $student->transport_mode === 'bus'               ? 'selected' : '' }}>🚌 Bus</option>
                                    <option value="walking"           {{ $student->transport_mode === 'walking'           ? 'selected' : '' }}>🚶 Walking</option>
                                    <option value="dropped_by_parent" {{ $student->transport_mode === 'dropped_by_parent' ? 'selected' : '' }}>🚗 Dropped by Parent</option>
                                    <option value="personal_vehicle"  {{ $student->transport_mode === 'personal_vehicle'  ? 'selected' : '' }}>🛵 Personal Vehicle</option>
                                    <option value="other"             {{ $student->transport_mode === 'other'             ? 'selected' : '' }}>Other</option>
                                </select>
                            </td>

                            {{-- Accommodation / Hostel --}}
                            <td style="min-width:148px;">
                                <select class="form-select form-select-sm accommodation-select" data-id="{{ $student->id }}">
                                    <option value="">— Not set —</option>
                                    <option value="day_scholar" {{ $student->accommodation_type === 'day_scholar' ? 'selected' : '' }}>Day Scholar</option>
                                    <option value="hostel"      {{ $student->accommodation_type === 'hostel'      ? 'selected' : '' }}>🏠 Hostel</option>
                                    <option value="boarding"    {{ $student->accommodation_type === 'boarding'    ? 'selected' : '' }}>Boarding</option>
                                    <option value="other"       {{ $student->accommodation_type === 'other'       ? 'selected' : '' }}>Other</option>
                                </select>
                            </td>

                            {{-- Coaching Center --}}
                            <td style="min-width:165px;">
                                <select class="form-select form-select-sm coaching-select" data-id="{{ $student->id }}">
                                    <option value="">— Not set —</option>
                                    <option value="none"            {{ $student->coaching_center === 'none'            ? 'selected' : '' }}>None</option>
                                    <option value="school_coaching" {{ $student->coaching_center === 'school_coaching' ? 'selected' : '' }}>📚 School Coaching</option>
                                    <option value="external"        {{ $student->coaching_center === 'external'        ? 'selected' : '' }}>External</option>
                                </select>
                            </td>

                            {{-- Canteen Toggle --}}
                            <td class="text-center" style="min-width:80px;">
                                <div class="form-check form-switch mb-0 d-flex justify-content-center">
                                    <input class="form-check-input canteen-toggle" type="checkbox" role="switch"
                                        data-id="{{ $student->id }}"
                                        {{ $student->canteen_enrolled ? 'checked' : '' }}>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-3 d-block mb-2"></i>
                                No students found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Toast --}}
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:1100">
    <div id="toastMsg" class="toast align-items-center border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="toastText"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function showToast(message, type = 'success') {
    const toast = document.getElementById('toastMsg');
    const text  = document.getElementById('toastText');
    text.textContent = message;
    toast.className = `toast align-items-center border-0 text-white bg-${type === 'success' ? 'success' : 'danger'}`;
    new bootstrap.Toast(toast, { delay: 4000 }).show();
}

document.getElementById('btnSaveAll').addEventListener('click', async () => {
    const rows = document.querySelectorAll('#servicesTable tbody tr[data-student-id]');
    if (!rows.length) { showToast('No students to save.', 'danger'); return; }

    const services = Array.from(rows).map(row => ({
        id:                 parseInt(row.dataset.studentId),
        transport_mode:     row.querySelector('.transport-select').value     || null,
        accommodation_type: row.querySelector('.accommodation-select').value || null,
        coaching_center:    row.querySelector('.coaching-select').value      || null,
        canteen_enrolled:   row.querySelector('.canteen-toggle').checked ? 1 : 0,
    }));

    const spinner = document.getElementById('saveSpinner');
    spinner.classList.remove('d-none');

    try {
        const res  = await fetch('{{ route("admin.students.services.save") }}', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body:    JSON.stringify({ services }),
        });
        const data = await res.json();
        showToast(data.message, data.success ? 'success' : 'danger');
    } catch (e) {
        showToast('Network error.', 'danger');
    } finally {
        spinner.classList.add('d-none');
    }
});
</script>
@endpush
