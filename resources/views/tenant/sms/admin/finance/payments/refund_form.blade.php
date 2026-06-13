@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-arrow-counterclockwise me-2 text-warning"></i>Payment Refund</h4><small class="text-muted">Reverse a payment and reopen the invoice</small></div>
        <div class="col-auto"><a href="{{ route('admin.finance.payments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="row"><div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-warning bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-warning">Process Refund</h6></div>
                <div class="card-body">
                    <form action="{{ route('admin.finance.payments.refund.store') }}" method="POST" onsubmit="return confirm('Process this refund? The invoice will be reopened.')">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Payment to Refund <span class="text-danger">*</span></label>
                            <select name="payment_id" class="form-select" required>
                                <option value="">— Select a recent payment —</option>
                                @foreach($recentPayments as $p)
                                <option value="{{ $p->id }}">
                                    {{ $p->receipt_no }} — {{ $p->student?->name }} — Rs.{{ number_format($p->amount,2) }} ({{ bs_date($p->payment_date, 'd M Y') }})
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Refund Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                            <textarea name="reason" class="form-control" rows="2" required placeholder="Reason for refund..."></textarea>
                        </div>
                        <div class="alert alert-warning small mb-3">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            This will reverse the payment and reset the invoice to unpaid/partial status.
                        </div>
                        <button type="submit" class="btn btn-warning text-dark w-100 fw-bold">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Process Refund
                        </button>
                    </form>
                </div>
            </div>
        </div></div>
    </div></div>
</main>
@endsection
