@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.payroll._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid"><h4 class="fw-semibold"><i class="bi bi-cash-coin text-danger me-2"></i>Advance Salary</h4></div></div>
<div class="app-content"><div class="container-fluid"><x-alert />
<div class="row g-4">
<div class="col-xl-4"><form method="POST" action="{{ route('admin.payroll.advances.store') }}" class="hr-panel">@csrf
<div class="panel-head"><h6 class="panel-title"><i class="bi bi-plus-circle me-1"></i>Advance Salary Request</h6></div><div class="panel-body">
<div class="mb-3"><label class="form-label small fw-semibold">Applicant *</label><select name="employee_id" class="form-select" required><option value="">Select Employee</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->name }} {{ $e->last_name }}</option>@endforeach</select></div>
<div class="mb-3"><label class="form-label small fw-semibold">Deduct Month *</label><input name="deduct_month_input" type="month" class="form-control" value="{{ now()->format('Y-m') }}" required></div>
<div class="mb-3"><label class="form-label small fw-semibold">Amount *</label><input name="amount" type="number" step="0.01" min="1" class="form-control" required></div>
<div class="mb-3"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="pending">Pending</option><option value="approved">Approved</option><option value="paid">Payment</option><option value="rejected">Rejected</option></select></div>
<div class="mb-3"><label class="form-label small fw-semibold">Reason</label><textarea name="reason" class="form-control" rows="4"></textarea></div>
<button class="btn btn-danger w-100"><i class="bi bi-check-circle me-1"></i>Apply</button>
</div></form></div>
<div class="col-xl-8"><div class="hr-panel"><div class="panel-head"><h6 class="panel-title"><i class="bi bi-people-fill me-1"></i>Advance Salary</h6></div>
<div class="panel-body p-0"><div class="table-responsive"><table class="table table-hover mini-table mb-0"><thead><tr><th class="ps-3">Applicant</th><th>Deduct Month</th><th>Applied On</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($advances as $advance)<tr><td class="ps-3"><strong>{{ $advance->employee?->name }} {{ $advance->employee?->last_name }}</strong><div class="text-muted small">{{ $advance->employee?->username }}</div></td><td>{{ $advance->deduct_period }}</td><td>{{ $advance->applied_on?->format('d M Y') }}</td><td class="money">Rs. {{ number_format($advance->amount,2) }}</td><td><span class="pay-badge bg-{{ ['pending'=>'warning','approved'=>'primary','paid'=>'success','rejected'=>'danger'][$advance->status] }} text-white">{{ ucfirst($advance->status === 'paid' ? 'Payment' : $advance->status) }}</span></td><td><form method="POST" action="{{ route('admin.payroll.advances.status',$advance) }}" class="d-flex gap-2">@csrf @method('PATCH')<select name="status" class="form-select form-select-sm"><option value="pending">Pending</option><option value="approved">Approved</option><option value="paid">Payment</option><option value="rejected">Rejected</option></select><button class="btn btn-sm btn-outline-primary"><i class="bi bi-check"></i></button></form></td></tr>@empty<tr><td colspan="6" class="text-center py-4 text-muted">No advance salary records.</td></tr>@endforelse
</tbody></table></div></div><div class="card-footer">{{ $advances->links() }}</div></div></div>
</div></div></div>
@endsection

