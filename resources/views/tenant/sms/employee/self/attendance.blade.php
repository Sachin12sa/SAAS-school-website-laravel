@extends('tenant.sms.layouts.app')
@php $header_title = 'My Attendance'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-calendar-check me-2 text-success"></i>My Attendance</h4>
            <p class="text-muted small mb-0">Your personal attendance record. Contact your admin for corrections.</p>
        </div>
    </div>

    <x-alert />

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">
        @foreach([
            ['Present', $summary['present'], 'success',   'bi-check-circle-fill'],
            ['Absent',  $summary['absent'],  'danger',    'bi-x-circle-fill'],
            ['Late',    $summary['late'],    'warning',   'bi-clock-fill'],
            ['Leave',   $summary['leave'],   'info',      'bi-calendar-event-fill'],
        ] as [$label, $val, $color, $icon])
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="text-{{ $color }} fs-4 mb-1"><i class="bi {{ $icon }}"></i></div>
                <div class="fw-bold fs-3">{{ $val }}</div>
                <div class="text-muted small">{{ $label }}</div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="row g-4">
        {{-- Calendar --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom d-flex align-items-center justify-content-between py-3">
                    <a href="{{ route('sms.employee.my.attendance', ['year' => $previous->year, 'month' => $previous->month]) }}"
                       class="btn btn-sm btn-outline-secondary">← {{ $previous->format('M') }}</a>
                    <h6 class="fw-bold mb-0">{{ bs_date($current, 'F Y') }}</h6>
                    <a href="{{ route('sms.employee.my.attendance', ['year' => $next->year, 'month' => $next->month]) }}"
                       class="btn btn-sm btn-outline-secondary">{{ $next->format('M') }} →</a>
                </div>
                <div class="card-body p-0">
                    {{-- Day headers --}}
                    <div class="row g-0 border-bottom" style="background:#f8f9fa">
                        @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d)
                        <div class="col text-center py-2" style="font-size:11px;font-weight:700;text-transform:uppercase;color:#6b7280">{{ $d }}</div>
                        @endforeach
                    </div>
                    {{-- Days grid --}}
                    @php
                        $today = ($year === now()->year && $month === now()->month) ? now()->day : null;
                    @endphp
                    <div class="row g-0" id="calGrid">
                        @for($i = 0; $i < $firstDayOfWeek; $i++)
                            <div class="col border-end border-bottom" style="min-height:60px;background:#fafafa"></div>
                        @endfor
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $rec    = $records[$d] ?? null;
                                $isToday = $d === $today;
                                $type   = $rec ? (int) $rec->attendance_type : null;
                                $bgClass = match($type) {
                                    1 => 'bg-success bg-opacity-10',
                                    2 => 'bg-danger  bg-opacity-10',
                                    3 => 'bg-warning  bg-opacity-10',
                                    5 => 'bg-info bg-opacity-10',
                                    default => ''
                                };
                                $dotColor = match($type) { 1=>'#16a34a', 2=>'#ef4444', 3=>'#f59e0b', 5=>'#0ea5e9', default=>'#d1d5db' };
                                $label = match($type) { 1=>'P', 2=>'A', 3=>'L', 5=>'LV', default=>'' };
                            @endphp
                            <div class="col border-end border-bottom {{ $bgClass }}"
                                 style="min-height:60px;{{ $isToday ? 'outline:2px solid #2563eb;outline-offset:-1px;' : '' }}">
                                <div class="p-1">
                                    <div style="font-size:12px;font-weight:{{ $isToday ? 700 : 500 }};color:{{ $isToday ? '#2563eb' : '#374151' }}">{{ $d }}</div>
                                    @if($label)
                                    <div class="mt-1 text-center">
                                        <span style="display:inline-block;font-size:10px;font-weight:700;color:{{ $dotColor }}">{{ $label }}</span>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        @endfor
                        @php $total = $firstDayOfWeek + $daysInMonth; $rem = (7 - ($total % 7)) % 7; @endphp
                        @for($i = 0; $i < $rem; $i++)
                            <div class="col border-end border-bottom" style="min-height:60px;background:#fafafa"></div>
                        @endfor
                    </div>

                    {{-- Legend --}}
                    <div class="d-flex gap-3 p-3 border-top" style="font-size:11px">
                        @foreach(['P' => ['#16a34a','Present'], 'A' => ['#ef4444','Absent'], 'L' => ['#f59e0b','Late'], 'LV' => ['#0ea5e9','Leave']] as $code => [$color, $lbl])
                        <span class="d-flex align-items-center gap-1">
                            <span style="font-weight:700;color:{{ $color }}">{{ $code }}</span>
                            <span class="text-muted">{{ $lbl }}</span>
                        </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- 6-month trend --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <h6 class="fw-bold mb-0">6-Month Trend</h6>
                </div>
                <div class="card-body">
                    @foreach($monthlySummary as $m)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">{{ $m['label'] }}</span>
                            <span class="text-muted">{{ $m['present'] }}/{{ $m['total'] }} ({{ $m['pct'] }}%)</span>
                        </div>
                        <div class="progress" style="height:6px;border-radius:3px">
                            <div class="progress-bar {{ $m['pct'] >= 75 ? 'bg-success' : ($m['pct'] >= 50 ? 'bg-warning' : 'bg-danger') }}"
                                 style="width:{{ $m['pct'] }}%"></div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
