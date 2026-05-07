@extends('tenant.sms.layouts.app')

@section('style')
    @include('tenant.sms.admin.payroll._styles')
@endsection

@section('content')
@php
    $monthName = \Carbon\Carbon::createFromDate($year, $month, 1)->format('F Y');
    $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => \Carbon\Carbon::createFromDate(2024, $m, 1)->format('F')]);
    $statusMeta = [
        'draft' => ['Draft', 'secondary'],
        'generated' => ['Generated', 'info'],
        'paid' => ['Salary Paid', 'success'],
        'cancelled' => ['Cancelled', 'danger'],
    ];
@endphp

<div class="app-content-header payroll-stable">
    <div class="container-fluid">
        <div class="row align-items-center mb-4">
            <div class="col-sm-6">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width:46px;height:46px;font-size:1.4rem;">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">Salary Payment</h4>
                        <span class="text-muted small">Review and generate payroll for {{ $monthName }}</span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
                <a href="{{ route('admin.staff-payslips.index', ['salary_year' => $year, 'salary_month' => $month]) }}" class="btn btn-success px-4 shadow-sm">
                    <i class="bi bi-receipt-cutoff me-2"></i>Payslip Records
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent py-3">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-funnel-fill me-2 text-success"></i>Filter salary month</h6>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.payroll.payments') }}" class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold small">Year</label>
                        <input name="salary_year" type="number" min="2000" max="2100" class="form-control" value="{{ $year }}">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold small">Month</label>
                        <select name="salary_month" class="form-select">
                            @foreach($months as $value => $label)
                                <option value="{{ $value }}" @selected($month == $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-success w-100"><i class="bi bi-search me-1"></i>Filter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="app-content payroll-stable">
    <div class="container-fluid">
        <x-alert />
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-people-fill me-2 text-success"></i>Staff List - {{ $monthName }}</h6>
                <span class="badge bg-success bg-opacity-10 text-success">Page {{ $employees->currentPage() }} of {{ $employees->lastPage() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase text-secondary" style="font-size:.72rem;letter-spacing:.05em;">
                            <tr>
                                <th class="ps-4">Staff Id</th>
                                <th>Name</th>
                                <th>Designation</th>
                                <th>Department</th>
                                <th>Salary Grade</th>
                                <th>Basic Salary</th>
                                <th>Status</th>
                                <th class="text-center pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($employees as $employee)
                                @php
                                    $existing = $paidMap->get($employee->id);
                                    $tpl = $employee->salaryAssignment?->template;
                                    $meta = $existing ? ($statusMeta[$existing->status] ?? [ucfirst($existing->status), 'secondary']) : ['Salary Unpaid', 'info'];
                                @endphp
                                <tr>
                                    <td class="ps-4">{{ $employee->username ?? $employee->id }}</td>
                                    <td class="fw-semibold">{{ $employee->name }} {{ $employee->last_name }}</td>
                                    <td>{{ $employee->designation?->name ?? '-' }}</td>
                                    <td>{{ $employee->department?->name ?? '-' }}</td>
                                    <td>{{ $tpl?->name ?? '-' }}</td>
                                    <td class="money">Rs. {{ number_format($tpl?->basic_salary ?? 0, 2) }}</td>
                                    <td><span class="pay-badge bg-{{ $meta[1] }} text-white">{{ $meta[0] }}</span></td>
                                    <td class="text-center pe-4">
                                        @if($existing)
                                            <div class="d-flex justify-content-center gap-2">
                                                <a href="{{ route('admin.staff-payslips.show', $existing) }}" class="btn btn-sm btn-outline-primary" title="View payslip"><i class="bi bi-eye"></i></a>
                                                @if($existing->status !== 'paid')
                                                    <a href="{{ route('admin.staff-payslips.edit', $existing) }}" class="btn btn-sm btn-outline-warning" title="Edit generated payslip"><i class="bi bi-pencil"></i></a>
                                                @endif
                                            </div>
                                        @elseif($tpl)
                                            <a class="btn btn-sm btn-success" href="{{ route('admin.staff-payslips.create', ['employee_id' => $employee->id, 'salary_year' => $year, 'salary_month' => $month]) }}">
                                                <i class="bi bi-receipt-cutoff me-1"></i>Generate
                                            </a>
                                        @else
                                            <span class="text-muted small">Assign grade first</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted py-5">No staff found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="text-muted small">Showing {{ $employees->firstItem() ?? 0 }}-{{ $employees->lastItem() ?? 0 }} of {{ $employees->total() }}</span>
                {{ $employees->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
