@extends('tenant.sms.layouts.app')
@php $header_title = 'Teaching Workload'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page header --}}
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h4 class="fw-bold mb-0">
                <i class="bi bi-bar-chart-steps me-2 text-primary"></i>Teaching Workload &amp; Payroll
            </h4>
            <p class="text-muted small mb-0">
                Review per-teacher lecture hours and push calculated pay to the payroll system
            </p>
        </div>
        <a href="{{ route('admin.higher-ed.timetable.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Timetable
        </a>
    </div>

    <x-alert />

    {{-- 4 Stats cards --}}
    @php
        $totalTeachers  = $workload->count();
        $totalLectures  = $workload->sum('total_lectures');
        $totalMinutes   = $workload->sum('total_minutes');
        $pendingPayroll = $workload->where('payroll_pending', true)->count();
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="text-primary mb-1" style="font-size:1.8rem">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="fw-bold fs-4">{{ $totalTeachers }}</div>
                <div class="text-muted small">Total Teachers</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="text-success mb-1" style="font-size:1.8rem">
                    <i class="bi bi-journal-check"></i>
                </div>
                <div class="fw-bold fs-4">{{ $totalLectures }}</div>
                <div class="text-muted small">Total Lectures</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="text-info mb-1" style="font-size:1.8rem">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="fw-bold fs-4">{{ round($totalMinutes / 60, 1) }} <span class="fs-6 fw-normal text-muted">hrs</span></div>
                <div class="text-muted small">Total Hours</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="text-warning mb-1" style="font-size:1.8rem">
                    <i class="bi bi-cash-coin"></i>
                </div>
                <div class="fw-bold fs-4">{{ $pendingPayroll }}</div>
                <div class="text-muted small">Pending Payroll Pushes</div>
            </div>
        </div>
    </div>

    {{-- Filter bar --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold small text-secondary mb-1">From Date</label>
                    <input type="date" name="date_from" class="form-control"
                           value="{{ $from ?? '' }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small text-secondary mb-1">To Date</label>
                    <input type="date" name="date_to" class="form-control"
                           value="{{ $to ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-secondary mb-1">Teacher</label>
                    <select name="teacher_id" class="form-select">
                        <option value="">— All Teachers —</option>
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}"
                                {{ request('teacher_id') == $t->id ? 'selected' : '' }}>
                                {{ $t->name }} {{ $t->last_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Workload cards --}}
    @forelse($workload as $row)
    @php
        $hasContract = !empty($row->contract_id);
        $paymentBasis = $row->payment_basis ?? null;
        $employmentType = $row->employment_type ?? null;

        $payBasisColors = [
            'per_lecture' => 'success',
            'per_hour'    => 'info',
            'fixed'       => 'secondary',
            'monthly'     => 'primary',
        ];
        $payBasisColor = $payBasisColors[$paymentBasis] ?? 'secondary';
    @endphp
    <div class="card border-0 shadow-sm mb-3">
        {{-- Card header --}}
        <div class="card-header bg-light d-flex align-items-center gap-2 py-2">
            <div class="flex-grow-1">
                <span class="fw-bold">
                    <i class="bi bi-person-badge me-2 text-primary"></i>{{ $row->teacher_name }}
                </span>
                @if($employmentType)
                    <span class="text-muted small ms-2">{{ ucfirst(str_replace('_', ' ', $employmentType)) }}</span>
                @endif
            </div>
            <div class="d-flex gap-2 align-items-center">
                @if(!$hasContract)
                    <span class="badge bg-danger">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>No Contract
                    </span>
                @else
                    @if($paymentBasis)
                        <span class="badge bg-{{ $payBasisColor }}">
                            {{ ucfirst(str_replace('_', ' ', $paymentBasis)) }}
                        </span>
                    @endif
                @endif
            </div>
        </div>

        {{-- Card body --}}
        <div class="card-body">
            {{-- 3-column stats --}}
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <div class="rounded-3 bg-light p-3 text-center h-100">
                        <div class="text-secondary small fw-semibold mb-1">
                            <i class="bi bi-calendar3-week me-1"></i>Regular
                        </div>
                        <div class="fw-bold fs-5 text-dark">{{ $row->regular_lectures }}</div>
                        <div class="text-muted small">lectures</div>
                        <div class="fw-semibold text-primary">{{ round($row->regular_minutes / 60, 1) }} hrs</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="rounded-3 bg-light p-3 text-center h-100">
                        <div class="text-secondary small fw-semibold mb-1">
                            <i class="bi bi-calendar-plus me-1"></i>Ad-hoc
                        </div>
                        <div class="fw-bold fs-5 text-dark">{{ $row->adhoc_count }}</div>
                        <div class="text-muted small">lectures</div>
                        <div class="fw-semibold text-info">{{ round($row->adhoc_minutes / 60, 1) }} hrs</div>
                        @if($row->payroll_pending ?? false)
                            <span class="badge bg-warning text-dark mt-1">
                                <i class="bi bi-hourglass-split me-1"></i>Pending
                            </span>
                        @endif
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="rounded-3 border border-primary border-opacity-25 p-3 text-center h-100">
                        <div class="text-secondary small fw-semibold mb-1">
                            <i class="bi bi-sigma me-1"></i>Total
                        </div>
                        <div class="fw-bold fs-5 text-primary">{{ $row->total_lectures }}</div>
                        <div class="text-muted small">lectures</div>
                        <div class="fw-bold text-primary">{{ round($row->total_minutes / 60, 1) }} hrs</div>
                    </div>
                </div>
            </div>

            {{-- Pay section --}}
            @if($hasContract && $paymentBasis !== 'fixed' && isset($row->pay) && $row->pay > 0)
                <div class="border rounded-3 p-3 bg-success bg-opacity-5 border-success border-opacity-25">
                    <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
                        <div>
                            <div class="fw-bold text-success fs-5 mb-1">
                                <i class="bi bi-cash-stack me-2"></i>Calculated Pay:
                                Rs {{ number_format($row->pay, 2) }}
                            </div>
                            @if(isset($row->pay_breakdown))
                                <div class="text-muted small">{{ $row->pay_breakdown }}</div>
                            @else
                                <div class="text-muted small">
                                    @if($paymentBasis === 'per_lecture')
                                        {{ $row->total_lectures }} lecture(s)
                                        × Rs {{ number_format($row->rate_per_unit ?? 0, 2) }} per lecture
                                    @elseif($paymentBasis === 'per_hour')
                                        {{ round($row->total_minutes / 60, 2) }} hour(s)
                                        × Rs {{ number_format($row->rate_per_unit ?? 0, 2) }} per hour
                                    @endif
                                </div>
                            @endif
                        </div>
                        @if($row->payroll_pending ?? false)
                            <form action="{{ route('admin.higher-ed.workload.push-payroll') }}" method="POST">
                                @csrf
                                <input type="hidden" name="teacher_id" value="{{ $row->teacher_id }}">
                                <div class="row g-2 align-items-end">
                                    <div class="col-auto">
                                        <label class="form-label fw-semibold small mb-1">Period From</label>
                                        <input type="date" name="period_from" class="form-control form-control-sm"
                                               value="{{ $from ?? '' }}" required>
                                    </div>
                                    <div class="col-auto">
                                        <label class="form-label fw-semibold small mb-1">Period To</label>
                                        <input type="date" name="period_to" class="form-control form-control-sm"
                                               value="{{ $to ?? '' }}" required>
                                    </div>
                                    <div class="col-auto">
                                        <button type="submit" class="btn btn-success btn-sm"
                                                onclick="return confirm('Push Rs {{ number_format($row->pay, 2) }} to payroll for {{ $row->teacher_name }}?')">
                                            <i class="bi bi-send-fill me-1"></i>Push to Payroll
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @else
                            <span class="badge bg-success px-3 py-2">
                                <i class="bi bi-check-circle-fill me-1"></i>Payroll Up-to-date
                            </span>
                        @endif
                    </div>
                </div>
            @elseif($hasContract && $paymentBasis === 'fixed')
                <div class="text-muted small border rounded-3 p-2 bg-light">
                    <i class="bi bi-info-circle me-1 text-secondary"></i>
                    Fixed salary — managed via regular payroll
                </div>
            @elseif(!$hasContract)
                <div class="text-muted small border rounded-3 p-2 bg-light">
                    <i class="bi bi-exclamation-circle me-1 text-danger"></i>
                    No contract on file — assign a contract to enable pay calculations
                </div>
            @endif
        </div>
    </div>
    @empty
        <div class="text-center py-5 text-muted">
            <i class="bi bi-bar-chart d-block mb-3" style="font-size:3rem;opacity:.25"></i>
            <h6 class="fw-semibold">No workload data found</h6>
            <p class="small">Try adjusting the date range or check that lectures have been recorded.</p>
        </div>
    @endforelse

</div>
@endsection
