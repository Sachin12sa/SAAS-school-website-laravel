@extends('central.superadmin.layouts.app')

@php
    $thisMonth = now()->format('F Y');
    $currency  = 'NPR'; // TODO: pull from settings once global currency is wired
@endphp

@section('title', 'Dashboard')
@section('heading', 'Platform Overview')
@section('subheading', now()->format('l, F j, Y') . ' · ' . $stats['total_schools'] . ' schools on VidyaSetu')

@section('actions')
    <a href="{{ route('superadmin.schools.create') }}"
       style="display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border-radius:8px;
              background:var(--teal);color:#060c1a;font-size:.75rem;font-weight:700;
              font-family:'Outfit',sans-serif;text-decoration:none;transition:opacity .15s;"
       onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
        New School
    </a>
@endsection

@section('content')

{{-- ══ KPI STRIP ══════════════════════════════════════════════════════════════ --}}
<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:20px;">

    {{-- Total Schools --}}
    <div class="kpi-card" style="--strip:#00d4a0">
        <p class="kpi-label">Total Schools</p>
        <p class="kpi-num">{{ $stats['total_schools'] }}</p>
        <p class="kpi-sub">
            <span style="color:var(--teal)">+{{ $stats['new_this_month'] }}</span> this month
        </p>
    </div>

    {{-- Active Schools --}}
    <div class="kpi-card" style="--strip:#22c55e">
        <p class="kpi-label">Active</p>
        <p class="kpi-num">{{ $stats['active_schools'] }}</p>
        <p class="kpi-sub">
            @if($stats['total_schools'] > 0)
                {{ round(($stats['active_schools'] / $stats['total_schools']) * 100) }}% of total
            @else
                —
            @endif
        </p>
    </div>

    {{-- Monthly Revenue --}}
    <div class="kpi-card" style="--strip:#38bdf8">
        <p class="kpi-label">Revenue — {{ now()->format('M') }}</p>
        <p class="kpi-num" style="font-size:1.6rem">
            {{ $currency }} {{ number_format($stats['mrr']) }}
        </p>
        <p class="kpi-sub">approved &amp; paid</p>
    </div>

    {{-- Pending Payments --}}
    <div class="kpi-card" style="--strip:{{ $stats['pending_transactions'] > 0 ? '#f5a623' : '#00d4a0' }}">
        <p class="kpi-label">Pending Payments</p>
        <p class="kpi-num" style="color:{{ $stats['pending_transactions'] > 0 ? 'var(--amber)' : 'var(--text)' }}">
            {{ $stats['pending_transactions'] }}
        </p>
        <p class="kpi-sub">
            @if($stats['pending_transactions'] > 0)
                <a href="{{ route('superadmin.subscriptions.transactions') }}" style="color:var(--amber)">Review now →</a>
            @else
                all cleared
            @endif
        </p>
    </div>

    {{-- Expiring Soon --}}
    <div class="kpi-card" style="--strip:{{ $stats['expiring_soon'] > 0 ? '#f87171' : '#00d4a0' }}">
        <p class="kpi-label">Expiring in 14d</p>
        <p class="kpi-num" style="color:{{ $stats['expiring_soon'] > 0 ? '#f87171' : 'var(--text)' }}">
            {{ $stats['expiring_soon'] }}
        </p>
        <p class="kpi-sub">
            {{ $stats['suspended'] }} suspended
        </p>
    </div>

</div>

