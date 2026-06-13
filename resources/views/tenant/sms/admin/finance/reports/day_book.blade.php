@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-calendar-day me-2 text-secondary"></i>Day Book</h4></div>
        <div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Reports</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form class="row g-2 align-items-end">
                <div class="col-auto"><label class="form-label mb-0 small fw-semibold">Date (A.D.)</label>
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $date }}"></div>
                <div class="col-auto"><button class="btn btn-sm btn-secondary"><i class="bi bi-search me-1"></i>View</button></div>
            </form>
        </div></div>

        <div class="alert alert-light border mb-3">
            <strong>A.D. Date:</strong> {{ $data['date_ad'] }}
            @if($data['date_bs'])
                &nbsp;|&nbsp; <strong>B.S. Date:</strong> {{ $data['date_bs'] }}
            @endif
            &nbsp;|&nbsp; <strong>Total Collected:</strong>
            <span class="text-success fw-bold">Rs. {{ number_format($data['total_collected'], 2) }}</span>
        </div>

        @if($data['payments']->isNotEmpty())
        <div class="row g-2 mb-3">
            @foreach($data['by_method'] as $method => $amount)
            <div class="col-auto"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 px-3 text-center">
                <small class="text-muted">{{ ucfirst($method) }}</small>
                <div class="fw-bold text-success small">Rs. {{ number_format($amount, 2) }}</div>
            </div></div></div>
            @endforeach
        </div>

        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Time</th><th>Receipt #</th><th>Student</th><th>Invoice</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                    @foreach($data['payments'] as $p)
                    <tr>
                        <td class="text-muted small">{{ $p->created_at->format('H:i') }}</td>
                        <td><code>{{ $p->receipt_no }}</code></td>
                        <td class="fw-semibold">{{ $p->student?->name }}</td>
                        <td><code>{{ $p->invoice?->invoice_no }}</code></td>
                        <td><span class="badge bg-light text-dark border">{{ $p->method_label }}</span></td>
                        <td class="text-end fw-semibold text-success">Rs. {{ number_format($p->amount, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr><td colspan="5" class="text-end fw-bold">Day Total:</td><td class="text-end fw-bold text-success">Rs. {{ number_format($data['total_collected'], 2) }}</td></tr>
                </tfoot>
            </table>
        </div></div>
        @else
        <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>No payments recorded on {{ $data['date_ad'] }}.</div>
        @endif
    </div></div>
</main>
@endsection
