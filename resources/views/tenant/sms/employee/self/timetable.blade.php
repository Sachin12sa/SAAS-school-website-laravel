@extends('tenant.sms.layouts.app')
@php $header_title = 'My Timetable'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="mb-4">
        <h4 class="fw-bold mb-1"><i class="bi bi-calendar3-week-fill me-2 text-primary"></i>My Teaching Timetable</h4>
        <p class="text-muted small mb-0">Your assigned subjects and schedule across all classes.</p>
    </div>

    <x-alert />

    {{-- Today's classes --}}
    @if($todaySlots->isNotEmpty())
    <div class="card border-0 shadow-sm mb-4" style="border-left:4px solid #2563eb!important">
        <div class="card-header border-bottom py-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-sun-fill text-warning me-2"></i>Today — {{ $today }}</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Time</th>
                            <th>Subject</th>
                            <th>Class</th>
                            <th>Section</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($todaySlots as $slot)
                        <tr @class(['table-secondary' => $slot->is_break])>
                            <td class="ps-3 small fw-semibold">
                                {{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }}
                                — {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}
                            </td>
                            <td>
                                @if($slot->is_break)
                                    <span class="text-muted small italic">{{ $slot->break_label ?? 'Break' }}</span>
                                @else
                                    <span class="fw-semibold small">{{ $slot->subject_name }}</span>
                                @endif
                            </td>
                            <td class="small">{{ $slot->class_name }}</td>
                            <td class="small text-muted">{{ $slot->section_name ?? '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    {{-- Weekly timetable --}}
    @php
        $days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        $activeDays = $byDay->keys()->toArray();
    @endphp

    @foreach($days as $day)
        @if(isset($byDay[$day]))
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header border-bottom py-2 d-flex align-items-center gap-2">
                <span class="badge {{ $day === $today ? 'bg-primary' : 'bg-secondary' }}">{{ $day }}</span>
                <span class="small text-muted">{{ $byDay[$day]->where('is_break', false)->count() }} period(s)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width:160px">Time</th>
                                <th>Subject</th>
                                <th>Class / Section</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($byDay[$day] as $slot)
                            <tr @class(['bg-light text-muted' => $slot->is_break])>
                                <td class="ps-3 small">
                                    {{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }}
                                    — {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}
                                </td>
                                <td>
                                    @if($slot->is_break)
                                        <em class="small text-muted">{{ $slot->break_label ?? 'Break' }}</em>
                                    @else
                                        <span class="fw-semibold small">{{ $slot->subject_name }}</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @if(!$slot->is_break)
                                        {{ $slot->class_name }}
                                        @if($slot->section_name)
                                            <span class="text-muted">/ {{ $slot->section_name }}</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
    @endforeach

    @if($byDay->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-calendar3 fs-2 d-block mb-2"></i>
            No timetable assigned yet. Contact your admin.
        </div>
    </div>
    @endif

</div>
@endsection
