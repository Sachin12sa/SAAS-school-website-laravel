@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1"><div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-piggy-bank-fill me-2 text-info"></i>Advance Deposit</h4></div><div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.advance-deposits.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-info bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-info">Deposit Summary</h6></div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-5 text-muted small">Student</dt><dd class="col-7 fw-semibold">{{ $advanceDeposit->student?->name }}</dd>
                            <dt class="col-5 text-muted small">Date</dt><dd class="col-7">{{ bs_date($advanceDeposit->payment_date, 'd M Y') }}</dd>
                            <dt class="col-5 text-muted small">Total Deposited</dt><dd class="col-7">Rs. {{ number_format($advanceDeposit->deposit_amount, 2) }}</dd>
                            <dt class="col-5 text-muted small">Applied</dt><dd class="col-7 text-success">Rs. {{ number_format($advanceDeposit->applied_amount, 2) }}</dd>
                            <dt class="col-5 text-muted small">Available</dt><dd class="col-7 fw-bold text-info fs-6">Rs. {{ number_format($advanceDeposit->remaining_amount, 2) }}</dd>
                            <dt class="col-5 text-muted small">Method</dt><dd class="col-7">{{ ucfirst($advanceDeposit->payment_method_key) }}</dd>
                            <dt class="col-5 text-muted small">Reference</dt><dd class="col-7">{{ $advanceDeposit->reference_no ?? '—' }}</dd>
                        </dl>
                    </div>
                </div>

                @if($advanceDeposit->remaining_amount > 0 && $unpaidInvoices->isNotEmpty())
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-success bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-success">Apply to Invoice</h6></div>
                    <div class="card-body">
                        <form action="{{ route('admin.finance.advance-deposits.apply', $advanceDeposit) }}" method="POST">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Select Invoice</label>
                                <select name="fee_invoice_id" class="form-select form-select-sm" required>
                                    @foreach($unpaidInvoices as $inv)<option value="{{ $inv->id }}">{{ $inv->invoice_no }} — Rs. {{ number_format($inv->balance, 2) }}</option>@endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Amount</label>
                                <input type="number" name="amount" class="form-control form-control-sm" step="0.01" max="{{ $advanceDeposit->remaining_amount }}" value="{{ $advanceDeposit->remaining_amount }}" required>
                            </div>
                            <button class="btn btn-sm btn-success w-100"><i class="bi bi-check2 me-1"></i>Apply</button>
                        </form>
                    </div>
                </div>
                @endif
            </div>

            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-primary bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-primary">Application History</h6></div>
                    <div class="card-body p-0">
                        <table class="table mb-0">
                            <thead class="table-light"><tr><th>Invoice</th><th>Applied On</th><th class="text-end">Amount</th></tr></thead>
                            <tbody>
                                @forelse($advanceDeposit->applications as $app)
                                <tr>
                                    <td><a href="{{ route('admin.finance.invoices.show', $app->invoice) }}">{{ $app->invoice?->invoice_no }}</a></td>
                                    <td>{{ bs_date($app->applied_at, 'd M Y') }}</td>
                                    <td class="text-end text-success fw-semibold">Rs. {{ number_format($app->applied_amount, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Not yet applied to any invoice.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div></div>
</main>
@endsection
