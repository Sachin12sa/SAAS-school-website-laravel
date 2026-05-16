@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.payroll._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <h4 class="fw-semibold mb-1"><i class="bi bi-cash-coin text-danger me-2"></i>Staff Loans</h4>
    <p class="text-muted small mb-0">Disburse loans and track automatic EMI deductions from monthly payroll.</p>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

<div class="row g-4">
    <div class="col-xl-4">
        <div class="hr-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-plus-circle me-1"></i>Disburse Loan</h6></div>
            <div class="panel-body">
                <form method="POST" action="{{ route('admin.payroll.loans.store') }}">@csrf
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">Employee *</label>
                        <select name="employee_id" class="form-select" required>
                            <option value="">Select employee</option>
                            @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Loan Amount *</label>
                            <input type="number" name="loan_amount" class="form-control" step="0.01" min="1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Interest Rate %</label>
                            <input type="number" name="interest_rate" class="form-control" step="0.01" min="0" value="0">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">Monthly EMI *</label>
                        <input type="number" name="emi_amount" class="form-control" step="0.01" min="1" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">Disbursement Date *</label>
                        <input type="date" name="disbursed_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Purpose</label>
                        <textarea name="purpose" class="form-control" rows="2" placeholder="Medical, Housing, etc."></textarea>
                    </div>
                    <button class="btn btn-danger w-100"><i class="bi bi-save me-1"></i>Disburse Loan</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-xl-8">
        <div class="hr-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-ul me-1"></i>Active & Closed Loans</h6></div>
            <div class="panel-body p-0"><div class="table-responsive"><table class="table table-hover mini-table mb-0">
                <thead><tr><th class="ps-3">Employee</th><th>Loan</th><th>EMI</th><th>Paid</th><th>Balance</th><th>Status</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                @forelse($loans as $loan)
                <tr>
                    <td class="ps-3 fw-semibold small">{{ $loan->employee->name ?? '—' }}</td>
                    <td>Rs. {{ number_format($loan->loan_amount, 0) }}</td>
                    <td>Rs. {{ number_format($loan->emi_amount, 0) }}/mo</td>
                    <td class="text-success">Rs. {{ number_format($loan->total_paid, 0) }}</td>
                    <td class="fw-bold {{ $loan->remaining_balance > 0 ? 'text-danger' : 'text-muted' }}">
                        Rs. {{ number_format($loan->remaining_balance, 0) }}
                    </td>
                    <td>
                        <span class="badge bg-{{ match($loan->status) { 'active' => 'success', 'closed' => 'secondary', 'paused' => 'warning', default => 'secondary' } }}">
                            {{ ucfirst($loan->status) }}
                        </span>
                    </td>
                    <td class="text-center">
                        <a href="{{ route('admin.payroll.loans.show', $loan) }}" class="btn btn-xs btn-outline-primary"><i class="bi bi-eye"></i></a>
                        @if($loan->status === 'active')
                        <form method="POST" action="{{ route('admin.payroll.loans.update', $loan) }}" class="d-inline">@csrf @method('PUT')
                            <input type="hidden" name="status" value="paused">
                            <button class="btn btn-xs btn-outline-warning" title="Pause EMI"><i class="bi bi-pause-fill"></i></button>
                        </form>
                        @elseif($loan->status === 'paused')
                        <form method="POST" action="{{ route('admin.payroll.loans.update', $loan) }}" class="d-inline">@csrf @method('PUT')
                            <input type="hidden" name="status" value="active">
                            <button class="btn btn-xs btn-success" title="Resume EMI"><i class="bi bi-play-fill"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">No loans yet.</td></tr>
                @endforelse
                </tbody>
            </table></div></div>
            <div class="card-footer">{{ $loans->links() }}</div>
        </div>
    </div>
</div>
</div></div>
@endsection