{{-- ══ MAIN ROW ════════════════════════════════════════════════════════════════ --}}
<div style="display:grid;grid-template-columns:1fr 300px;gap:14px;margin-bottom:14px;">

    {{-- Recent Schools Table --}}
    <div class="glass-card" style="overflow:hidden;">
        <div class="card-header">
            <span class="card-title">Recent Schools</span>
            <a href="{{ route('superadmin.schools.index') }}" class="card-link">View all →</a>
        </div>
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:rgba(255,255,255,.025);">
                    @foreach(['School', 'Plan', 'Status', 'Subscription', ''] as $h)
                        <th style="padding:10px 16px;text-align:left;font-family:'JetBrains Mono',monospace;
                                   font-size:9px;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);
                                   border-bottom:1px solid var(--border);font-weight:500;">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($recentTenants as $t)
                    <tr style="border-bottom:1px solid rgba(255,255,255,.03);transition:background .12s;"
                        onmouseover="this.style.background='rgba(255,255,255,.03)'"
                        onmouseout="this.style.background=''">
                        <td style="padding:12px 16px;">
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div style="width:30px;height:30px;border-radius:8px;flex-shrink:0;
                                            background:linear-gradient(135deg,rgba(0,212,160,.2),rgba(56,189,248,.2));
                                            border:1px solid rgba(0,212,160,.2);display:flex;align-items:center;
                                            justify-content:center;font-size:11px;font-weight:700;color:var(--teal);">
                                    {{ strtoupper(substr($t->name, 0, 1)) }}
                                </div>
                                <div>
                                    <p style="font-size:12px;font-weight:600;color:var(--text);margin:0;">{{ $t->name }}</p>
                                    <p style="font-size:10px;color:var(--muted);margin:2px 0 0;font-family:'JetBrains Mono',monospace;">
                                        {{ $t->subdomain }}.yoursaas.com
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td style="padding:12px 16px;">
                            @php
                                $planColor = match(strtolower($t->plan ?? '')) {
                                    'trial'    => '#64748b',
                                    'starter'  => '#f5a623',
                                    'basic'    => '#f5a623',
                                    'pro'      => '#00d4a0',
                                    'premium'  => '#38bdf8',
                                    'lifetime' => '#a78bfa',
                                    default    => '#64748b',
                                };
                            @endphp
                            <span style="font-family:'JetBrains Mono',monospace;font-size:10px;
                                         font-weight:600;color:{{ $planColor }};">
                                {{ strtoupper($t->plan ?? 'NONE') }}
                            </span>
                        </td>
                        <td style="padding:12px 16px;">
                            @php
                                $isActive = $t->status === 'active';
                                $isSusp   = $t->status === 'suspended';
                            @endphp
                            <span style="display:inline-flex;align-items:center;gap:5px;
                                         padding:3px 8px;border-radius:20px;
                                         font-family:'JetBrains Mono',monospace;font-size:9px;
                                         font-weight:700;text-transform:uppercase;letter-spacing:.06em;
                                         background:{{ $isActive ? 'rgba(0,212,160,.12)' : ($isSusp ? 'rgba(248,113,113,.12)' : 'rgba(100,116,139,.12)') }};
                                         color:{{ $isActive ? '#00d4a0' : ($isSusp ? '#f87171' : '#94a3b8') }};">
                                <span style="width:5px;height:5px;border-radius:50%;background:currentColor;
                                             {{ $isActive ? 'animation:pulse 1.8s ease-in-out infinite;' : '' }}"></span>
                                {{ $t->status }}
                            </span>
                        </td>
                        <td style="padding:12px 16px;font-family:'JetBrains Mono',monospace;font-size:10px;color:var(--muted);">
                            @if($t->subscription_expiry)
                                @php
                                    $expDiff = now()->diffInDays($t->subscription_expiry, false);
                                @endphp
                                <span style="color:{{ $expDiff < 14 && $expDiff >= 0 ? '#f5a623' : ($expDiff < 0 ? '#f87171' : 'var(--muted)') }}">
                                    {{ $expDiff < 0 ? 'Expired' : ($expDiff === 0 ? 'Today' : 'in ' . $expDiff . 'd') }}
                                </span>
                                <div style="font-size:9px;color:var(--muted);margin-top:2px;">
                                    {{ \Carbon\Carbon::parse($t->subscription_expiry)->format('d M Y') }}
                                </div>
                            @else
                                <span style="color:var(--muted);">—</span>
                            @endif
                        </td>
                        <td style="padding:12px 16px;text-align:right;">
                            <a href="{{ route('superadmin.schools.show', $t) }}"
                               style="padding:5px 12px;border-radius:7px;font-family:'JetBrains Mono',monospace;
                                      font-size:10px;color:var(--muted);border:1px solid var(--border);
                                      text-decoration:none;transition:all .15s;display:inline-block;"
                               onmouseover="this.style.borderColor='rgba(0,212,160,.3)';this.style.color='var(--teal)'"
                               onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--muted)'">
                                Manage →
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="padding:48px 16px;text-align:center;
                                                font-family:'JetBrains Mono',monospace;
                                                font-size:11px;color:var(--muted);">
                            No schools registered yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Right sidebar --}}
    <div style="display:flex;flex-direction:column;gap:14px;">

        {{-- Monthly Signups Chart --}}
        <div class="glass-card" style="padding:18px;">
            <div class="card-header" style="margin-bottom:16px;">
                <span class="card-title">Signups — 6mo</span>
                <span style="font-family:'JetBrains Mono',monospace;font-size:9px;color:var(--muted);">
                    {{ now()->subMonths(5)->format('M') }} – {{ now()->format('M') }}
                </span>
            </div>
            @php $maxCount = $monthlySignups->max('count') ?: 1; @endphp
            <div style="display:flex;align-items:flex-end;gap:6px;height:72px;margin-bottom:8px;">
                @foreach($monthlySignups as $i => $mo)
                    @php $barH = max(4, round(($mo['count'] / $maxCount) * 64)); @endphp
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;">
                        <span style="font-family:'JetBrains Mono',monospace;font-size:8px;
                                     color:{{ $i === 5 ? 'var(--teal)' : 'var(--muted)' }};
                                     opacity:{{ $mo['count'] > 0 ? 1 : 0 }};">
                            {{ $mo['count'] ?: '' }}
                        </span>
                        <div style="width:100%;border-radius:4px 4px 0 0;
                                    height:{{ $barH }}px;
                                    background:{{ $i === 5 ? 'rgba(0,212,160,.45)' : 'rgba(255,255,255,.08)' }};
                                    border:1px solid {{ $i === 5 ? 'rgba(0,212,160,.3)' : 'rgba(255,255,255,.06)' }};
                                    border-bottom:none;transition:all .2s;">
                        </div>
                    </div>
                @endforeach
            </div>
            <div style="display:flex;gap:6px;">
                @foreach($monthlySignups as $mo)
                    <div style="flex:1;text-align:center;font-family:'JetBrains Mono',monospace;
                                font-size:8px;color:var(--muted);">{{ $mo['label'] }}</div>
                @endforeach
            </div>
        </div>

        {{-- Plans Breakdown --}}
        <div class="glass-card" style="padding:18px;flex:1;">
            <div class="card-header" style="margin-bottom:14px;">
                <span class="card-title">Plans</span>
                <a href="{{ route('superadmin.plans.index') }}" class="card-link">Manage →</a>
            </div>
            @php $totalOnPlan = $plans->sum('tenants_count') ?: 1; @endphp
            <div style="display:flex;flex-direction:column;gap:12px;">
                @forelse($plans as $plan)
                    @php
                        $pct = round(($plan->tenants_count / $totalOnPlan) * 100);
                        $pColor = match(true) {
                            str_contains(strtolower($plan->name), 'life') => '#a78bfa',
                            str_contains(strtolower($plan->name), 'pro')  => '#00d4a0',
                            str_contains(strtolower($plan->name), 'star') => '#38bdf8',
                            default => '#f5a623',
                        };
                    @endphp
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:6px;">
                            <div>
                                <span style="font-size:11px;font-weight:600;color:var(--text);">{{ $plan->name }}</span>
                                <span style="font-family:'JetBrains Mono',monospace;font-size:9px;
                                             color:var(--muted);margin-left:6px;">
                                    {{ $plan->currency }} {{ number_format($plan->price) }}
                                </span>
                            </div>
                            <span style="font-family:'JetBrains Mono',monospace;font-size:11px;
                                         font-weight:700;color:{{ $pColor }};">
                                {{ $plan->tenants_count }}
                            </span>
                        </div>
                        <div style="height:3px;border-radius:2px;background:rgba(255,255,255,.06);overflow:hidden;">
                            <div style="height:100%;border-radius:2px;width:{{ $pct }}%;
                                        background:{{ $pColor }};opacity:.7;transition:width .4s;"></div>
                        </div>
                    </div>
                @empty
                    <p style="font-family:'JetBrains Mono',monospace;font-size:10px;color:var(--muted);">
                        No plans configured.
                    </p>
                @endforelse
            </div>
        </div>

    </div>
