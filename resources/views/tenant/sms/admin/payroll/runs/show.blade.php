@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.payroll._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('admin.payroll.runs.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h4 class="fw-semibold mb-0"><i class="bi bi-receipt text-danger me-2"></i>Payroll — {{ $period }}</h4>
            <p class="text-muted small mb-0">Review, approve, and post salary to the ledger.</p>
        </div>
    </div>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

@if($summary)
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Employees</div><div class="fw-bold fs-5">{{ $summary->employee_count }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Total Earnings</div><div class="fw-bold text-success">Rs. {{ number_format($summary->total_earnings, 0) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Total Deductions</div><div class="fw-bold text-danger">Rs. {{ number_format($summary->total_deductions, 0) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Net Payable</div><div class="fw-bold fs-5">Rs. {{ number_format($summary->total_net, 0) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">Total Tax</div><div class="fw-bold">Rs. {{ number_format($summary->total_tax, 0) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center p-2"><div class="small text-muted">PF / SSF</div><div class="fw-bold">Rs. {{ number_format($summary->total_pf + $summary->total_ssf, 0) }}</div></div></div>
</div>
@endif

<div class="d-flex gap-2 mb-3 flex-wrap">
    @if(!$allGenerated)
    <form method="POST" action="{{ route('admin.payroll.runs.approve', $period) }}">@csrf
        <button class="btn btn-primary"><i class="bi bi-check2-all me-1"></i>Approve All Drafts</button>
    </form>
    @endif
    @if($allGenerated && $accounts->count())
    <form method="POST" action="{{ route('admin.payroll.runs.post-ledger', $period) }}" class="d-flex gap-2">@csrf
        <select name="office_account_id" class="form-select" style="width:200px" required>
            <option value="">Select Account</option>
            @foreach($accounts as $acc)<option value="{{ $acc->id }}">{{ $acc->account_name }}</option>@endforeach
        </select>
        <button class="btn btn-success"><i class="bi bi-bank me-1"></i>Post to Ledger</button>
    </form>
    @endif
</div>

@if(!$isLocked)
<div class="alert alert-warning"><i class="bi bi-lock-fill me-1"></i>Attendance is not locked for this period. Go to <a href="{{ route('admin.payroll.attendance-locks.index') }}">Attendance Locks</a> first.</div>
@endif

<div class="hr-panel">
    <div class="panel-head"><h6 class="panel-title"><i class="bi bi-people me-1"></i>Payslip Details</h6></div>
    <div class="panel-body p-0"><div class="table-responsive"><table class="table table-hover mini-table mb-0">
        <thead><tr><th class="ps-3">Employee</th><th>Present</th><th>Absent</th><th>Basic</th><th>Earnings</th><th>PF/SSF</th><th>Tax</th><th>Net</th><th>Status</th><th class="text-center">PDF</th></tr></thead>
        <tbody>
        @forelse($payslips as $payslip)
        <tr>
            <td class="ps-3">
                <div class="fw-semibold small">{{ $payslip->employee->name ?? '—' }}</div>
                <div class="text-muted" style="font-size:.75rem">{{ $payslip->payslip_no }}</div>
            </td>
            <td>{{ $payslip->present_days }}</td>
            <td>{{ $payslip->absent_days > 0 ? '<span class="text-danger">'.$payslip->absent_days.'</span>' : '0' }}</td>
            <td>{{ number_format($payslip->basic_salary, 0) }}</td>
            <td class="text-success">{{ number_format($payslip->total_earnings, 0) }}</td>
            <td>{{ number_format($payslip->pf_amount + $payslip->ssf_amount, 0) }}</td>
            <td>{{ number_format($payslip->income_tax + $payslip->social_security_tax, 0) }}</td>
            <td class="fw-bold">Rs. {{ number_format($payslip->net_salary, 0) }}</td>
            <td><span class="badge bg-{{ match($payslip->status) { 'paid' => 'success', 'generated' => 'primary', 'draft' => 'warning', default => 'secondary' } }}">{{ ucfirst($payslip->status) }}</span></td>
            <td class="text-center">
                @if($payslip->pdf_path)
                    <a href="{{ Storage::url($payslip->pdf_path) }}" class="btn btn-xs btn-outline-secondary" target="_blank"><i class="bi bi-filetype-pdf"></i></a>
                @else
                    <span class="text-muted small">—</span>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="10" class="text-center py-4 text-muted">No payslips found for this period.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
    <div class="card-footer">{{ $payslips->links() }}</div>
</div>
</div></div>
@endsection
