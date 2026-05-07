@extends('central.superadmin.layouts.app')

@section('title', 'Payment Successful')

@section('content')
<div class="flex min-h-[60vh] items-center justify-center px-6">
    <div class="text-center max-w-md">

        {{-- Success icon --}}
        <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-sa-teal/10 border border-sa-teal/30">
            <svg class="w-10 h-10 text-sa-teal" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <h1 class="text-3xl font-bold text-sa-text mb-3">Payment Successful!</h1>
        <p class="text-sa-muted mb-8">
            Your subscription has been activated. Your school is ready to use VidyaSetu.
        </p>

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
    </div>
</div>
@endsection
