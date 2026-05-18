@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.payroll._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <h4 class="fw-semibold mb-1"><i class="bi bi-sliders text-danger me-2"></i>Payroll Adjustments</h4>
    <p class="text-muted small mb-0">One queue for manual, attendance, duty, substitution, and higher-ed payroll changes before payslip generation.</p>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="hr-panel h-100"><div class="panel-body"><div class="text-muted small">Pending Approval</div><div class="fw-bold fs-5">{{ number_format($summary['pending_count']) }}</div></div></div></div>
    <div class="col-md-3"><div class="hr-panel h-100"><div class="panel-body"><div class="text-muted small">Pending Amount</div><div class="fw-bold fs-5">Rs. {{ number_format($summary['pending_amount'], 2) }}</div></div></div></div>
    <div class="col-md-3"><div class="hr-panel h-100"><div class="panel-body"><div class="text-muted small">Approved For Payslip</div><div class="fw-bold fs-5">Rs. {{ number_format($summary['approved_amount'], 2) }}</div></div></div></div>
    <div class="col-md-3"><div class="hr-panel h-100"><div class="panel-body"><div class="text-muted small">Processed</div><div class="fw-bold fs-5">Rs. {{ number_format($summary['processed_amount'], 2) }}</div></div></div></div>
</div>

<div class="row g-4">
    <div class="col-xl-4">
        <div class="hr-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-plus-circle me-1"></i>Add Manual Adjustment</h6></div>
            <div class="panel-body">
                <form method="POST" action="{{ route('admin.payroll.adjustments.store') }}">@csrf
                    <div class="mb-2"><label class="form-label fw-semibold small">Staff *</label><select name="employee_id" class="form-select" required><option value="">Select staff</option>@foreach($staff as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select></div>
                    <div class="mb-2"><label class="form-label fw-semibold small">Period *</label><input type="month" name="payroll_period" class="form-control" value="{{ request('period', now()->format('Y-m')) }}" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label fw-semibold small">Type *</label><select name="type" class="form-select" required><option value="earning">Earning</option><option value="deduction">Deduction</option></select></div>
                        <div class="col-6"><label class="form-label fw-semibold small">Amount *</label><input type="number" name="amount" class="form-control" step="0.01" min="0.01" required></div>
                    </div>
                    <div class="mb-2"><label class="form-label fw-semibold small">Title *</label><input type="text" name="title" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold small">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                    <button class="btn btn-danger w-100"><i class="bi bi-save me-1"></i>Add Adjustment</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-xl-8">
        <div class="hr-panel mb-3">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-funnel-fill me-1"></i>Filter & Sync</h6></div>
            <div class="panel-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3"><label class="form-label small fw-semibold">Period</label><input type="month" name="period" class="form-control" value="{{ request('period', now()->format('Y-m')) }}"></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Staff</label><select name="staff_id" class="form-select"><option value="">All staff</option>@foreach($staff as $person)<option value="{{ $person->id }}" @selected(request('staff_id') == $person->id)>{{ $person->name }}</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Approval</label><select name="approval_status" class="form-select"><option value="">All</option>@foreach(['pending','approved','rejected'] as $status)<option value="{{ $status }}" @selected(request('approval_status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                    <div class="col-md-3"><button class="btn btn-outline-primary w-100"><i class="bi bi-search me-1"></i>Filter</button></div>
                </form>
                <div class="d-flex gap-2 mt-3">
                    <form method="POST" action="{{ route('admin.payroll.adjustments.sync-attendance') }}">@csrf<input type="hidden" name="payroll_period" value="{{ request('period', now()->format('Y-m')) }}"><button class="btn btn-outline-warning btn-sm"><i class="bi bi-calendar-check me-1"></i>Sync Absences</button></form>
                    <form method="POST" action="{{ route('admin.payroll.adjustments.sync-timetable') }}">@csrf<input type="hidden" name="payroll_period" value="{{ request('period', now()->format('Y-m')) }}"><button class="btn btn-outline-info btn-sm"><i class="bi bi-table me-1"></i>Sync Substitutions</button></form>
                </div>
            </div>
        </div>
        <div class="hr-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-ul me-1"></i>Adjustment Queue ({{ $adjustments->total() }})</h6></div>
            <div class="panel-body p-0"><div class="table-responsive"><table class="table table-hover mini-table mb-0">
                <thead><tr><th class="ps-3">Staff</th><th>Period</th><th>Type</th><th>Title</th><th>Amount</th><th>Source</th><th>Approval</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                @forelse($adjustments as $adj)
                <tr>
                    <td class="ps-3 small fw-semibold">{{ $adj->staff?->name ?? '—' }}</td>
                    <td class="small">{{ $adj->period_start?->format('Y-m-d') }} to {{ $adj->period_end?->format('Y-m-d') }}</td>
                    <td><span class="badge bg-{{ $adj->type === 'earning' ? 'success' : 'danger' }}">{{ ucfirst($adj->type) }}</span></td>
                    <td class="small">{{ $adj->title }}<div class="text-muted">{{ ucfirst($adj->status) }}</div></td>
                    <td class="fw-semibold">Rs. {{ number_format($adj->amount, 2) }}</td>
                    <td class="text-muted small">{{ ucfirst(str_replace('_', ' ', $adj->source)) }}</td>
                    <td><span class="badge bg-{{ ['pending'=>'warning text-dark','approved'=>'success','rejected'=>'secondary'][$adj->approval_status] ?? 'secondary' }}">{{ ucfirst($adj->approval_status) }}</span></td>
                    <td class="text-center">
                        @if($adj->status === 'pending' && $adj->approval_status === 'pending')
                        <form method="POST" action="{{ route('admin.payroll.adjustments.status', $adj) }}" class="d-inline">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="btn btn-xs btn-success" title="Approve"><i class="bi bi-check-lg"></i></button></form>
                        <form method="POST" action="{{ route('admin.payroll.adjustments.status', $adj) }}" class="d-inline">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="btn btn-xs btn-outline-danger" title="Reject"><i class="bi bi-x-lg"></i></button></form>
                        @else
                            <span class="text-muted small">{{ $adj->approver?->name ?: '—' }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">No adjustments found.</td></tr>
                @endforelse
                </tbody>
            </table></div></div>
            <div class="card-footer">{{ $adjustments->links() }}</div>
        </div>
    </div>
</div>
</div></div>
@endsection
