@extends('emails.layouts.base', [
    'headerTitle' => 'Custom Domain Approved',
    'headerSubtitle' => 'Your domain is now live',
])

@section('content')
    <p class="greeting">Hello {{ $tenant->name }},</p>
    <p class="lead">
        Your custom domain request has been approved and is now connected to your school's site.
    </p>

    <div class="info-box">
        <h3>Domain Details</h3>
        <div class="info-row">
            <span class="info-label">Custom Domain</span>
            <span class="info-value">{{ $customDomain->custom_domain }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status</span>
            <span class="info-value"><span class="badge badge-success">Active</span></span>
        </div>
    </div>

    <div style="text-align:center;">
        <a href="https://{{ $customDomain->custom_domain }}" class="btn">Visit Your Site →</a>
    </div>

    <div class="notice notice-info">
        It may take a few minutes for DNS changes to fully propagate worldwide.
    </div>
@endsection
