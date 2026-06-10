@extends('emails.layouts.base', [
    'headerTitle' => 'Plan Updated',
    'headerSubtitle' => 'Your subscription details have changed',
])

@section('content')
    <p class="greeting">Hello {{ $tenant->name }},</p>
    <p class="lead">
        Your school's subscription plan has been updated by the Shikshara team.
    </p>

    <div class="info-box">
        <h3>Plan Change</h3>
        <div class="info-row">
            <span class="info-label">Previous Plan</span>
            <span class="info-value">{{ $oldPlan?->name ?? '—' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">New Plan</span>
            <span class="info-value">{{ $newPlan->name }}</span>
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
        Your features and usage limits have been updated to match the {{ $newPlan->name }} plan.
    </div>
@endsection