</div>

{{-- ══ BOTTOM ROW ══════════════════════════════════════════════════════════════ --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">

    {{-- Pending Transactions --}}
    <div class="glass-card">
        <div class="card-header">
            <span class="card-title">
                Pending Approvals
                @if($stats['pending_transactions'] > 0)
                    <span style="display:inline-flex;align-items:center;justify-content:center;
                                 width:18px;height:18px;border-radius:50%;background:rgba(245,166,35,.18);
                                 color:var(--amber);font-family:'JetBrains Mono',monospace;
                                 font-size:9px;font-weight:700;margin-left:6px;">
                        {{ $stats['pending_transactions'] }}
                    </span>
                @endif
            </span>
            <a href="{{ route('superadmin.subscriptions.transactions') }}" class="card-link">All transactions →</a>
        </div>
        <div>
            @forelse($pendingTransactions as $tx)
                <div style="display:flex;align-items:center;justify-content:space-between;
                             padding:11px 18px;border-bottom:1px solid rgba(255,255,255,.04);">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:7px;height:7px;border-radius:50%;
                                    background:var(--amber);animation:pulse 1.8s ease-in-out infinite;
                                    flex-shrink:0;"></div>
                        <div>
                            <p style="font-size:12px;font-weight:500;color:var(--text);margin:0;">
                                {{ $tx->tenant->name ?? 'Unknown School' }}
                            </p>
                            <p style="font-family:'JetBrains Mono',monospace;font-size:9px;
                                       color:var(--muted);margin:2px 0 0;">
                                {{ $tx->plan->name ?? '—' }} · {{ $tx->payment_method ?? 'offline' }}
                                · #{{ $tx->reference_no }}
                            </p>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <p style="font-family:'JetBrains Mono',monospace;font-size:11px;
                                   font-weight:700;color:var(--amber);margin:0;">
                            {{ $tx->tenant->currency ?? $currency }} {{ number_format($tx->amount) }}
                        </p>
                        <p style="font-family:'JetBrains Mono',monospace;font-size:9px;
                                   color:var(--muted);margin:2px 0 0;">
                            {{ $tx->created_at->diffForHumans() }}
                        </p>
                    </div>
                </div>
            @empty
                <div style="padding:36px 18px;text-align:center;">
                    <div style="width:36px;height:36px;border-radius:50%;
                                background:rgba(0,212,160,.1);border:1px solid rgba(0,212,160,.2);
                                display:flex;align-items:center;justify-content:center;
                                margin:0 auto 10px;">
                        <svg width="16" height="16" fill="none" stroke="#00d4a0" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <p style="font-family:'JetBrains Mono',monospace;font-size:10px;color:var(--muted);">
                        No pending approvals
                    </p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Recent Impersonation Activity --}}
    <div class="glass-card">
        <div class="card-header">
            <span class="card-title">Support Activity</span>
            <a href="{{ route('superadmin.impersonation-logs') }}" class="card-link">Full log →</a>
        </div>
        <div>
            @forelse($recentImpersonations as $log)
                <div style="display:flex;align-items:flex-start;gap:11px;
                             padding:11px 18px;border-bottom:1px solid rgba(255,255,255,.04);">
                    <div style="width:28px;height:28px;border-radius:7px;flex-shrink:0;
                                background:rgba(56,189,248,.1);border:1px solid rgba(56,189,248,.15);
                                display:flex;align-items:center;justify-content:center;">
                        <svg width="12" height="12" fill="none" stroke="#38bdf8" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
                        </svg>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <p style="font-size:11px;font-weight:500;color:var(--text);margin:0;
                                   white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            {{ $log->super_admin_name }} → {{ $log->tenant_name }}
                        </p>
                        <p style="font-family:'JetBrains Mono',monospace;font-size:9px;
                                   color:var(--muted);margin:3px 0 0;
                                   white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"
                           title="{{ $log->reason }}">
                            {{ Str::limit($log->reason, 48) }}
                        </p>
                    </div>
                    <div style="text-align:right;flex-shrink:0;">
                        <p style="font-family:'JetBrains Mono',monospace;font-size:9px;
                                   color:var(--muted);margin:0;">
                            {{ $log->started_at->diffForHumans() }}
                        </p>
                        @if($log->ended_at)
                            <p style="font-family:'JetBrains Mono',monospace;font-size:9px;
                                       color:var(--teal);margin:2px 0 0;">
                                {{ $log->formattedDuration() }}
                            </p>
                        @else
                            <p style="font-family:'JetBrains Mono',monospace;font-size:9px;
                                       color:var(--amber);margin:2px 0 0;animation:pulse 1.8s infinite;">
                                active
                            </p>
                        @endif
                    </div>
                </div>
            @empty
                <div style="padding:36px 18px;text-align:center;">
                    <p style="font-family:'JetBrains Mono',monospace;font-size:10px;color:var(--muted);">
                        No impersonation sessions yet.
                    </p>
                </div>
            @endforelse
        </div>
    </div>

