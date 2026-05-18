@extends('tenant.sms.layouts.app')
@php $header_title = 'At-Risk Attendance'; @endphp

@section('style')
<style>
:root {
    --risk-bar-track:  #e9ecef;
    --risk-bar-danger: #dc3545;
    --risk-bar-warn:   #ffc107;
}
html.dark {
    --risk-bar-track:  rgba(255,255,255,.1);
    --risk-bar-danger: #f87171;
    --risk-bar-warn:   #fde68a;
}
.risk-progress-track {
    width: 80px; height: 8px;
    background: var(--risk-bar-track);
    border-radius: 10px; overflow: hidden;
    display: inline-block;
}
.risk-progress-fill {
    height: 100%; border-radius: 10px;
    transition: width .3s;
}
.risk-fill-danger { background: var(--risk-bar-danger); }
.risk-fill-warn   { background: var(--risk-bar-warn); }
</style>
@endsection

@section('content')
<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width:46px;height:46px;font-size:1.4rem;">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div>
                <h4 class="mb-0 fw-semibold">At-Risk Attendance Report</h4>
                <span class="text-muted small">Students below the configured attendance threshold</span>
            </div>
        </div>
        <a href="{{ route('admin.attendance.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
        </a>
    </div>

    <x-alert />

    {{-- Filter --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.attendance.at-risk') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">From</label>
                    <input type="date" name="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">To</label>
                    <input type="date" name="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Threshold %</label>
                    <div class="input-group">
                        <input type="number" name="threshold" class="form-control" value="{{ $threshold }}" min="1" max="100">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-danger w-100"><i class="bi bi-funnel-fill me-1"></i>Apply Filter</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Results --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
            <i class="bi bi-people-fill text-danger"></i>
            <h6 class="mb-0 fw-semibold">
                Students Below {{ $threshold }}% Attendance
                <span class="badge bg-danger ms-1">{{ $atRisk->count() }}</span>
            </h6>
            <span class="text-muted small ms-auto">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}
            </span>
        </div>

        @if($atRisk->isEmpty())
            <div class="card-body text-center py-5">
                <i class="bi bi-check-circle-fill text-success d-block mb-2" style="font-size:2.5rem;"></i>
                <div class="fw-semibold text-muted">No students are below {{ $threshold }}% attendance in this period.</div>
            </div>
        @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light" style="font-size:.73rem;text-transform:uppercase;letter-spacing:.04em;">
                    <tr>
                        <th class="ps-3" width="40">#</th>
                        <th>Student</th>
                        <th>Class</th>
                        <th class="text-center">Days Attended</th>
                        <th class="text-center">Total School Days</th>
                        <th class="text-center">Attendance %</th>
                        <th class="text-center">Deficit</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($atRisk as $i => $r)
                    @php
                        $deficit = $threshold - $r['rate'];
                        $color   = $r['rate'] < 50 ? 'danger' : 'warning';
                    @endphp
                    <tr>
                        <td class="ps-3 text-muted small">{{ $i + 1 }}</td>
                        <td>
                            <div class="fw-semibold">{{ trim($r['student']->name.' '.$r['student']->last_name) }}</div>
                            <div class="text-muted small">{{ $r['student']->email ?: '—' }}</div>
                        </td>
                        <td class="text-muted small">{{ $r['student']->myClass?->name ?? '—' }}</td>
                        <td class="text-center fw-semibold text-success">{{ $r['attended'] }}</td>
                        <td class="text-center text-muted">{{ $r['total'] }}</td>
                        <td class="text-center">
                            <div class="d-flex align-items-center justify-content-center gap-2">
                                <div class="risk-progress-track">
                                    <div class="risk-progress-fill {{ $r['rate'] < 50 ? 'risk-fill-danger' : 'risk-fill-warn' }}"
                                         style="width:{{ $r['rate'] }}%"></div>
                                </div>
                                <span class="badge bg-{{ $color }} {{ $color === 'warning' ? 'text-dark' : '' }}" style="font-size:.75rem;">
                                    {{ $r['rate'] }}%
                                </span>
                            </div>
                        </td>
                        <td class="text-center text-danger small fw-semibold">-{{ round($deficit, 1) }}%</td>
                        <td>
                            <a href="{{ route('admin.attendance.student-portal', ['student_id' => $r['student']->id]) }}"
                               class="btn btn-sm btn-outline-primary" title="View Portal">
                                <i class="bi bi-calendar3"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection
