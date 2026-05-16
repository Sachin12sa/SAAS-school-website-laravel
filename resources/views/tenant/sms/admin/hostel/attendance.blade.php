@extends('tenant.sms.layouts.app')
@php $header_title = 'Hostel Attendance'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-calendar-check-fill me-2 text-primary"></i>Hostel Attendance</h4>
            <p class="text-muted small mb-0">Mark daily attendance for hostel residents</p>
        </div>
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
            <form method="GET" action="{{ route('admin.hostel.attendance-page') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Date</label>
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $date }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Hostel</label>
                    <select name="hostel_id" class="form-select form-select-sm">
                        <option value="">All Hostels</option>
                        @foreach($hostels as $h)
                            <option value="{{ $h->id }}" {{ request('hostel_id') == $h->id ? 'selected' : '' }}>{{ $h->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <button type="submit" class="btn btn-outline-primary btn-sm me-2">
                        <i class="bi bi-funnel-fill me-1"></i>Load
                    </button>
                    <a href="{{ route('admin.hostel.attendance-page') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Attendance Form --}}
    <form action="{{ route('admin.hostel.attendance.store') }}" method="POST" id="hostelAttendanceForm">
        @csrf
        <input type="hidden" name="attendance_date" value="{{ $date }}">
        <input type="hidden" name="hostel_id" value="{{ request('hostel_id') }}">

        <div class="card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">
                    <i class="bi bi-calendar2 me-1 text-primary"></i>{{ \Carbon\Carbon::parse($date)->format('d M Y') }}
                    — {{ $allotments->count() }} residents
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
                                <th class="text-center" style="min-width:350px">Attendance Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allotments as $allotment)
                            @php $currentStatus = $attMap[$allotment->student_id] ?? null; @endphp
                            <tr>
                                <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                                <td>
                                    <input type="hidden" name="attendance[{{ $loop->index }}][student_id]" value="{{ $allotment->student_id }}">
                                    <div class="fw-semibold">{{ trim(($allotment->student->name ?? '') . ' ' . ($allotment->student->last_name ?? '')) }}</div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                                        @foreach(['Present' => 'success', 'Absent' => 'danger', 'On_Leave' => 'warning', 'Late_Entry' => 'info'] as $status => $color)
                                        <div class="form-check form-check-inline mb-0">
                                            <input class="form-check-input attendance-radio" type="radio"
                                                name="attendance[{{ $loop->index }}][status]"
                                                id="att_{{ $loop->index }}_{{ $status }}"
                                                value="{{ $status }}"
                                                {{ $currentStatus === $status ? 'checked' : '' }}>
                                            <label class="form-check-label text-{{ $color }} fw-semibold small"
                                                for="att_{{ $loop->index }}_{{ $status }}">
                                                {{ str_replace('_', ' ', $status) }}
                                            </label>
                                        </div>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                                    No active residents found. Select a hostel to filter.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($allotments->isNotEmpty())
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
    document.querySelectorAll('.attendance-radio[value="Present"]').forEach(r => r.checked = true);
});
</script>
@endpush
@endsection
