@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-search me-2"></i>Search Invoice</h4></div>
        <div class="col-auto"><a href="{{ route('admin.finance.invoices.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')

        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body py-2">
                <form class="d-flex gap-2" method="GET">
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search by invoice number or student name / admission no..." autofocus>
                    <button class="btn btn-primary px-4"><i class="bi bi-search me-1"></i>Search</button>
                </form>
            </div>
        </div>

        @if(strlen($q) >= 2)
        <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Invoice #</th><th>Student</th><th>Class</th><th class="text-end">Amount</th><th class="text-end">Balance</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($results as $inv)
                    <tr>
                        <td><code>{{ $inv->invoice_no }}</code></td>
                        <td class="fw-semibold">{{ $inv->student?->name }}<small class="text-muted d-block">{{ $inv->student?->admission_number }}</small></td>
                        <td>{{ $inv->classModel?->name }}</td>
                        <td class="text-end">Rs. {{ number_format($inv->net_amount,2) }}</td>
                        <td class="text-end {{ $inv->balance>0?'text-danger':'' }}">Rs. {{ number_format($inv->balance,2) }}</td>
                        <td>{!! $inv->status_badge !!}</td>
                        <td>
                            <a href="{{ route('admin.finance.invoices.show', $inv) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                            @if($inv->isPayable())
                            <a href="{{ route('admin.finance.payments.collect', $inv) }}" class="btn btn-sm btn-success ms-1"><i class="bi bi-cash-coin"></i></a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No invoices found for "{{ $q }}"</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div></div>
        @elseif(request('q'))
        <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Enter at least 2 characters to search.</div>
        @endif
    </div></div>
</main>
@endsection
