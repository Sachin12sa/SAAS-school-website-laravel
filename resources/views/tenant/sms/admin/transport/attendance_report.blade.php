@extends('tenant.sms.layouts.app')
@php $header_title = 'Attendance Report'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-graph-up me-2 text-primary"></i>Transport Attendance Report</h4>
            <p class="text-muted small mb-0">View historical bus attendance by student or route</p>
        </div>
    </div>

    {{-- Filter Form --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.transport.attendance.report') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Student</label>
                    <select name="student_id" class="form-select form-select-sm">
                        <option value="">All Students</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" {{ request('student_id') == $student->id ? 'selected' : '' }}>
                                {{ trim($student->name . ' ' . $student->last_name) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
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
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">From</label>
                    <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">To</label>
                    <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}" max="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-search me-1"></i>Search
                    </button>
                    <a href="{{ route('admin.transport.attendance.report') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Stats Cards (only when results exist) --}}
    @if(!empty($stats) && $stats['total'] > 0)
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-list-ol text-primary fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-primary">{{ $stats['total'] }}</div>
                        <div class="text-muted small">Total Records</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-check-circle text-success fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-success">{{ $stats['present'] }}</div>
                        <div class="text-muted small">Present</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-danger bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-x-circle text-danger fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-danger">{{ $stats['absent'] }}</div>
                        <div class="text-muted small">Absent</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            @php
                $pct = $stats['total'] > 0 ? round($stats['present'] / $stats['total'] * 100, 1) : 0;
                $pctClass = $pct >= 80 ? 'success' : ($pct >= 60 ? 'warning' : 'danger');
            @endphp
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-{{ $pctClass }} bg-opacity-10 p-3 flex-shrink-0">
                        <i class="bi bi-percent text-{{ $pctClass }} fs-4"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-{{ $pctClass }}">{{ $pct }}%</div>
                        <div class="text-muted small">Attendance %</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Records Table --}}
    @if($records instanceof \Illuminate\Pagination\LengthAwarePaginator && $records->isNotEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Bus</th>
                            <th>Type</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($records as $record)
                        <tr>
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($record->attendance_date)->format('d M Y') }}</td>
                            <td>
                                @php $student = \App\Models\User::find($record->student_id); @endphp
                                {{ $student ? trim($student->name . ' ' . $student->last_name) : 'ID: ' . $record->student_id }}
                            </td>
                            <td>
                                <span class="badge bg-primary">{{ $record->bus->bus_number ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-secondary text-capitalize">{{ $record->attendance_type }}</span>
                            </td>
                            <td>
                                @if($record->status === 'present')
                                    <span class="badge bg-success"><i class="bi bi-check-lg me-1"></i>Present</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-x-lg me-1"></i>Absent</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white border-0">
            {{ $records->withQueryString()->links() }}
        </div>
    </div>
    @elseif(request()->filled('student_id') || request()->filled('bus_id'))
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-calendar-x fs-1 d-block mb-2 text-muted opacity-50"></i>
            <p class="text-muted mb-0">No attendance records found for the selected filters.</p>
        </div>
    </div>
    @else
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-funnel fs-1 d-block mb-2 text-muted opacity-50"></i>
            <p class="text-muted mb-0">Select a student or bus above and click Search to view attendance records.</p>
        </div>
    </div>
    @endif

</div>
@endsection
