@extends('tenant.sms.layouts.app')

@php $header_title = 'Teacher Workload'; @endphp

@section('style')
    @include('tenant.sms.admin.smart_timetable._styles')
@endsection

@section('content')
<div class="container-fluid py-3 smart-tt">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Teacher Workload</h4>
            <p class="text-muted small mb-0">Review regular periods, substitutions and payroll-impact adjustments.</p>
        </div>
        <a href="{{ route('admin.smart-timetable.exchanges') }}" class="btn btn-outline-secondary stable-action"><i class="bi bi-arrow-left-right me-1"></i>Exchange</a>
    </div>

    <x-alert />

    <div class="row g-3 mb-3">
        <div class="col-xl-7">
            <div class="smart-panel h-100">
                <div class="panel-body">
                    <form method="GET" action="{{ route('admin.smart-timetable.workload') }}" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">From</label>
                            <input type="date" name="from" class="form-control" value="{{ $from }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">To</label>
                            <input type="date" name="to" class="form-control" value="{{ $to }}">
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-primary stable-action"><i class="bi bi-funnel-fill me-1"></i>Apply</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <form method="POST" action="{{ route('admin.smart-timetable.workload.adjustments.store') }}" class="smart-panel h-100">
                @csrf
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-plus-circle-fill text-success me-1"></i>Add Payroll Adjustment</h6></div>
                <div class="panel-body">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label">Teacher</label>
                            <select name="teacher_id" class="form-select" required>
                                <option value="">Select</option>
                                @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ trim($teacher->name.' '.$teacher->last_name) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select" required>
                                <option value="substitute_extra">Substitute Extra</option>
                                <option value="leave_deduction">Leave Deduction</option>
                                <option value="manual_adjustment">Manual Adjustment</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date</label>
                            <input type="date" name="work_date" class="form-control" value="{{ today()->toDateString() }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Periods</label>
                            <input type="number" name="periods" class="form-control" min="0" step="0.25" value="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Amount</label>
                            <input type="number" name="amount" class="form-control" min="0" step="0.01" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Remarks</label>
                            <input name="remarks" class="form-control" placeholder="Optional note">
                        </div>
                    </div>
                    <button class="btn btn-success w-100 mt-3 stable-action"><i class="bi bi-save me-1"></i>Save Adjustment</button>
                </div>
            </form>
        </div>
    </div>

    <div class="smart-panel">
        <div class="panel-head">
            <h6 class="panel-title"><i class="bi bi-people-fill text-primary me-1"></i>Workload Summary</h6>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted small">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} - {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
                @if($heEnabled ?? false)
                <span class="badge" style="background:rgba(139,92,246,.12);color:#8b5cf6;font-size:.68rem">
                    <i class="bi bi-mortarboard-fill me-1"></i>HE lectures included
                </span>
                @endif
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Teacher</th>
                        <th>Regular Weekly Periods</th>
                        <th>Substitute Periods</th>
                        @if($heEnabled ?? false)
                        <th style="color:#8b5cf6">
                            <i class="bi bi-mortarboard-fill me-1"></i>HE Lectures
                        </th>
                        <th style="color:#8b5cf6">HE Hours</th>
                        @endif
                        <th>Extra Pay</th>
                        <th>Deductions</th>
                        <th class="text-end pe-3">Net Adjustment</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($rows as $row)
                    @php $totalPeriods = $row['regular_periods'] + $row['substitute_periods']; @endphp
                    <tr>
                        <td class="ps-3 fw-semibold">
                            {{ trim($row['teacher']->name.' '.$row['teacher']->last_name) }}
                            <div class="text-muted small">{{ $row['teacher']->designationModel()?->name ?? 'Teacher' }}</div>
                        </td>
                        <td>{{ number_format($row['regular_periods'], 0) }}</td>
                        <td>{{ number_format($row['substitute_periods'], 0) }}</td>
                        @if($heEnabled ?? false)
                        <td>
                            @if($row['he_lectures'] > 0)
                            <span class="badge px-2 py-1" style="background:rgba(139,92,246,.1);color:#8b5cf6">
                                {{ $row['he_lectures'] }} lec.
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            @if($row['he_minutes'] > 0)
                            <span class="text-muted small">{{ round($row['he_minutes'] / 60, 1) }} hrs</span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        @endif
                        <td class="text-success">Rs. {{ number_format($row['extra_amount'], 2) }}</td>
                        <td class="text-danger">Rs. {{ number_format($row['deduction_amount'], 2) }}</td>
                        <td class="text-end pe-3 fw-bold {{ $row['net_adjustment'] >= 0 ? 'text-success' : 'text-danger' }}">
                            Rs. {{ number_format($row['net_adjustment'], 2) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ ($heEnabled ?? false) ? 8 : 6 }}" class="text-center text-muted py-4">No teacher records found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($heEnabled ?? false)
    <div class="mt-3">
        <a href="{{ route('admin.higher-ed.workload.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-mortarboard-fill me-1" style="color:#8b5cf6"></i>
            View Full HE Workload Report
        </a>
    </div>
    @endif
</div>
@endsection
