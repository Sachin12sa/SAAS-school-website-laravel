@extends('emails.layouts.base', [
    'headerTitle' => 'Payment Confirmed',
    'headerSubtitle' => 'Your subscription is now active',
])

@section('content')
    <p class="greeting">Hello {{ $tenant->name }},</p>
    <p class="lead">
        Great news! We've confirmed your payment and your school is now subscribed to the
        <strong>{{ $plan->name }}</strong> plan.
    </p>

    <div class="info-box">
        <h3>Subscription Details</h3>
        <div class="info-row">
            <span class="info-label">Plan</span>
            <span class="info-value">{{ $plan->name }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Amount Paid</span>
            <span class="info-value">{{ $plan->currency }} {{ number_format($transaction->amount, 2) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Reference No.</span>
            <span class="info-value">{{ $transaction->reference_no }}</span>
        </div>
        @if($tenant->subscription_expiry)
        <div class="info-row">
            <span class="info-label">Valid Until</span>
            <span class="info-value">{{ \Carbon\Carbon::parse($tenant->subscription_expiry)->format('d M, Y') }}</span>
        </div>
        @endif
    </div>

    <div style="text-align:center;">
        <a href="{{ $tenant->primaryUrl() }}" class="btn">Go to Dashboard →</a>
    </div>

    <div class="notice notice-info">
        All features included in the {{ $plan->name }} plan are now unlocked for your school.
    </div>
@endsection
