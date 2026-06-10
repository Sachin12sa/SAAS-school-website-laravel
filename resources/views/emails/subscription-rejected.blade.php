@extends('emails.layouts.base', [
    'headerTitle' => 'Payment Verification Issue',
    'headerSubtitle' => 'Action required',
    'accentFrom' => '#7c2d12',
    'accentTo' => '#b91c1c',
])

@section('content')
    <p class="greeting">Hello {{ $tenant->name }},</p>
    <p class="lead">
        We were unable to verify your recent subscription payment
        (Reference: <strong>{{ $transaction->reference_no }}</strong>) and it has not been approved.
    </p>

    <div class="info-box">
        <h3>Transaction Details</h3>
        <div class="info-row">
            <span class="info-label">Reference No.</span>
            <span class="info-value">{{ $transaction->reference_no }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Amount</span>
            <span class="info-value">{{ number_format($transaction->amount, 2) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status</span>
            <span class="info-value"><span class="badge badge-danger">Rejected</span></span>
        </div>
    </div>

    @if($reason)
    <div class="notice notice-danger">
        <strong>Reason:</strong> {{ $reason }}
    </div>
    @endif

    <p class="lead">
        Please double-check your payment details and submit a new payment request from your admin panel,
        or contact our support team for assistance.
    </p>

    <div style="text-align:center;">
        <a href="{{ $tenant->primaryUrl() }}" class="btn">Go to Dashboard →</a>
    </div>
@endsection
