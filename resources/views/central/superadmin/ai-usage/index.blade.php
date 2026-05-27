@extends('central.superadmin.layouts.app')

@section('title', 'AI Usage')
@section('heading', 'AI Usage Dashboard')
@section('subheading', now()->format('F Y') . ' · Cross-school AI API consumption and cost tracking')

@section('actions')
    <a href="{{ route('superadmin.dashboard') }}" class="sa-action">← Dashboard</a>
@endsection

@php
    $maxCalls  = max(1, collect($dailyUsage)->max('calls'));
    $monthCost = number_format((float) ($monthSummary->total_cost ?? 0), 4);
    $allCost   = number_format((float) ($allTime->total_cost   ?? 0), 4);
    $successPct = $monthSummary->total_calls > 0
        ? round(($monthSummary->successes / $monthSummary->total_calls) * 100)
        : 100;
@endphp

@section('content')

{{-- ── KPI cards ──────────────────────────────────────────────────────────── --}}
<section class="sa-kpi-grid" style="margin-bottom:2rem;">

    @foreach ([
        ['This Month Cost',  '$' . $monthCost,                        now()->format('F'),                  '#a78bfa', 'M12 8c-2 0-4 1-4 3s2 3 4 3 4 1 4 3-2 3-4 3'],
        ['Generations',      number_format($monthSummary->successes ?? 0), 'successful calls',            '#38bdf8', 'M13 10V3L4 14h7v7l9-11h-7z'],
        ['Tokens Used',      number_format($monthSummary->total_tokens ?? 0), 'input + output',           '#00d4a0', 'M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['Active Schools',   $monthSummary->active_schools ?? 0,      'used AI this month',               '#f59e0b', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 00-1-1h-2a1 1 0 00-1 1v5m4 0H9'],
        ['Success Rate',     $successPct . '%',                        ($monthSummary->failures ?? 0) . ' failed', '#10b981', 'M5 13l4 4L19 7'],
        ['Avg Response',     round($monthSummary->avg_duration_ms ?? 0) . 'ms', 'per generation',         '#f87171', 'M12 8v4l3 3M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ] as [$label, $value, $sub, $color, $icon])
        <article class="sa-kpi" style="--accent:{{ $color }}">
            <div class="sa-kpi-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                </svg>
            </div>
            <div class="sa-kpi-body">
                <div class="sa-kpi-value">{{ $value }}</div>
                <div class="sa-kpi-label">{{ $label }}</div>
                <div class="sa-kpi-sub">{{ $sub }}</div>
            </div>
        </article>
    @endforeach

</section>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">

    {{-- ── Daily usage bar chart ──────────────────────────────────────────── --}}
    <div class="sa-card">
        <div class="sa-card-header">
            <h3>Daily Generations — Last 14 Days</h3>
        </div>
        <div style="padding:1.25rem 1.5rem;">
            <div style="display:flex;align-items:flex-end;gap:6px;height:100px;">
                @foreach ($dailyUsage as $day)
                    @php $pct = $maxCalls > 0 ? round(($day['calls'] / $maxCalls) * 100) : 0; @endphp
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;"
                        title="{{ $day['label'] }}: {{ $day['calls'] }} calls · ${{ number_format($day['cost'], 4) }}">
                        <span style="font-size:.6rem;color:#94a3b8;">
                            {{ $day['calls'] ?: '' }}
                        </span>
                        <div style="width:100%;background:linear-gradient(180deg,#818cf8,#6366f1);border-radius:3px 3px 0 0;height:{{ max(3, $pct) }}%;min-height:3px;transition:height .3s;"></div>
                    </div>
                @endforeach
            </div>
            <div style="display:flex;justify-content:space-between;margin-top:.5rem;">
                <span style="font-size:.68rem;color:#64748b;">{{ $dailyUsage->first()['label'] }}</span>
                <span style="font-size:.68rem;color:#64748b;">{{ $dailyUsage->last()['label'] }}</span>
            </div>
        </div>
    </div>

    {{-- ── Provider & Feature breakdown ──────────────────────────────────── --}}
    <div class="sa-card">
        <div class="sa-card-header">
            <h3>Feature Usage · {{ now()->format('F') }}</h3>
        </div>
        <div style="padding:1rem 1.5rem;">
            @php $maxFeatureCalls = max(1, $featureBreakdown->max('calls')); @endphp
            @forelse ($featureBreakdown as $feat)
                @php
                    $label = ucwords(str_replace('_', ' ', ltrim($feat->feature_key, 'ai_')));
                    $pct   = round(($feat->calls / $maxFeatureCalls) * 100);
                @endphp
                <div style="margin-bottom:.75rem;">
                    <div style="display:flex;justify-content:space-between;font-size:.78rem;margin-bottom:.25rem;">
                        <span style="color:#e2e8f0;">{{ $label }}</span>
                        <span style="color:#94a3b8;">{{ number_format($feat->calls) }} calls · ${{ number_format($feat->cost, 4) }}</span>
                    </div>
                    <div style="height:5px;background:rgba(255,255,255,.08);border-radius:999px;overflow:hidden;">
                        <div style="height:100%;width:{{ $pct }}%;background:linear-gradient(90deg,#6366f1,#a78bfa);border-radius:999px;"></div>
                    </div>
                </div>
            @empty
                <p style="color:#64748b;font-size:.85rem;">No AI calls recorded this month.</p>
            @endforelse
        </div>
    </div>

</div>

<div style="display:grid;grid-template-columns:1.6fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">

    {{-- ── Top schools by cost ────────────────────────────────────────────── --}}
    <div class="sa-card">
        <div class="sa-card-header">
            <h3>Top Schools by AI Spend · {{ now()->format('F') }}</h3>
        </div>
        <table class="sa-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>School</th>
                    <th>Plan</th>
                    <th style="text-align:right;">Gens</th>
                    <th style="text-align:right;">Tokens</th>
                    <th style="text-align:right;">Cost (USD)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($topSchools as $i => $row)
                    <tr>
                        <td style="color:#64748b;font-size:.8rem;">{{ $i + 1 }}</td>
                        <td>
                            <span style="font-weight:600;color:#e2e8f0;">
                                {{ $row->tenant?->name ?? $row->tenant_id }}
                            </span>
                            @if ($row->tenant)
                                <span style="display:block;font-size:.72rem;color:#64748b;">
                                    {{ $row->tenant->subdomain ?? '' }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <span style="background:rgba(99,102,241,.15);color:#a5b4fc;border-radius:999px;padding:.15rem .6rem;font-size:.72rem;font-weight:600;">
                                {{ strtoupper($row->tenant?->plan ?? '—') }}
                            </span>
                        </td>
                        <td style="text-align:right;font-size:.85rem;color:#94a3b8;">{{ number_format($row->generations) }}</td>
                        <td style="text-align:right;font-size:.85rem;color:#94a3b8;">{{ number_format($row->tokens) }}</td>
                        <td style="text-align:right;font-weight:700;color:#a78bfa;">${{ number_format($row->cost, 4) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:#64748b;padding:2rem;">No AI usage this month.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ── Provider breakdown + all-time ─────────────────────────────────── --}}
    <div style="display:flex;flex-direction:column;gap:1.5rem;">

        {{-- Provider breakdown --}}
        <div class="sa-card">
            <div class="sa-card-header"><h3>Providers · {{ now()->format('F') }}</h3></div>
            <div style="padding:1rem 1.5rem;">
                @forelse ($providerBreakdown as $p)
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:.55rem 0;border-bottom:1px solid rgba(255,255,255,.06);">
                        <div style="display:flex;align-items:center;gap:.6rem;">
                            <span style="width:8px;height:8px;border-radius:50%;background:{{ $p->provider === 'claude' ? '#a78bfa' : '#38bdf8' }};display:inline-block;"></span>
                            <span style="font-weight:600;color:#e2e8f0;">{{ ucfirst($p->provider) }}</span>
                        </div>
                        <div style="text-align:right;">
                            <span style="font-size:.8rem;color:#94a3b8;">{{ number_format($p->calls) }} calls</span>
                            <span style="display:block;font-size:.78rem;color:#a78bfa;font-weight:700;">${{ number_format($p->cost, 4) }}</span>
                        </div>
                    </div>
                @empty
                    <p style="color:#64748b;font-size:.85rem;">No data.</p>
                @endforelse
            </div>
        </div>

        {{-- All-time totals --}}
        <div class="sa-card">
            <div class="sa-card-header"><h3>All-Time Totals</h3></div>
            <div style="padding:1rem 1.5rem;display:grid;gap:.75rem;">
                @foreach ([
                    ['Total Cost',   '$' . $allCost,                                      '#a78bfa'],
                    ['Total Tokens', number_format($allTime->total_tokens ?? 0),           '#38bdf8'],
                    ['Total Calls',  number_format($allTime->total_calls  ?? 0),           '#00d4a0'],
                ] as [$lbl, $val, $col])
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-size:.82rem;color:#94a3b8;">{{ $lbl }}</span>
                        <span style="font-weight:700;color:{{ $col }};">{{ $val }}</span>
                    </div>
                @endforeach
            </div>
        </div>

    </div>
</div>

{{-- ── Recent failures ─────────────────────────────────────────────────────── --}}
@if ($recentFailures->isNotEmpty())
<div class="sa-card" style="margin-bottom:1.5rem;">
    <div class="sa-card-header">
        <h3>Recent Failures</h3>
        <span style="background:rgba(248,113,113,.15);color:#f87171;border-radius:999px;padding:.2rem .7rem;font-size:.75rem;font-weight:600;">
            {{ $recentFailures->count() }} shown
        </span>
    </div>
    <table class="sa-table">
        <thead>
            <tr>
                <th>School</th>
                <th>Feature</th>
                <th>Provider</th>
                <th>Error</th>
                <th>When</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($recentFailures as $log)
                <tr>
                    <td style="color:#e2e8f0;font-weight:600;">
                        {{ $log->tenant?->name ?? $log->tenant_id }}
                    </td>
                    <td style="color:#94a3b8;font-size:.8rem;">
                        {{ ucwords(str_replace('_', ' ', ltrim($log->feature_key, 'ai_'))) }}
                    </td>
                    <td>
                        <span style="background:rgba(99,102,241,.12);color:#a5b4fc;border-radius:999px;padding:.15rem .55rem;font-size:.72rem;">
                            {{ $log->provider }}
                        </span>
                    </td>
                    <td style="font-size:.78rem;color:#f87171;max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                        title="{{ $log->error_message }}">
                        {{ $log->error_message }}
                    </td>
                    <td style="font-size:.78rem;color:#64748b;white-space:nowrap;">
                        {{ $log->created_at?->diffForHumans() }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

@endsection
