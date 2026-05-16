@extends('tenant.sms.layouts.app')

@php
    $header_title = 'Payroll Adjustments';
    $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => \Carbon\Carbon::createFromDate(2024, $m, 1)->format('F')]);
    $badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
@endphp

@section('style')
    @include('tenant.sms.admin.payroll._styles')
@endsection

@section('content')
<div class="container-fluid py-3 payroll-stable">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-cash-coin text-success me-2"></i>Payroll Adjustments</h4>
            <p class="text-muted small mb-0">Approve timetable, duty, leave and manual payroll changes before payslip generation.</p>
        </div>
        <a href="{{ route('admin.staff-payslips.index') }}" class="btn btn-outline-success"><i class="bi bi-receipt-cutoff me-1"></i>Payslips</a>
    </div>

    <x-alert />

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="hr-panel h-100"><div class="panel-body"><div class="text-muted small">Pending Approval</div><div class="fw-bold fs-5">{{ number_format($summary['pending_count']) }}</div></div></div></div>
        <div class="col-md-3"><div class="hr-panel h-100"><div class="panel-body"><div class="text-muted small">Pending Amount</div><div class="fw-bold fs-5">Rs. {{ number_format((float) $summary['pending_amount'], 2) }}</div></div></div></div>
        <div class="col-md-3"><div class="hr-panel h-100"><div class="panel-body"><div class="text-muted small">Approved For Payslip</div><div class="fw-bold fs-5">Rs. {{ number_format((float) $summary['approved_amount'], 2) }}</div></div></div></div>
        <div class="col-md-3"><div class="hr-panel h-100"><div class="panel-body"><div class="text-muted small">Processed</div><div class="fw-bold fs-5">Rs. {{ number_format((float) $summary['processed_amount'], 2) }}</div></div></div></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-4">
            <form method="POST" action="{{ route('admin.payroll.adjustments.generate') }}" class="hr-panel h-100">
                @csrf
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-arrow-repeat me-1"></i>Prepare From Workload</h6></div>
                <div class="panel-body">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Year</label>
                            <input type="number" name="salary_year" class="form-control" value="{{ now()->year }}" min="2000" max="2100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Month</label>
                            <select name="salary_month" class="form-select">
                                @foreach($months as $value => $label)
                                    <option value="{{ $value }}" @selected(now()->month === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Staff</label>
                            <select name="staff_id" class="form-select">
                                <option value="">All active contracts</option>
                                @foreach($staff as $person)
                                    <option value="{{ $person->id }}">{{ trim($person->name.' '.$person->last_name) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button class="btn btn-success w-100 mt-3"><i class="bi bi-arrow-repeat me-1"></i>Prepare Adjustments</button>
                </div>
            </form>
        </div>
        <div class="col-xl-8">
            <form method="GET" action="{{ route('admin.payroll.adjustments') }}" class="hr-panel h-100">
                <div class="panel-head"><h6 class="panel-title"><i class="bi bi-funnel-fill me-1"></i>Filter</h6></div>
                <div class="panel-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Staff</label>
                            <select name="staff_id" class="form-select">
                                <option value="">All staff</option>
                                @foreach($staff as $person)
                                    <option value="{{ $person->id }}" @selected(request('staff_id') == $person->id)>{{ trim($person->name.' '.$person->last_name) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Approval</label>
                            <select name="approval_status" class="form-select">
                                <option value="">All</option>
                                @foreach(['pending', 'approved', 'rejected'] as $status)
                                    <option value="{{ $status }}" @selected(request('approval_status') === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Type</label>
                            <select name="type" class="form-select">
                                <option value="">All</option>
                                <option value="earning" @selected(request('type') === 'earning')>Earning</option>
                                <option value="deduction" @selected(request('type') === 'deduction')>Deduction</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Source</label>
                            <select name="source" class="form-select">
                                <option value="">All</option>
                                @foreach(['contract_delta', 'overtime', 'duty', 'manual', 'leave', 'substitution'] as $source)
                                    <option value="{{ $source }}" @selected(request('source') === $source)>{{ str_replace('_', ' ', ucfirst($source)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button class="btn btn-success flex-fill"><i class="bi bi-search"></i></button>
                            <a href="{{ route('admin.payroll.adjustments') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="hr-panel">
        <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-check me-1"></i>Adjustment Queue</h6></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Staff</th>
                        <th>Source</th>
                        <th>Title</th>
                        <th>Period</th>
                        <th class="text-end">Minutes</th>
                        <th class="text-end">Amount</th>
                        <th>Approval</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($adjustments as $adjustment)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ trim($adjustment->staff?->name.' '.$adjustment->staff?->last_name) }}</div>
                                <div class="text-muted small">{{ $adjustment->staff?->designation?->name }}</div>
                            </td>
                            <td class="text-capitalize">{{ str_replace('_', ' ', $adjustment->source) }}</td>
                            <td>
                                <div class="fw-semibold">{{ $adjustment->title }}</div>
                                <div class="text-muted small">{{ ucfirst($adjustment->type) }} · {{ ucfirst($adjustment->status) }}</div>
                            </td>
                            <td>{{ $adjustment->period_start?->format('Y-m-d') ?? '-' }} to {{ $adjustment->period_end?->format('Y-m-d') ?? '-' }}</td>
                            <td class="text-end">{{ number_format((int) $adjustment->minutes) }}</td>
                            <td class="text-end">Rs. {{ number_format((float) $adjustment->amount, 2) }}</td>
                            <td><span class="badge bg-{{ $badge[$adjustment->approval_status] ?? 'secondary' }}">{{ ucfirst($adjustment->approval_status ?? 'pending') }}</span></td>
                            <td class="text-end pe-3">
                                @if($adjustment->status === 'pending' && $adjustment->approval_status === 'pending')
                                    <div class="d-flex justify-content-end gap-1">
                                        <form method="POST" action="{{ route('admin.payroll.adjustments.approve', $adjustment) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-success"><i class="bi bi-check2"></i></button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.payroll.adjustments.reject', $adjustment) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted small">{{ $adjustment->approver?->name ?: '-' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No payroll adjustments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="panel-body">{{ $adjustments->links() }}</div>
    </div>
</div>
@endsection