</div>

@endsection

@push('styles')
<style>
/* ─── KPI cards ─────────────────────────────────────────────── */
.kpi-card {
    position: relative;
    padding: 18px 20px 16px;
    border-radius: 12px;
    background: var(--glass);
    backdrop-filter: blur(16px) saturate(180%);
    -webkit-backdrop-filter: blur(16px) saturate(180%);
    border: 1px solid var(--border);
    overflow: hidden;
    box-shadow: inset 0 1px 0 rgba(255,255,255,.06);
    transition: border-color .2s;
}
.kpi-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 2px;
    background: var(--strip, var(--teal));
    opacity: .9;
}
.kpi-card:hover { border-color: var(--border-2); }

.kpi-label {
    font-family: 'JetBrains Mono', monospace;
    font-size: 9px;
    font-weight: 500;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}
.kpi-num {
    font-family: 'Outfit', sans-serif;
    font-size: 2.2rem;
    font-weight: 700;
    color: var(--text);
    line-height: 1;
    margin-bottom: 6px;
    letter-spacing: -.02em;
}
.kpi-sub {
    font-family: 'JetBrains Mono', monospace;
    font-size: 9px;
    color: var(--muted);
}
.kpi-sub a { text-decoration: none; }

/* ─── Glass cards ────────────────────────────────────────────── */
.glass-card {
    border-radius: 12px;
    background: var(--glass);
    backdrop-filter: blur(16px) saturate(180%);
    -webkit-backdrop-filter: blur(16px) saturate(180%);
    border: 1px solid var(--border);
    overflow: hidden;
    box-shadow: inset 0 1px 0 rgba(255,255,255,.06);
    transition: border-color .2s;
}
.glass-card:hover { border-color: var(--border-2); }

.card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 18px;
    border-bottom: 1px solid var(--border);
}
.card-title {
    display: flex;
    align-items: center;
    font-size: 12px;
    font-weight: 600;
    color: var(--text);
}
.card-link {
    font-family: 'JetBrains Mono', monospace;
    font-size: 9px;
    color: var(--teal);
    text-decoration: none;
    transition: opacity .15s;
}
.card-link:hover { opacity: .7; }
</style>
@endpush
