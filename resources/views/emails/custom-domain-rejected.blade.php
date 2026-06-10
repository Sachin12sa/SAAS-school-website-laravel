@extends('emails.layouts.base', [
    'headerTitle' => 'Custom Domain Request Update',
    'headerSubtitle' => 'Action required',
    'accentFrom' => '#7c2d12',
    'accentTo' => '#b91c1c',
])

@section('content')
    <p class="greeting">Hello {{ $tenant->name }},</p>
    <p class="lead">
        Your request to connect the custom domain <strong>{{ $customDomain->custom_domain }}</strong>
        to your school's site was not approved.
    </p>

    @if($reason)
    <div class="notice notice-danger">
        <strong>Reason:</strong> {{ $reason }}
    </div>
    @endif

    <p class="lead">
        Please verify your DNS configuration and submit a new request from your admin panel, or
        contact our support team for assistance.
    </p>

    <div style="text-align:center;">
        <a href="{{ $tenant->primaryUrl() }}" class="btn">Go to Dashboard →</a>
    </div>
@endsection
