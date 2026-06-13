@extends('tenant.sms.layouts.app')

@php $header_title = 'Schedule Exchange'; @endphp

@section('style')
    @include('tenant.sms.admin.smart_timetable._styles')
@endsection

@section('content')
<div class="container-fluid py-3 smart-tt">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-arrow-left-right text-primary me-2"></i>Schedule Exchange</h4>
            <p class="text-muted small mb-0">Swap two periods temporarily or permanently and keep an audit trail.</p>
        </div>
        <a href="{{ route('admin.smart-timetable.workload') }}" class="btn btn-outline-primary stable-action"><i class="bi bi-bar-chart-fill me-1"></i>Workload</a>
    </div>

    <x-alert />

    <div class="row g-3">
        <div class="col-xl-5">
            <form method="POST" action="{{ route('admin.smart-timetable.exchanges.store') }}" class="smart-panel">
                @csrf
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-pencil-square text-primary me-1"></i>Create Exchange</h6></div>
                <div class="panel-body">
                    <div class="mb-3">
                        <label class="form-label">From Period *</label>
                        <select name="from_slot_id" class="form-select" required>
                            <option value="">Select period</option>
                            @foreach($slots as $slot)
                                <option value="{{ $slot->id }}">
                                    {{ substr($slot->start_time,0,5) }} {{ $slot->classRoom?->name }}{{ $slot->section?->name ? ' / '.$slot->section->name : '' }} - {{ $slot->subject?->name }} ({{ $slot->teacher?->name ?? 'No teacher' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">To Period *</label>
                        <select name="to_slot_id" class="form-select" required>
                            <option value="">Select period</option>
                            @foreach($slots as $slot)
                                <option value="{{ $slot->id }}">
                                    {{ substr($slot->start_time,0,5) }} {{ $slot->classRoom?->name }}{{ $slot->section?->name ? ' / '.$slot->section->name : '' }} - {{ $slot->subject?->name }} ({{ $slot->teacher?->name ?? 'No teacher' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label">Start Date *</label>
                            <input type="date" name="starts_on" class="form-control" value="{{ today()->toDateString() }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Date</label>
                            <input type="date" name="ends_on" class="form-control">
                        </div>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col-md-6">
                            <label class="form-label">Mode *</label>
                            <select name="exchange_mode" class="form-select" required>
                                <option value="temporary">Temporary</option>
                                <option value="permanent">Permanent</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="apply_now" value="0">
                                <input class="form-check-input" type="checkbox" name="apply_now" value="1" id="applyExchangeNow" checked>
                                <label class="form-check-label" for="applyExchangeNow">Apply now</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2"></textarea>
                    </div>
                    <button class="btn btn-primary w-100 mt-3 stable-action"><i class="bi bi-save me-1"></i>Save Exchange</button>
                </div>
            </form>
        </div>

        <div class="col-xl-7">
            <div class="smart-panel mb-3">
                <div class="panel-body">
                    <form method="GET" action="{{ route('admin.smart-timetable.exchanges') }}" class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label">Day</label>
                            <select name="week_id" class="form-select">
                                @foreach($weeks as $week)
                                    <option value="{{ $week->id }}" @selected((int)$weekId === (int)$week->id)>{{ $week->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <button class="btn btn-outline-primary stable-action"><i class="bi bi-funnel-fill me-1"></i>Filter Periods</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="smart-panel">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-clock-history text-primary me-1"></i>Recent Exchanges</h6></div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-3">Date</th><th>Period</th><th>Mode</th><th>Status</th><th>By</th></tr></thead>
                        <tbody>
                        @forelse($changes as $change)
                            <tr>
                                <td class="ps-3">{{ bs_date($change->starts_on, 'd M Y') }}{{ $change->ends_on ? ' - '.bs_date($change->ends_on, 'd M Y') : '' }}</td>
                                <td>{{ $change->classSlot?->subject?->name ?? 'Exchange' }}<div class="text-muted small">{{ $change->classSlot?->classRoom?->name }}</div></td>
                                <td class="text-capitalize">{{ $change->new_value['mode'] ?? '-' }}</td>
                                <td><span class="badge bg-{{ $change->status === 'applied' ? 'success' : 'warning' }}">{{ ucfirst($change->status) }}</span></td>
                                <td>{{ $change->requester?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No exchange records yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
