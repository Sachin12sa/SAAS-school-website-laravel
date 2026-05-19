@extends('central.superadmin.layouts.app')

@section('title', ($activated ?? false) ? 'Subscription Activated' : 'Payment Processing')

@section('content')
<div class="flex min-h-[60vh] items-center justify-center px-6">
    <div class="text-center max-w-md">

        @if($activated ?? false)
            {{-- ── SUCCESS STATE ─────────────────────────────────── --}}
            <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-sa-teal/10 border border-sa-teal/30">
                <svg class="w-10 h-10 text-sa-teal" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>

            <h1 class="text-3xl font-bold text-sa-text mb-3">Subscription Activated!</h1>

            <p class="text-sa-muted mb-2">
                @if(isset($plan))
                    Your school is now on the <span class="font-semibold text-sa-text">{{ $plan->name }}</span> plan.
                @else
                    Your subscription has been activated successfully.
                @endif
            </p>

            @if(isset($tenant) && $tenant->subscription_expiry)
            <p class="text-xs text-sa-muted mb-8">
                Valid until:
                <span class="font-semibold text-sa-text">
                    {{ \Carbon\Carbon::parse($tenant->subscription_expiry)->format('d M Y') }}
                </span>
            </p>
            @else
            <p class="text-sa-muted mb-8">Your school is ready to use Shikshara.</p>
            @endif

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ route('superadmin.dashboard') }}"
                   class="rounded-lg bg-sa-teal px-6 py-2.5 text-sm font-semibold text-gray-900 hover:opacity-90 transition">
                    Go to Dashboard
                </a>
                <a href="{{ route('billing.plans') }}"
                   class="rounded-lg border border-sa-border px-6 py-2.5 text-sm font-semibold text-sa-muted hover:text-sa-text transition">
                    View Plans
                </a>
            </div>

        @else
            {{-- ── PROCESSING / FAILED STATE ──────────────────────── --}}
            <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-yellow-500/10 border border-yellow-500/30">
                <svg class="w-10 h-10 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>

            <h1 class="text-3xl font-bold text-sa-text mb-3">Payment Processing</h1>
            <p class="text-sa-muted mb-4">
                Your payment was received but we could not confirm your subscription automatically.
            </p>
            <p class="text-sa-muted mb-8 text-sm">
                This usually resolves within a few minutes via our webhook. If your plan doesn't
                activate within 10 minutes, please contact
                <a href="mailto:support@shikshara.com" class="text-sa-teal underline">support@shikshara.com</a>
                with your payment reference.
            </p>

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ route('billing.plans') }}"
                   class="rounded-lg bg-sa-teal px-6 py-2.5 text-sm font-semibold text-gray-900 hover:opacity-90 transition">
                    Back to Plans
                </a>
                <a href="{{ route('superadmin.dashboard') }}"
                   class="rounded-lg border border-sa-border px-6 py-2.5 text-sm font-semibold text-sa-muted hover:text-sa-text transition">
                    Go to Dashboard
                </a>
            </div>
        @endif

    </div>
</div>
@endsection
