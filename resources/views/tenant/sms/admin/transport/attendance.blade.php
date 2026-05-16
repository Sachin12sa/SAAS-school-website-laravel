@extends('tenant.sms.layouts.app')
@php $header_title = 'Transport Attendance'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-calendar-check-fill me-2 text-primary"></i>Transport Attendance</h4>
            <p class="text-muted small mb-0">Mark daily pickup and drop attendance for bus students</p>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.transport.attendance') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Date</label>
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $date }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Bus</label>
                    <select name="bus_id" class="form-select form-select-sm">
                        <option value="">All Buses</option>
                        @foreach($buses as $bus)
                            <option value="{{ $bus->id }}" {{ request('bus_id') == $bus->id ? 'selected' : '' }}>
                                {{ $bus->bus_number }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <button type="submit" class="btn btn-outline-primary btn-sm me-2">
                        <i class="bi bi-funnel-fill me-1"></i>Load
                    </button>
                    <a href="{{ route('admin.transport.attendance') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Attendance Form --}}
    <form action="{{ route('admin.transport.attendance.store') }}" method="POST" id="attendanceForm">
        @csrf
        <input type="hidden" name="attendance_date" value="{{ $date }}">
        <input type="hidden" name="bus_id" value="{{ request('bus_id') }}">
        <input type="hidden" name="bus_route_id" value="{{ request('route_id') }}">
        <input type="hidden" name="attendance_type" value="pickup">

        <div class="card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">
                    <i class="bi bi-calendar2 me-1 text-primary"></i>{{ \Carbon\Carbon::parse($date)->format('d M Y') }}
                    — {{ $records->count() }} students
                </span>
                <button type="button" class="btn btn-outline-success btn-sm" id="markAllPresent">
                    <i class="bi bi-check-all me-1"></i>Mark All Present
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">#</th>
                                <th>Student</th>
                                <th>Bus</th>
                                <th>Route</th>
                                <th class="text-center">Pickup Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($records as $allotment)
                            @php $currentStatus = $attendanceMap[$allotment->student_id] ?? null; @endphp
                            <tr>
                                <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                                <td>
                                    <input type="hidden" name="attendance[{{ $loop->index }}][student_id]" value="{{ $allotment->student_id }}">
                                    <div class="fw-semibold">{{ trim(($allotment->student->name ?? '') . ' ' . ($allotment->student->last_name ?? '')) }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-15 text-primary">
                                        {{ $allotment->bus->bus_number ?? '—' }}
                                    </span>
                                </td>
                                <td class="text-muted small">{{ $allotment->route->route_name ?? '—' }}</td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-2">
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input attendance-radio" type="radio"
                                                name="attendance[{{ $loop->index }}][status]"
                                                value="present" {{ $currentStatus === 'present' ? 'checked' : '' }}>
                                            <label class="form-check-label text-success fw-semibold small">Present</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio"
                                                name="attendance[{{ $loop->index }}][status]"
                                                value="absent" {{ $currentStatus === 'absent' ? 'checked' : '' }}>
                                            <label class="form-check-label text-danger fw-semibold small">Absent</label>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                                    No allotted students found. Select a bus to filter.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($records->isNotEmpty())
            <div class="card-footer d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Save Attendance
                </button>
            </div>
            @endif
        </div>
    </form>
</div>

@push('scripts')
<script>
document.getElementById('markAllPresent')?.addEventListener('click', function () {
    document.querySelectorAll('.attendance-radio[value="present"]').forEach(r => r.checked = true);
});
</script>
@endpush
@endsection
