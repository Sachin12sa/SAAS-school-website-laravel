@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.payroll._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid"><h4 class="fw-semibold"><i class="bi bi-person-lines-fill text-danger me-2"></i>Salary Assign</h4></div></div>
<div class="app-content"><div class="container-fluid"><x-alert />
<div class="hr-panel mb-4"><div class="panel-head"><h6 class="panel-title">Select Ground</h6></div><div class="panel-body"><form class="row g-3 align-items-end"><div class="col-md-5"><label class="form-label small fw-semibold">Department</label><select name="department_id" class="form-select"><option value="">All</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id')==$d->id)>{{ $d->name }}</option>@endforeach</select></div><div class="col-md-5"><label class="form-label small fw-semibold">Designation</label><select name="designation_id" class="form-select"><option value="">All</option>@foreach($designations as $d)<option value="{{ $d->id }}" @selected(request('designation_id')==$d->id)>{{ $d->name }}</option>@endforeach</select></div><div class="col-md-2"><button class="btn btn-danger w-100"><i class="bi bi-funnel-fill me-1"></i>Filter</button></div></form></div></div>
<form method="POST" action="{{ route('admin.payroll.assignments.store') }}" class="hr-panel">@csrf
<div class="panel-head"><h6 class="panel-title"><i class="bi bi-people-fill me-1"></i>Employee Salary Assign</h6><button class="btn btn-sm btn-danger"><i class="bi bi-save me-1"></i>Save</button></div>
<div class="panel-body p-0"><div class="table-responsive"><table class="table table-hover mini-table mb-0"><thead><tr><th class="ps-3">Staff Id</th><th>Name</th><th>Designation</th><th>Department</th><th>Salary Grade</th></tr></thead><tbody>
@foreach($employees as $employee)<tr><td class="ps-3">{{ $employee->username ?? $employee->id }}</td><td class="fw-semibold">{{ $employee->name }} {{ $employee->last_name }}</td><td>{{ $employee->designation?->name ?? '-' }}</td><td>{{ $employee->department?->name ?? '-' }}</td><td><select name="assignments[{{ $employee->id }}]" class="form-select form-select-sm"><option value="">Select</option>@foreach($templates as $template)<option value="{{ $template->id }}" @selected($employee->salaryAssignment?->staff_salary_template_id==$template->id)>{{ $template->name }} - Rs. {{ number_format($template->net_salary,2) }}</option>@endforeach</select></td></tr>@endforeach
</tbody></table></div></div><div class="card-footer">{{ $employees->links() }}</div></form>
</div></div>
@endsection

