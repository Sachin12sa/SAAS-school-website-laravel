@extends('tenant.sms.layouts.app')

@section('style')
    @include('tenant.sms.admin.payroll._styles')
@endsection

@section('content')
@php
    $months = collect(range(1, 12))->mapWithKeys(fn($m) => [$m => \Carbon\Carbon::createFromDate(2024, $m, 1)->format('F')]);
    $statusClass = ['draft' => 'secondary', 'generated' => 'primary', 'paid' => 'success', 'cancelled' => 'danger'];
@endphp

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row align-items-center mb-4">
            <div class="col-sm-6">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width:46px;height:46px;font-size:1.4rem;">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">Staff Payslips</h4>
                        <span class="text-muted small">{{ $payslips->total() }} payroll records found</span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 text-end">
                <a href="{{ route('admin.staff-payslips.create') }}" class="btn btn-success px-4 shadow-sm">
                    <i class="bi bi-plus-circle me-2"></i>Generate Payslip
                </a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width:42px;height:42px;"><i class="bi bi-check2-circle"></i></div>
                    <div><div class="text-muted small">Paid Payroll</div><div class="fw-bold">Rs. {{ number_format($summary['paid'], 2) }}</div></div>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width:42px;height:42px;"><i class="bi bi-hourglass-split"></i></div>
                    <div><div class="text-muted small">Pending Payroll</div><div class="fw-bold">Rs. {{ number_format($summary['pending'], 2) }}</div></div>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width:42px;height:42px;"><i class="bi bi-calendar2-month"></i></div>
                    <div><div class="text-muted small">Filtered Total</div><div class="fw-bold">Rs. {{ number_format($summary['filtered_total'], 2) }}</div></div>
                </div></div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent py-3">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-funnel-fill me-2 text-success"></i>Filter payslips</h6>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.staff-payslips.index') }}" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Employee</label>
                        <select name="employee_id" class="form-select">
                            <option value="">All employees</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" {{ request('employee_id') == $employee->id ? 'selected' : '' }}>{{ $employee->name }} {{ $employee->last_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">All departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Year</label>
                        <input type="number" name="salary_year" class="form-control" value="{{ request('salary_year') }}" placeholder="{{ now()->year }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Month</label>
                        <select name="salary_month" class="form-select">
                            <option value="">All months</option>
                            @foreach ($months as $value => $label)
                                <option value="{{ $value }}" {{ request('salary_month') == $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All status</option>
                            @foreach (['draft' => 'Draft', 'generated' => 'Generated', 'paid' => 'Paid', 'cancelled' => 'Cancelled'] as $value => $label)
                                <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1 d-flex gap-2">
                        <button class="btn btn-success flex-fill" title="Search"><i class="bi bi-search"></i></button>
                        <a href="{{ route('admin.staff-payslips.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <x-alert />
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-table me-2 text-success"></i>Payslip Records</h6>
                <span class="badge bg-success bg-opacity-10 text-success">Page {{ $payslips->currentPage() }} of {{ $payslips->lastPage() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase text-secondary" style="font-size:.72rem;letter-spacing:.05em;">
                            <tr>
                                <th class="ps-4">Payslip</th>
                                <th>Employee</th>
                                <th>Period</th>
                                <th class="text-end">Earnings</th>
                                <th class="text-end">Deductions</th>
                                <th class="text-end">Net Salary</th>
                                <th>Status</th>
                                <th class="text-center pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($payslips as $payslip)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold small">{{ $payslip->payslip_no }}</div>
                                        <div class="text-muted" style="font-size:.72rem;">{{ optional($payslip->created_at)->format('d M Y') }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold small">{{ $payslip->employee?->name }} {{ $payslip->employee?->last_name }}</div>
                                        <div class="text-muted" style="font-size:.72rem;">{{ $payslip->employee?->designationModel()?->name ?? 'Staff' }}{{ $payslip->employee?->department?->name ? ' / '.$payslip->employee?->department?->name : '' }}</div>
                                    </td>
                                    <td class="small">{{ $payslip->month_name }}</td>
                                    <td class="text-end small">Rs. {{ number_format($payslip->total_earnings, 2) }}</td>
                                    <td class="text-end small text-danger">Rs. {{ number_format($payslip->total_deductions, 2) }}</td>
                                    <td class="text-end fw-semibold">Rs. {{ number_format($payslip->net_salary, 2) }}</td>
                                    <td><span class="badge bg-{{ $statusClass[$payslip->status] ?? 'secondary' }}">{{ ucfirst($payslip->status) }}</span></td>
                                    <td class="text-center pe-4">
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="{{ route('admin.staff-payslips.show', $payslip->id) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                                            @if ($payslip->status !== 'paid')
                                                <a href="{{ route('admin.staff-payslips.edit', $payslip->id) }}" class="btn btn-sm btn-outline-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="bi bi-receipt d-block text-muted mb-2" style="font-size:2.5rem;opacity:.35;"></i>
                                        <div class="fw-semibold small text-muted">No payslips found</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="text-muted small">Showing {{ $payslips->firstItem() ?? 0 }}-{{ $payslips->lastItem() ?? 0 }} of {{ $payslips->total() }}</span>
                {{ $payslips->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
