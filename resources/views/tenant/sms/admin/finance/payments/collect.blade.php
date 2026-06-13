@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-cash-coin me-2 text-success"></i>Collect Payment</h4>
                    <small class="text-muted">Invoice: {{ $invoice->invoice_no }} — {{ $invoice->student?->name }}</small>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <a href="{{ route('admin.finance.invoices.show', $invoice) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Invoice</a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <div class="row g-3">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header bg-success bg-opacity-10 border-0">
                            <h6 class="mb-0 fw-semibold text-success">Payment Details</h6>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('admin.finance.payments.store', $invoice) }}" method="POST">
                                @csrf

                                {{-- Amount --}}
                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Payment Amount <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text fw-semibold">Rs.</span>
                                        <input type="number" name="amount" class="form-control form-control-lg fw-bold"
                                            step="0.01" min="0.01" max="{{ $invoice->balance }}"
                                            value="{{ old('amount', $invoice->balance) }}" required>
                                    </div>
                                    <small class="text-muted">Balance due: <strong class="text-danger">Rs. {{ number_format($invoice->balance, 2) }}</strong></small>
                                </div>

                                {{-- Payment Method --}}
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                                    <div class="row g-2" id="methodCards">
                                        @forelse($paymentMethods as $m)
                                        <div class="col-auto">
                                            <input type="radio" name="payment_method_key" value="{{ $m->method_key }}" id="method_{{ $m->method_key }}" class="d-none method-radio" @checked(old('payment_method_key') === $m->method_key || $loop->first)>
                                            <label for="method_{{ $m->method_key }}" class="method-card btn btn-outline-primary px-3 py-2 @if(old('payment_method_key', $loop->first ? $m->method_key : '') === $m->method_key) active @endif">
                                                @switch($m->method_key)
                                                    @case('cash') 🏧 @break
                                                    @case('bank_transfer') 🏦 @break
                                                    @case('khalti') @break
                                                    @case('esewa') @break
                                                    @default 💳
                                                @endswitch
                                                {{ $m->display_name }}
                                            </label>
                                        </div>
                                        @empty
                                        {{-- Fallback if no mappings configured --}}
                                        @foreach(['cash' => '🏧 Cash', 'bank_transfer' => '🏦 Bank Transfer', 'khalti' => 'Khalti', 'esewa' => 'eSewa'] as $key => $label)
                                        <div class="col-auto">
                                            <input type="radio" name="payment_method_key" value="{{ $key }}" id="method_{{ $key }}" class="d-none method-radio" @checked($loop->first)>
                                            <label for="method_{{ $key }}" class="method-card btn btn-outline-primary px-3 py-2 @if($loop->first) active @endif">{{ $label }}</label>
                                        </div>
                                        @endforeach
                                        @endforelse
                                    </div>
                                </div>

                                {{-- Bank Profile --}}
                                @if($bankProfiles->isNotEmpty())
                                <div class="mb-3" id="bankProfileSection">
                                    <label class="form-label fw-semibold">Bank Account</label>
                                    <select name="bank_profile_id" class="form-select">
                                        <option value="">— Select Bank —</option>
                                        @foreach($bankProfiles as $b)
                                            <option value="{{ $b->id }}" @selected($b->is_primary)>{{ $b->bank_name }} — {{ $b->account_number }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @endif

                                {{-- Transaction Reference --}}
                                <div class="mb-3">
                                    <label class="form-label">Transaction Reference</label>
                                    <input type="text" name="transaction_reference" class="form-control" value="{{ old('transaction_reference') }}" placeholder="Voucher no., cheque no., etc.">
                                </div>

                                {{-- Payment Date --}}
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                    <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', now()->toDateString()) }}" required>
                                </div>

                                {{-- Notes --}}
                                <div class="mb-4">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                                </div>

                                <button type="submit" class="btn btn-success btn-lg w-100">
                                    <i class="bi bi-check-circle me-2"></i>Record Payment & Generate Receipt
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Invoice Summary Panel --}}
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-header bg-primary bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-primary">Invoice Summary</h6></div>
                        <div class="card-body">
                            <dl class="row mb-0">
                                <dt class="col-6 text-muted small">Student</dt><dd class="col-6 fw-semibold">{{ $invoice->student?->name }}</dd>
                                <dt class="col-6 text-muted small">Invoice #</dt><dd class="col-6"><code>{{ $invoice->invoice_no }}</code></dd>
                                <dt class="col-6 text-muted small">Total Payable</dt><dd class="col-6">Rs. {{ number_format($invoice->net_amount, 2) }}</dd>
                                <dt class="col-6 text-muted small">Already Paid</dt><dd class="col-6 text-success">Rs. {{ number_format($invoice->paid_amount, 2) }}</dd>
                                <dt class="col-6 text-muted small">Balance Due</dt><dd class="col-6 text-danger fw-bold fs-6">Rs. {{ number_format($invoice->balance, 2) }}</dd>
                                @if($invoice->due_date)<dt class="col-6 text-muted small">Due Date</dt><dd class="col-6 {{ $invoice->is_overdue ? 'text-danger fw-bold' : '' }}">{{ bs_date($invoice->due_date, 'd M Y') }}</dd>@endif
                            </dl>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header bg-light border-0"><h6 class="mb-0 text-muted">Line Items</h6></div>
                        <ul class="list-group list-group-flush">
                            @foreach($invoice->lines as $line)
                            <li class="list-group-item d-flex justify-content-between py-2">
                                <span class="small">{{ $line->description }}</span>
                                <span class="small fw-semibold">Rs. {{ number_format($line->net_amount, 2) }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.method-card { cursor: pointer; transition: all .15s; }
.method-radio:checked + .method-card, .method-card.active { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
</style>
<script>
document.querySelectorAll('.method-radio').forEach(r => {
    r.addEventListener('change', () => {
        document.querySelectorAll('.method-card').forEach(c => c.classList.remove('active'));
        r.nextElementSibling.classList.add('active');
    });
});
</script>
@endsection
