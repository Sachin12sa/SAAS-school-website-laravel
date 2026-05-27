@extends('tenant.sms.layouts.app')

@section('title', 'Access Denied')
@section('page-title', 'Access Denied')

@section('style')
<style>
    .access-denied-page {
        min-height: calc(100vh - var(--navbar-height, 60px));
        display: grid;
        place-items: center;
        padding: 24px;
    }

    .access-denied-card {
        width: min(520px, 100%);
        background: var(--vs-glass-bg);
        border: 1px solid var(--vs-glass-border);
        border-radius: 8px;
        box-shadow: var(--vs-glass-shadow);
        backdrop-filter: blur(22px) saturate(180%);
        -webkit-backdrop-filter: blur(22px) saturate(180%);
        padding: 32px;
        color: #0f172a;
        text-align: center;
    }

    html.dark .access-denied-card {
        background: rgba(15, 23, 42, .76);
        border-color: rgba(255, 255, 255, .12);
        color: #f8fafc;
    }

    .access-denied-icon {
        width: 72px;
        height: 72px;
        margin: 0 auto 18px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        color: #dc2626;
        background: rgba(220, 38, 38, .1);
        border: 1px solid rgba(220, 38, 38, .2);
    }

    .access-denied-icon i {
        font-size: 32px;
    }

    .access-denied-card h1 {
        margin: 0 0 10px;
        font-size: 1.45rem;
        font-weight: 800;
    }

    .access-denied-card p {
        margin: 0 auto 22px;
        max-width: 390px;
        color: #64748b;
        line-height: 1.55;
    }

    html.dark .access-denied-card p {
        color: rgba(255, 255, 255, .68);
    }

    .access-denied-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px;
    }

    .access-denied-actions .btn {
        min-height: 40px;
        border-radius: 7px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
</style>
@endsection

@section('content')
@php
    $dashboardUrl = match ((int) auth()->user()?->user_type) {
        1 => route('admin.dashboard'),
        2 => route('sms.employee.dashboard'),
        3 => route('sms.student.dashboard'),
        4 => route('sms.parent.dashboard'),
        default => url('/dashboard'),
    };
    $backUrl = url()->previous() !== url()->current() ? url()->previous() : $dashboardUrl;
@endphp

<div class="access-denied-page">
    <section class="access-denied-card" aria-labelledby="access-denied-title">
        <div class="access-denied-icon" aria-hidden="true">
            <i class="bi bi-shield-lock-fill"></i>
        </div>

        <h1 id="access-denied-title">Access denied</h1>
        <p>{{ $message ?? 'You do not have permission to access this section.' }}</p>

        <div class="access-denied-actions">
            <a href="{{ $backUrl }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i>
                Go back
            </a>

            <a href="{{ $dashboardUrl }}" class="btn btn-primary">
                <i class="bi bi-grid-1x2-fill"></i>
                Dashboard
            </a>
        </div>
    </section>
</div>
@endsection
