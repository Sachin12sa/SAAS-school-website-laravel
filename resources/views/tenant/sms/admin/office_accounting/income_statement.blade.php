@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-file-earmark-bar-graph me-2 text-primary"></i>Income Statement (P&amp;L)</h4><small class="text-muted">Cash basis · {{ \Carbon\Carbon::parse($pl['from'])->format('d M Y') }} → {{ \Carbon\Carbon::parse($pl['to'])->format('d M Y') }}</small></div>
        <div class="col-auto d-flex gap-2">
            <form method="GET" class="d-flex gap-2 align-items-end">
                <input type="date" name="from" value="{{ $pl['from'] }}" class="form-control form-control-sm">
                <input type="date" name="to" value="{{ $pl['to'] }}" class="form-control form-control-sm">
                <button class="btn btn-primary btn-sm">Apply</button>
            </form>
            <a href="{{ route('admin.office-accounting.command-center') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
            <button onclick="window.print()" class="btn btn-outline-dark btn-sm"><i class="bi bi-printer"></i></button>
        </div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-success bg-opacity-10 border-0"><h6 class="mb-0 fw-bold text-success"><i class="bi bi-arrow-down-circle me-1"></i>Income</h6></div>
                    <div class="card-body p-0"><table class="table table-sm mb-0">
                        <tbody>
                            @forelse($pl['income'] as $r)
                            <tr><td>{{ $r['label'] }}</td><td class="text-end fw-semibold">Rs. {{ number_format($r['amount'],2) }}</td></tr>
                            @empty<tr><td colspan="2" class="text-center text-muted py-3">No income in this period.</td></tr>@endforelse
                        </tbody>
                        <tfoot class="table-light"><tr class="fw-bold"><td>Total Income</td><td class="text-end text-success">Rs. {{ number_format($pl['total_income'],2) }}</td></tr></tfoot>
                    </table></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-danger bg-opacity-10 border-0"><h6 class="mb-0 fw-bold text-danger"><i class="bi bi-arrow-up-circle me-1"></i>Expense</h6></div>
                    <div class="card-body p-0"><table class="table table-sm mb-0">
                        <tbody>
                            @forelse($pl['expense'] as $r)
                            <tr><td>{{ $r['label'] }}</td><td class="text-end fw-semibold">Rs. {{ number_format($r['amount'],2) }}</td></tr>
                            @empty<tr><td colspan="2" class="text-center text-muted py-3">No expense in this period.</td></tr>@endforelse
                        </tbody>
                        <tfoot class="table-light"><tr class="fw-bold"><td>Total Expense</td><td class="text-end text-danger">Rs. {{ number_format($pl['total_expense'],2) }}</td></tr></tfoot>
                    </table></div>
                </div>
            </div>
        </div>
        <div class="card border-0 shadow-sm rounded-3 mt-3">
            <div class="card-body d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">Net {{ $pl['is_surplus'] ? 'Surplus' : 'Deficit' }}</h5>
                <h4 class="mb-0 fw-bold {{ $pl['is_surplus'] ? 'text-success' : 'text-danger' }}">Rs. {{ number_format(abs($pl['net']),2) }}</h4>
            </div>
        </div>
    </div></div>
</main>
@endsection
