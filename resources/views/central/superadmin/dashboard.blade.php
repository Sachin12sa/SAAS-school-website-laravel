@extends('central.superadmin.layouts.app')

@php
    $currency = $plans->first()?->currency ?? 'NPR';
    $totalUsers = max(1, $stats['total_schools']);
    $maxRevenue = max(1, $monthlyRevenue->max('amount'));
    $maxSignups = max(1, $monthlySignups->max('count'));
    $__isSuperAdmin = auth('admin')->user()?->isSuperAdmin() ?? false;
@endphp

@section('title', 'Dashboard')
@section('heading', 'Superadmin Dashboard')
@section('subheading', now()->format('l, F j, Y') . ' - Platform subscription and school operations')

@section('actions')
    @if($__isSuperAdmin)
    <a href="{{ route('superadmin.schools.create') }}" class="sa-action sa-action-primary">
        <span>+</span> New School
    </a>
    @endif
    <a href="{{ route('superadmin.subscriptions.transactions') }}" class="sa-action">
        Review Payments
    </a>
@endsection

@section('content')
    <section class="sa-hero">
        <div>
            <div class="sa-eyebrow">Platform Command Center</div>
            <h2>Good {{ now()->hour < 12 ? 'Morning' : (now()->hour < 17 ? 'Afternoon' : 'Evening') }}, Super Admin.</h2>
            <p>Track subscription health, revenue, support access, school growth, and pending platform work from one place.</p>
        </div>
        <div class="sa-hero-actions">
            <a href="{{ route('superadmin.schools.index') }}">All Schools</a>
            @if($__isSuperAdmin)
            <a href="{{ route('superadmin.plans.index') }}">Plans</a>
            @endif
            <a href="{{ route('superadmin.health') }}">System Health</a>
        </div>
    </section>

    <section class="sa-kpi-grid">
        @foreach ([
            ['Schools', $stats['total_schools'], '+' . $stats['new_this_month'] . ' this month', '#38bdf8', 'M3 7h18M5 7v12h14V7'],
            ['Active', $stats['active_schools'], round(($stats['active_schools'] / $totalUsers) * 100) . '% active', '#34c88e', 'M5 13l4 4L19 7'],
            ['Monthly Revenue', $currency . ' ' . number_format($stats['mrr']), now()->format('F'), '#a78bfa', 'M12 8c-2 0-4 1-4 3s2 3 4 3 4 1 4 3-2 3-4 3'],
            ['Expiring Soon', $stats['expiring_soon'], 'next 14 days', '#f5a623', 'M12 8v4l3 3M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['Expired', $stats['expired'], $stats['suspended'] . ' suspended', '#f87171', 'M12 9v2m0 4h.01M5 19h14L12 4 5 19z'],
            ['Pending Work', $stats['pending_transactions'] + $stats['pending_domains'] + $stats['support_requests'], 'payments, domains, support', '#f59e0b', 'M9 5h6M9 12h6M9 19h6'],
        ] as [$label, $value, $sub, $color, $icon])
            <article class="sa-kpi" style="--accent:{{ $color }}">
                <div class="sa-kpi-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                    </svg>
                </div>
                <div>
                    <div class="sa-kpi-value">{{ $value }}</div>
                    <div class="sa-kpi-label">{{ $label }}</div>
                    <div class="sa-kpi-sub">{{ $sub }}</div>
                </div>
            </article>
        @endforeach
    </section>

    <section class="sa-grid-main">
        <article class="sa-card sa-span-7">
            <div class="sa-card-head">
                <h3>Subscription Watch</h3>
                <a href="{{ route('superadmin.subscriptions.index') }}">Manage subscriptions</a>
            </div>
            <div class="sa-watch-list">
                @forelse ($subscriptionWatch as $tenant)
                    @php
                        $days = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($tenant->subscription_expiry)->startOfDay(), false);
                        $plan = $planMap->get($tenant->plan);
                        $isExpired = $days < 0;
                        $isSoon = $days >= 0 && $days <= 14;
                        $progress = $tenant->subscription_start
                            ? max(0, min(100, round(\Carbon\Carbon::parse($tenant->subscription_start)->diffInDays(now()) / max(1, \Carbon\Carbon::parse($tenant->subscription_start)->diffInDays($tenant->subscription_expiry)) * 100)))
                            : ($isExpired ? 100 : 0);
                    @endphp
                    <div class="sa-watch-row">
                        <div class="sa-school-mark">{{ strtoupper(substr($tenant->name, 0, 1)) }}</div>
                        <div class="sa-watch-main">
                            <div class="sa-watch-title">
                                <span>{{ $tenant->name }}</span>
                                <strong style="color:{{ $isExpired ? '#f87171' : ($isSoon ? '#f5a623' : '#34c88e') }}">
                                    {{ $isExpired ? abs($days) . 'd overdue' : ($days === 0 ? 'expires today' : $days . 'd left') }}
                                </strong>
                            </div>
                            <div class="sa-watch-meta">
                                {{ $tenant->primaryDomain() }} - {{ $plan?->name ?? strtoupper($tenant->plan) }} - expires {{ \Carbon\Carbon::parse($tenant->subscription_expiry)->format('d M Y') }}
                            </div>
                            <div class="sa-progress">
                                <span style="width:{{ $progress }}%;background:{{ $isExpired ? '#f87171' : ($isSoon ? '#f5a623' : '#34c88e') }}"></span>
                            </div>
                        </div>
                        <a class="sa-mini-btn" href="{{ route('superadmin.schools.show', $tenant) }}">Open</a>
                    </div>
                @empty
                    <div class="sa-empty">No active school subscriptions with expiry dates.</div>
                @endforelse
            </div>
        </article>

        <article class="sa-card sa-span-5">
            <div class="sa-card-head">
                <h3>Revenue Trend</h3>
                <a href="{{ route('superadmin.subscriptions.transactions') }}">Transactions</a>
            </div>
            <div class="sa-chart">
                @foreach ($monthlyRevenue as $month)
                    @php $height = max(8, round(($month['amount'] / $maxRevenue) * 130)); @endphp
                    <div class="sa-bar">
                        <span>{{ $month['amount'] > 0 ? number_format($month['amount'] / 1000, 1) . 'k' : '' }}</span>
                        <div style="height:{{ $height }}px"></div>
                        <small>{{ $month['label'] }}</small>
                    </div>
                @endforeach
            </div>
            <div class="sa-revenue-total">
                <span>Total approved revenue</span>
                <strong>{{ $currency }} {{ number_format($stats['total_revenue']) }}</strong>
            </div>
        </article>
    </section>

    <section class="sa-grid-main">
        <article class="sa-card sa-span-5">
            <div class="sa-card-head">
                <h3>Plan Mix</h3>
                @if($__isSuperAdmin)
                <a href="{{ route('superadmin.plans.index') }}">Edit plans</a>
                @endif
            </div>
            <div class="sa-plan-list">
                @forelse ($allPlans as $plan)
                    @php
                        $pct = $stats['total_schools'] > 0 ? round(($plan->tenants_count / $stats['total_schools']) * 100) : 0;
                        $color = $plan->is_active ? '#34c88e' : '#64748b';
                    @endphp
                    <div class="sa-plan-row">
                        <div>
                            <strong>{{ $plan->name }}</strong>
                            <span>{{ $plan->currency }} {{ number_format($plan->price) }} - {{ $plan->periodLabel() }}</span>
                        </div>
                        <em>{{ $plan->tenants_count }}</em>
                        <div class="sa-plan-track"><span style="width:{{ $pct }}%;background:{{ $color }}"></span></div>
                    </div>
                @empty
                    <div class="sa-empty">No plans configured.</div>
                @endforelse
            </div>
        </article>

        <article class="sa-card sa-span-7">
            <div class="sa-card-head">
                <h3>Quick Actions</h3>
                <span>Superadmin tools</span>
            </div>
            <div class="sa-quick-grid">
                @foreach ([
                    ['New School', 'superadmin.schools.create', '+', '#38bdf8', true],
                    ['All Schools', 'superadmin.schools.index', 'S', '#34c88e', false],
                    ['Subscriptions', 'superadmin.subscriptions.index', 'Pay', '#a78bfa', false],
                    ['Pending Payments', 'superadmin.subscriptions.transactions', 'P', '#f5a623', false],
                    ['Plans', 'superadmin.plans.index', 'L', '#22c55e', true],
                    ['Custom Domains', 'superadmin.custom-domains.index', 'D', '#06b6d4', false],
                    ['Support Requests', 'superadmin.support-requests', 'R', '#f87171', false],
                    ['Broadcasts', 'superadmin.broadcasts.index', 'B', '#f59e0b', true],
                    ['System Health', 'superadmin.health', 'H', '#94a3b8', false],
                    ['Settings', 'superadmin.settings.index', 'Set', '#a78bfa', true],
                ] as [$label, $route, $icon, $color, $fullOnly])
                    @continue($fullOnly && ! $__isSuperAdmin)
                    <a href="{{ route($route) }}" class="sa-quick" style="--accent:{{ $color }}">
                        <span>{{ $icon }}</span>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </article>
    </section>

    <section class="sa-grid-main">
        <article class="sa-card sa-span-4">
            <div class="sa-card-head">
                <h3>Pending Payments</h3>
                <a href="{{ route('superadmin.subscriptions.transactions') }}">Review</a>
            </div>
            <div class="sa-compact-list">
                @forelse ($pendingTransactions as $tx)
                    <div class="sa-compact-row">
                        <div>
                            <strong>{{ $tx->tenant->name ?? 'Unknown School' }}</strong>
                            <span>{{ $tx->plan->name ?? 'No plan' }} - #{{ $tx->reference_no }}</span>
                        </div>
                        <em>{{ $currency }} {{ number_format($tx->amount) }}</em>
                    </div>
                @empty
                    <div class="sa-empty">No pending payments.</div>
                @endforelse
            </div>
        </article>

        <article class="sa-card sa-span-4">
            <div class="sa-card-head">
                <h3>Domain Requests</h3>
                <a href="{{ route('superadmin.custom-domains.index') }}">Open</a>
            </div>
            <div class="sa-compact-list">
                @forelse ($pendingDomainRequests as $domain)
                    <div class="sa-compact-row">
                        <div>
                            <strong>{{ $domain->custom_domain }}</strong>
                            <span>{{ $domain->tenant->name ?? $domain->tenant_id }} - {{ ucfirst($domain->domain_type) }}</span>
                        </div>
                        <em>Pending</em>
                    </div>
                @empty
                    <div class="sa-empty">No pending domain requests.</div>
                @endforelse
            </div>
        </article>

        <article class="sa-card sa-span-4">
            <div class="sa-card-head">
                <h3>Support Requests</h3>
                <a href="{{ route('superadmin.support-requests') }}">Queue</a>
            </div>
            <div class="sa-compact-list">
                @forelse ($supportRequests as $request)
                    <div class="sa-compact-row">
                        <div>
                            <strong>{{ $request->tenant_name }}</strong>
                            <span>{{ \Illuminate\Support\Str::limit($request->issue_title, 42) }}</span>
                        </div>
                        <em>{{ $request->expiresIn() }}</em>
                    </div>
                @empty
                    <div class="sa-empty">No open support requests.</div>
                @endforelse
            </div>
        </article>
    </section>

    <section class="sa-grid-main">
        <article class="sa-card sa-span-8">
            <div class="sa-card-head">
                <h3>Recent Schools</h3>
                <a href="{{ route('superadmin.schools.index') }}">View all</a>
            </div>
            <div class="sa-table-wrap">
                <table class="sa-table">
                    <thead>
                        <tr>
                            <th>School</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Subscription</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentTenants as $tenant)
                            @php
                                $badge = $tenant->subscriptionStatusBadge();
                                $plan = $planMap->get($tenant->plan);
                                $days = $tenant->subscription_expiry ? now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($tenant->subscription_expiry)->startOfDay(), false) : null;
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $tenant->name }}</strong>
                                    <span>{{ $tenant->primaryDomain() }}</span>
                                </td>
                                <td>{{ $plan?->name ?? strtoupper($tenant->plan) }}</td>
                                <td><mark style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }}">{{ $badge['label'] }}</mark></td>
                                <td>{{ ucfirst($tenant->payment_status ?? 'unpaid') }}</td>
                                <td>{{ $days === null ? 'Lifetime / not set' : ($days < 0 ? abs($days) . 'd overdue' : $days . 'd left') }}</td>
                                <td><a href="{{ route('superadmin.schools.show', $tenant) }}">Manage</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="sa-empty">No schools registered yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="sa-card sa-span-4">
            <div class="sa-card-head">
                <h3>Growth Snapshot</h3>
                <span>6 months</span>
            </div>
            <div class="sa-chart sa-chart-small">
                @foreach ($monthlySignups as $month)
                    @php $height = max(8, round(($month['count'] / $maxSignups) * 120)); @endphp
                    <div class="sa-bar sa-bar-signup">
                        <span>{{ $month['count'] ?: '' }}</span>
                        <div style="height:{{ $height }}px"></div>
                        <small>{{ $month['label'] }}</small>
                    </div>
                @endforeach
            </div>

            <div class="sa-top-schools">
                <h4>Top Paying Schools</h4>
                @forelse ($topRevenueSchools as $row)
                    <div>
                        <span>{{ $row->tenant->name ?? $row->tenant_id }}</span>
                        <strong>{{ $currency }} {{ number_format($row->total_amount) }}</strong>
                    </div>
                @empty
                    <p>No approved payments yet.</p>
                @endforelse
            </div>
        </article>
    </section>
