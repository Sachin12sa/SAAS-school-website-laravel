@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-lightning-fill me-2 text-success"></i>Quick Payment</h4><small class="text-muted">Collect payment by invoice number or student admission number</small></div>
        <div class="col-auto"><a href="{{ route('admin.finance.payments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Payments</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="row justify-content-center"><div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-success bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-success">Quick Payment Collection</h6></div>
                <div class="card-body">
                    <form action="{{ route('admin.finance.payments.quick.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Invoice No. or Admission Number <span class="text-danger">*</span></label>
                            <input type="text" name="invoice_no_or_student" class="form-control form-control-lg" placeholder="e.g. INV-2026-00001 or DEMO-2083-001" autofocus required>
                            <small class="text-muted">Enter the invoice number or student's admission number to find their unpaid invoice.</small>
                        </div>
                        <div class="row mb-3">
                            <div class="col-7">
                                <label class="form-label fw-semibold">Amount (Rs.) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text fw-bold">Rs.</span>
                                    <input type="number" name="amount" class="form-control form-control-lg fw-bold" step="0.01" min="0.01" required>
                                </div>
                            </div>
                            <div class="col-5">
                                <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" class="form-control form-control-lg" value="{{ now()->toDateString() }}" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Method</label>
                            <select name="payment_method_key" class="form-select form-select-lg">
                                @forelse($methods as $m)<option value="{{ $m->method_key }}">{{ $m->display_name }}</option>@empty
                                <option value="cash">Cash</option><option value="bank_transfer">Bank Transfer</option>
                                @endforelse
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Notes</label>
                            <input type="text" name="notes" class="form-control" placeholder="Optional remarks">
                        </div>
                        <button type="submit" class="btn btn-success btn-lg w-100 fw-bold">
                            <i class="bi bi-cash-coin me-1"></i>Collect Payment
                        </button>
                    </form>
                </div>
            </div>
        </div></div>
    </div></div>
</main>
@endsection
