@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1"><div class="col-sm-6"><h4 class="mb-0 fw-semibold"><i class="bi bi-piggy-bank me-2 text-info"></i>Record Advance Deposit</h4></div><div class="col-sm-6 text-sm-end"><a href="{{ route('admin.finance.advance-deposits.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div></div></div>
    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')
        <div class="row justify-content-center"><div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-info bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-info">Deposit Details</h6></div>
                <div class="card-body">
                    <form action="{{ route('admin.finance.advance-deposits.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
                            <select name="student_id" class="form-select" required>
                                <option value="">— Select Student —</option>
                                @foreach(\App\Models\User::where('user_type',3)->where('is_delete',0)->orderBy('name')->get() as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }} {{ $s->admission_number ? "({$s->admission_number})" : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" class="form-control" step="0.01" min="1" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method_key" class="form-select" required>
                                @forelse($paymentMethods as $m)
                                    <option value="{{ $m->method_key }}">{{ $m->display_name }}</option>
                                @empty
                                    <option value="cash">Cash</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                @endforelse
                            </select>
                        </div>
                        @if($bankProfiles->isNotEmpty())
                        <div class="mb-3">
                            <label class="form-label">Bank Account</label>
                            <select name="bank_profile_id" class="form-select">
                                <option value="">— None —</option>
                                @foreach($bankProfiles as $b)<option value="{{ $b->id }}">{{ $b->bank_name }} — {{ $b->account_number }}</option>@endforeach
                            </select>
                        </div>
                        @endif
                        <div class="mb-3">
                            <label class="form-label">Reference No.</label>
                            <input type="text" name="reference_no" class="form-control" placeholder="Receipt / transaction ref">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                        <button type="submit" class="btn btn-info text-white w-100"><i class="bi bi-check-circle me-1"></i>Record Deposit</button>
                    </form>
                </div>
            </div>
        </div></div>
    </div></div>
</main>
@endsection
