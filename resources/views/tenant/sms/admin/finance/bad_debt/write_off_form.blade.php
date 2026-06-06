@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1"><div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-x-circle me-2 text-danger"></i>Write Off Bad Debt</h4></div><div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.bad-debt.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="row justify-content-center"><div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-danger bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-danger">Write Off Uncollectable Balance</h6></div>
                <div class="card-body">
                    <form action="{{ route('admin.finance.bad-debt.write-off') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Overdue Invoice <span class="text-danger">*</span></label>
                            <select name="fee_invoice_id" class="form-select" required>
                                <option value="">— Select Invoice —</option>
                                @foreach($overdueInvoices as $inv)
                                <option value="{{ $inv->id }}">
                                    {{ $inv->invoice_no }} — {{ $inv->student?->name }} — Balance: Rs. {{ number_format($inv->balance, 2) }} — Due: {{ $inv->due_date?->format('d M Y') }}
                                </option>
                                @endforeach
                            </select>
                            @if($overdueInvoices->isEmpty())<small class="text-muted">No overdue invoices found.</small>@endif
                        </div>
                        <div class="mb-3"><label class="form-label fw-semibold">Amount to Write Off (Rs.) <span class="text-danger">*</span></label><input type="number" name="amount" class="form-control" step="0.01" min="0.01" required placeholder="Cannot exceed invoice balance"></div>
                        <div class="mb-4"><label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label><textarea name="reason" class="form-control" rows="3" required placeholder="e.g. Student left school with no contact, unable to collect after 3 months of attempts"></textarea></div>
                        <div class="alert alert-danger small mb-3"><i class="bi bi-exclamation-triangle-fill me-1"></i><strong>This action creates an irreversible journal entry.</strong> The invoice balance will be reduced and moved to Bad Debt Expense. Recovery can be recorded later if the student pays.</div>
                        <button type="submit" class="btn btn-danger w-100" onclick="return confirm('Are you sure? This will permanently write off this debt.')"><i class="bi bi-x-circle me-1"></i>Write Off Now</button>
                    </form>
                </div>
            </div>
        </div></div>
    </div></div>
</main>
@endsection
