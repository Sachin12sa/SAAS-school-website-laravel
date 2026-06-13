@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-search me-2"></i>Search Payment</h4></div>
        <div class="col-auto"><a href="{{ route('admin.finance.payments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body py-2">
            <form class="d-flex gap-2" method="GET">
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search by receipt number or student name / admission no..." autofocus>
                <button class="btn btn-primary px-4"><i class="bi bi-search me-1"></i>Search</button>
            </form>
        </div></div>

        @if(strlen($q) >= 2)
        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Receipt #</th><th>Student</th><th>Invoice</th><th>Date</th><th>Method</th><th class="text-end">Amount</th><th></th></tr></thead>
                <tbody>
                    @forelse($results as $p)
                    <tr>
                        <td><code>{{ $p->receipt_no }}</code></td>
                        <td class="fw-semibold">{{ $p->student?->name }}<small class="text-muted d-block">{{ $p->student?->admission_number }}</small></td>
                        <td><code>{{ $p->invoice?->invoice_no }}</code></td>
                        <td>{{ bs_date($p->payment_date, 'd M Y') }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $p->method_label }}</span></td>
                        <td class="text-end fw-semibold text-success">Rs. {{ number_format($p->amount,2) }}</td>
                        <td><a href="{{ route('admin.finance.payments.receipt', $p) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-receipt"></i></a></td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No payments found for "{{ $q }}"</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div></div>
        @endif
    </div></div>
</main>
@endsection