@endsection

@push('styles')
<style>
    .sa-action {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid var(--border);
        color: var(--text);
        text-decoration: none;
        font-size: 12px;
        font-weight: 700;
    }
    .sa-action-primary {
        background: var(--teal);
        color: #06121a;
        border-color: transparent;
    }
    .sa-hero {
        display: flex;
        justify-content: space-between;
        gap: 24px;
        padding: 26px 30px;
        margin-bottom: 20px;
        border-radius: 18px;
        background: linear-gradient(135deg, rgba(37, 99, 235, .95), rgba(6, 182, 212, .72));
        border: 1px solid rgba(255,255,255,.18);
        box-shadow: 0 18px 50px rgba(15,23,42,.22);
    }
    .sa-eyebrow {
        font-family: 'JetBrains Mono', monospace;
        font-size: 10px;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: rgba(255,255,255,.76);
        margin-bottom: 8px;
    }
    .sa-hero h2 {
        margin: 0;
        color: #fff;
        font-size: 30px;
        letter-spacing: 0;
    }
    .sa-hero p {
        margin: 8px 0 0;
        color: rgba(255,255,255,.78);
        max-width: 680px;
        font-size: 14px;
    }
    .sa-hero-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }
    .sa-hero-actions a {
        padding: 10px 13px;
        border-radius: 10px;
        background: rgba(255,255,255,.14);
        border: 1px solid rgba(255,255,255,.18);
        color: #fff;
        text-decoration: none;
        font-size: 12px;
        font-weight: 800;
    }
    .sa-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 16px;
    }
    .sa-kpi,
    .sa-card {
        background: var(--glass);
        border: 1px solid var(--border);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.06);
        backdrop-filter: blur(16px) saturate(180%);
        -webkit-backdrop-filter: blur(16px) saturate(180%);
    }
    .sa-kpi {
        display: flex;
        gap: 13px;
        align-items: center;
        min-height: 126px;
        border-radius: 16px;
        padding: 18px;
    }
    .sa-kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        background: color-mix(in srgb, var(--accent) 14%, transparent);
        color: var(--accent);
        flex: 0 0 auto;
    }
    .sa-kpi-icon svg { width: 22px; height: 22px; }
    .sa-kpi-value {
        font-size: 28px;
        font-weight: 900;
        color: var(--text);
        line-height: 1;
    }
    .sa-kpi-label {
        margin-top: 6px;
        color: var(--text);
        font-size: 13px;
        font-weight: 800;
    }
    .sa-kpi-sub {
        margin-top: 3px;
        color: var(--muted);
        font-family: 'JetBrains Mono', monospace;
        font-size: 10px;
    }
    .sa-grid-main {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 16px;
    }
    .sa-span-4 { grid-column: span 4; }
    .sa-span-5 { grid-column: span 5; }
    .sa-span-7 { grid-column: span 7; }
    .sa-span-8 { grid-column: span 8; }
    .sa-card {
        border-radius: 16px;
        overflow: hidden;
    }
    .sa-card-head {
        min-height: 58px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 15px 18px;
        border-bottom: 1px solid var(--border);
    }
    .sa-card-head h3 {
        margin: 0;
        color: var(--text);
        font-size: 15px;
        font-weight: 900;
    }
    .sa-card-head a,
    .sa-card-head span {
        color: var(--teal);
        text-decoration: none;
        font-family: 'JetBrains Mono', monospace;
        font-size: 10px;
        font-weight: 800;
    }
    .sa-watch-list,
    .sa-compact-list,
    .sa-plan-list {
        display: grid;
    }
    .sa-watch-row,
    .sa-compact-row,
    .sa-plan-row {
        border-bottom: 1px solid rgba(255,255,255,.05);
    }
    .sa-watch-row {
        display: grid;
        grid-template-columns: 42px minmax(0, 1fr) auto;
        gap: 13px;
        align-items: center;
        padding: 14px 18px;
    }
    .sa-school-mark {
        width: 42px;
        height: 42px;
        border-radius: 13px;
        display: grid;
        place-items: center;
        background: rgba(52,200,142,.10);
        border: 1px solid rgba(52,200,142,.18);
        color: var(--teal);
        font-weight: 900;
    }
    .sa-watch-title {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        color: var(--text);
        font-size: 13px;
        font-weight: 900;
    }
    .sa-watch-title strong {
        font-family: 'JetBrains Mono', monospace;
        font-size: 10px;
        white-space: nowrap;
    }
    .sa-watch-meta {
        margin-top: 4px;
        color: var(--muted);
        font-family: 'JetBrains Mono', monospace;
        font-size: 10px;
    }
    .sa-progress,
    .sa-plan-track {
        height: 4px;
        border-radius: 999px;
        background: rgba(255,255,255,.07);
        overflow: hidden;
        margin-top: 9px;
    }
    .sa-progress span,
    .sa-plan-track span {
        display: block;
        height: 100%;
        border-radius: inherit;
    }
    .sa-mini-btn,
    .sa-table a {
        padding: 7px 11px;
        border-radius: 9px;
        border: 1px solid var(--border);
        color: var(--teal);
        text-decoration: none;
        font-family: 'JetBrains Mono', monospace;
        font-size: 10px;
        font-weight: 800;
    }
    .sa-chart {
        height: 210px;
        padding: 20px 18px 12px;
        display: flex;
        align-items: end;
        gap: 10px;
    }
    .sa-chart-small { height: 190px; }
    .sa-bar {
        flex: 1;
        display: grid;
        align-items: end;
        justify-items: center;
        gap: 6px;
        min-width: 0;
    }
    .sa-bar span,
    .sa-bar small {
        color: var(--muted);
        font-family: 'JetBrains Mono', monospace;
        font-size: 9px;
    }
    .sa-bar div {
        width: 100%;
        max-width: 40px;
        border-radius: 9px 9px 3px 3px;
        background: linear-gradient(180deg, #38bdf8, rgba(56,189,248,.25));
        border: 1px solid rgba(56,189,248,.22);
    }
    .sa-bar-signup div {
        background: linear-gradient(180deg, #34c88e, rgba(52,200,142,.18));
        border-color: rgba(52,200,142,.2);
    }
    .sa-revenue-total {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 18px 18px;
        border-top: 1px solid var(--border);
        color: var(--muted);
        font-size: 12px;
    }
    .sa-revenue-total strong { color: var(--text); font-size: 18px; }
    .sa-plan-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px 12px;
        padding: 14px 18px;
    }
    .sa-plan-row strong,
    .sa-compact-row strong,
    .sa-table strong {
        display: block;
        color: var(--text);
        font-size: 12px;
    }
    .sa-plan-row span,
    .sa-compact-row span,
    .sa-table span,
    .sa-top-schools p {
        display: block;
        color: var(--muted);
        font-family: 'JetBrains Mono', monospace;
        font-size: 10px;
        margin-top: 3px;
    }
    .sa-plan-row em,
    .sa-compact-row em {
        color: var(--teal);
        font-family: 'JetBrains Mono', monospace;
        font-size: 10px;
        font-style: normal;
        font-weight: 900;
        white-space: nowrap;
    }
    .sa-plan-track {
        grid-column: 1 / -1;
        margin-top: 2px;
    }
    .sa-quick-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
        padding: 18px;
    }
    .sa-quick {
        min-height: 82px;
        display: grid;
        place-items: center;
        gap: 8px;
        text-align: center;
        padding: 14px 8px;
        border-radius: 14px;
        border: 1px solid color-mix(in srgb, var(--accent) 36%, var(--border));
        background: color-mix(in srgb, var(--accent) 8%, transparent);
        color: var(--text);
        text-decoration: none;
        font-size: 11px;
        font-weight: 800;
    }
    .sa-quick span {
        width: 30px;
        height: 30px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: color-mix(in srgb, var(--accent) 20%, transparent);
        color: var(--accent);
        font-weight: 900;
    }
    .sa-compact-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 18px;
    }
    .sa-table-wrap { overflow-x: auto; }
    .sa-table {
        width: 100%;
        border-collapse: collapse;
    }
    .sa-table th {
        padding: 12px 16px;
        text-align: left;
        color: var(--muted);
        font-family: 'JetBrains Mono', monospace;
        font-size: 9px;
        letter-spacing: .09em;
        text-transform: uppercase;
        border-bottom: 1px solid var(--border);
    }
    .sa-table td {
        padding: 14px 16px;
        border-bottom: 1px solid rgba(255,255,255,.05);
        color: var(--text);
        font-size: 12px;
    }
    .sa-table mark {
        border-radius: 999px;
        padding: 4px 9px;
        font-family: 'JetBrains Mono', monospace;
        font-size: 9px;
        font-weight: 900;
    }
    .sa-top-schools {
        border-top: 1px solid var(--border);
        padding: 16px 18px 18px;
    }
    .sa-top-schools h4 {
        margin: 0 0 12px;
        color: var(--text);
        font-size: 13px;
    }
    .sa-top-schools div {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 0;
        border-bottom: 1px solid rgba(255,255,255,.04);
    }
    .sa-top-schools span {
        color: var(--text);
        font-size: 12px;
        font-weight: 700;
    }
    .sa-top-schools strong {
        color: var(--teal);
        font-family: 'JetBrains Mono', monospace;
        font-size: 10px;
    }
    .sa-empty {
        padding: 26px 18px;
        text-align: center;
        color: var(--muted);
        font-family: 'JetBrains Mono', monospace;
        font-size: 10px;
    }
    @media (max-width: 1300px) {
        .sa-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .sa-span-4, .sa-span-5, .sa-span-7, .sa-span-8 { grid-column: span 12; }
        .sa-quick-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 760px) {
        .sa-hero { flex-direction: column; padding: 22px; }
        .sa-hero h2 { font-size: 24px; }
        .sa-kpi-grid { grid-template-columns: 1fr; }
        .sa-quick-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .sa-watch-row { grid-template-columns: 38px minmax(0, 1fr); }
        .sa-mini-btn { grid-column: 2; width: fit-content; }
    }
</style>
@endpush
