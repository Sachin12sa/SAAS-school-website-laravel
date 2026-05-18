@extends('tenant.sms.layouts.app')
@php $header_title = 'Hostel Dashboard'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-building-fill me-2 text-primary"></i>Hostel Management</h4>
            <p class="text-muted small mb-0">Manage hostels, rooms, allotments, gate passes and violations</p>
        </div>
    </div>

    {{-- Stats Row --}}
    <div class="row g-3 mb-4">
        @php
            $totalCapacity = $hostels->sum(fn($h) => \App\Models\HostelRoom::where('hostel_id', $h->id)->where('is_active', true)->sum('capacity') ?? 0);
        @endphp
        @foreach ([
            ['Total Hostels',  $hostels->count(),   'bi-building-fill',       'primary'],
            ['Total Rooms',    $totalRooms,          'bi-door-closed-fill',    'success'],
            ['Occupied Beds',  $occupied,            'bi-person-fill',         'warning'],
            ['Available Beds', $available,           'bi-check-circle-fill',   'info'],
        ] as [$label, $value, $icon, $color])
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center bg-{{ $color }} bg-opacity-15"
                        style="width:48px;height:48px;flex-shrink:0">
                        <i class="bi {{ $icon }} text-{{ $color }}" style="font-size:1.4rem"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-4 lh-1">{{ $value }}</div>
                        <div class="text-muted small">{{ $label }}</div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Quick Links --}}
    <div class="row g-3">
        @foreach([
            ['Hostels',      route('admin.hostel.hostels'),          'bi-buildings',                'primary', $hostels->count(),         'Manage hostels'],
            ['Rooms',        route('admin.hostel.rooms'),            'bi-door-open-fill',           'success', $totalRooms,               'Room management'],
            ['Allotments',   route('admin.hostel.allotments'),       'bi-person-lines-fill',        'info',    $occupied,                 'Student allotments'],
            ['Attendance',   route('admin.hostel.attendance-page'),  'bi-calendar-check-fill',      'warning', 'Daily',                   'Mark attendance'],
            ['Gate Passes',  route('admin.hostel.gate-passes-page'), 'bi-door-open',                'secondary',0,                       'Out/in tracking'],
            ['Maintenance',  route('admin.hostel.maintenance'),      'bi-tools',                    'primary', 0,                        'Repair requests'],
            ['Violations',   route('admin.hostel.violations-page'),  'bi-exclamation-triangle-fill','danger',  0,                        'Violation records'],
            ['Rules',        route('admin.hostel.rules-page'),       'bi-book-fill',                'dark',    0,                        'Hostel rules'],
        ] as [$label, $url, $icon, $color, $count, $desc])
        <div class="col-6 col-xl-3">
            <a href="{{ $url }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 text-center">
                    <div class="card-body py-4">
                        <div class="rounded-3 d-inline-flex align-items-center justify-content-center bg-{{ $color }} bg-opacity-15 mb-3"
                            style="width:56px;height:56px">
                            <i class="bi {{ $icon }} text-{{ $color }}" style="font-size:1.6rem"></i>
                        </div>
                        @if(is_numeric($count))
                            <div class="fw-bold fs-4 lh-1 mb-1">{{ $count }}</div>
                        @else
                            <div class="fw-bold fs-5 lh-1 mb-1">{{ $count }}</div>
                        @endif
                        <div class="fw-semibold">{{ $label }}</div>
                        <div class="text-muted small">{{ $desc }}</div>
                    </div>
                </div>
            </a>
        </div>
        @endforeach
    </div>
</div>
@endsection
