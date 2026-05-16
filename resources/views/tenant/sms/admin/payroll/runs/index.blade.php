@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.payroll._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <h4 class="fw-semibold mb-1"><i class="bi bi-calendar2-check-fill text-danger me-2"></i>Monthly Payroll Runs</h4>
    <p class="text-muted small mb-0">Generate, approve, and post monthly payroll to the ledger.</p>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

<div class="row g-3 mb-4">
    <div class="col-md-5">
        <div class="hr-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-play-circle me-1"></i>Generate Payroll</h6></div>
            <div class="panel-body">
                <form method="POST" action="{{ route('admin.payroll.runs.generate') }}">@csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Payroll Period *</label>
                        <input type="month" name="payroll_period" class="form-control" value="{{ now()->format('Y-m') }}" required>
                        <div class="form-text">Attendance must be locked for the period before generating.</div>
                    </div>
                    <button class="btn btn-danger w-100"><i class="bi bi-lightning-fill me-1"></i>Queue Payroll Generation</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="hr-panel">
    <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-check me-1"></i>Payroll History</h6></div>
    <div class="panel-body p-0"><div class="table-responsive"><table class="table table-hover mini-table mb-0">
        <thead><tr><th class="ps-3">Period</th><th>Employees</th><th>Total Net</th><th>Status</th><th class="text-center">Action</th></tr></thead>
        <tbody>
        @forelse($periods as $period => $runs)
        @php
            $totalNet  = $runs->sum('total_net');
            $totalEmp  = $runs->sum('total');
            $statuses  = $runs->pluck('status')->unique()->implode(', ');
        @endphp
        <tr>
            <td class="ps-3 fw-semibold">{{ $period }}</td>
            <td>{{ $totalEmp }}</td>
            <td class="fw-bold text-success">Rs. {{ number_format($totalNet, 2) }}</td>
            <td>
                @foreach($runs as $run)
                    <span class="badge bg-{{ match($run->status) { 'paid' => 'success', 'generated' => 'primary', 'draft' => 'warning', default => 'secondary' } }} me-1">
                        {{ ucfirst($run->status) }} ({{ $run->total }})
                    </span>
                @endforeach
            </td>
            <td class="text-center">
                <a href="{{ route('admin.payroll.runs.show', $period) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-eye"></i> View
                </a>
            </td>
        </tr>
        @empty
        <tr><td colspan="5" class="text-center py-4 text-muted">No payroll runs yet.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
</div>
</div></div>
@endsection
