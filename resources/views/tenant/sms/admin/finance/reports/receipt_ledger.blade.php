@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-receipt me-2 text-success"></i>Receipt Ledger</h4></div>
        <div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Reports</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form class="row g-2 align-items-end">
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">From (A.D.)</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}"></div>
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">To (A.D.)</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}"></div>
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">Method</label>
                    <select name="method" class="form-select form-select-sm"><option value="">All Methods</option>
                        @foreach($methods as $m)<option value="{{ $m->method_key }}" @selected($methodKey === $m->method_key)>{{ $m->display_name }}</option>@endforeach</select></div>
                <div class="col-auto"><button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button></div>
            </form>
        </div></div>

        <div class="alert alert-light border small mb-3">
            <strong>Date Range:</strong>
            {{ $dateFrom }} — {{ $dateTo }} &nbsp;|&nbsp;
            <strong>B.S.:</strong>
            {{ $bsFrom['year'] ?? '—' }} {{ $bsFrom['month_name'] ?? '' }} {{ $bsFrom['day'] ?? '' }}
            — {{ $bsTo['year'] ?? '—' }} {{ $bsTo['month_name'] ?? '' }} {{ $bsTo['day'] ?? '' }}
        </div>

        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Receipt #</th><th>Date</th><th>Student</th><th>Invoice</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                    @php $pageTotal = 0; @endphp
                    @forelse($payments as $p)
                    @php $pageTotal += $p->amount; @endphp
                    <tr>
                        <td><code>{{ $p->receipt_no }}</code></td>
                        <td>{{ \Carbon\Carbon::parse($p->payment_date)->format('Y-m-d') }}</td>
                        <td class="fw-semibold">{{ $p->student_name }}
                            @if($p->admission_number)<small class="text-muted d-block">{{ $p->admission_number }}</small>@endif</td>
                        <td><code>{{ $p->invoice_no }}</code></td>
                        <td><span class="badge bg-light text-dark border">{{ ucfirst($p->payment_method_key) }}</span></td>
                        <td class="text-muted small">{{ $p->transaction_reference ?? '—' }}</td>
                        <td class="text-end fw-semibold text-success">Rs. {{ number_format($p->amount, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No receipts in this date range.</td></tr>
                    @endforelse
                </tbody>
                @if($payments->count())
                <tfoot class="table-light">
                    <tr><td colspan="6" class="text-end fw-bold">Page Total:</td><td class="text-end fw-bold text-success">Rs. {{ number_format($pageTotal, 2) }}</td></tr>
                </tfoot>
                @endif
            </table>
        </div>
        @if($payments->hasPages())<div class="card-footer">{{ $payments->links() }}</div>@endif
        </div>
    </div></div>
</main>
@endsection
