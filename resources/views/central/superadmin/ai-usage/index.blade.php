@extends('central.superadmin.layouts.app')

@section('title', 'AI Usage')
@section('heading', 'AI Usage Dashboard')
@section('subheading', now()->format('F Y') . ' · Cross-school AI consumption, model health & per-school limits')

@section('actions')
    @if(auth('admin')->user()?->isSuperAdmin())
        <a href="{{ route('superadmin.ai-policies.index') }}"
            class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
            style="border:1px solid rgba(255,255,255,.07);color:#6b6b80"
            onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
            ⚙ Model Policies
        </a>
    @endif
@endsection

@php
    $maxCalls    = max(1, collect($dailyUsage)->max('calls'));
    $monthCost   = number_format((float) ($monthSummary->total_cost ?? 0), 4);
    $allCost     = number_format((float) ($allTime->total_cost   ?? 0), 4);
    $successPct  = ($monthSummary->total_calls ?? 0) > 0
        ? round(($monthSummary->successes / $monthSummary->total_calls) * 100)
        : 100;
@endphp

@section('content')

{{-- ── Model Health Bar ────────────────────────────────────────────────────── --}}
<div class="rounded-xl px-5 py-3 mb-6 flex items-center gap-6 flex-wrap"
    style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <span class="font-mono text-[10px] uppercase tracking-widest" style="color:#6b6b80">Model Health</span>

    @forelse($providerBreakdown as $p)
        @php
            $dot   = match($p->health) { 'healthy' => '#00d4a0', 'degraded' => '#f59e0b', default => '#f87171' };
            $badge = match($p->health) { 'healthy' => 'Healthy', 'degraded' => 'Degraded', default => 'Down' };
        @endphp
        <div class="flex items-center gap-3 px-4 py-2 rounded-lg" style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.06)">
            <span class="w-2 h-2 rounded-full animate-pulse" style="background:{{ $dot }}"></span>
            <div>
                <span class="font-mono text-[11px] font-semibold" style="color:#e8e8f0">{{ ucfirst($p->provider) }}</span>
                <span class="ml-2 font-mono text-[9px]" style="color:{{ $dot }}">{{ $badge }}</span>
            </div>
            <div class="font-mono text-[10px] ml-2" style="color:#6b6b80">
                {{ $p->success_rate }}% · {{ round($p->avg_ms) }}ms avg · {{ number_format($p->calls) }} calls/mo
            </div>
        </div>
    @empty
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full" style="background:#6b6b80"></span>
            <span class="font-mono text-[10px]" style="color:#6b6b80">No AI calls recorded yet</span>
        </div>
    @endforelse

    @if($groqHealth && $groqHealth->calls > 0)
        <div class="ml-auto font-mono text-[9px]" style="color:#6b6b80">
            Groq last 2h: {{ $groqHealth->ok }}/{{ $groqHealth->calls }} ok · {{ round($groqHealth->avg_ms) }}ms avg
        </div>
    @endif
</div>

{{-- ── KPI cards ──────────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-3 gap-4 mb-6" style="grid-template-columns:repeat(6,1fr)">
    @foreach ([
        ['Calls This Month',    number_format($monthSummary->successes ?? 0),    now()->format('F'),          '#818cf8', 'M13 10V3L4 14h7v7l9-11h-7z'],
        ['Tokens Used',         number_format($monthSummary->total_tokens ?? 0), 'input + output',            '#38bdf8', 'M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['Active Schools',      $monthSummary->active_schools ?? 0,              'used AI this month',        '#00d4a0', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 00-1-1h-2a1 1 0 00-1 1v5m4 0H9'],
        ['Success Rate',        $successPct . '%',                               ($monthSummary->failures ?? 0) . ' failed', '#10b981', 'M5 13l4 4L19 7'],
        ['Avg Response',        round($monthSummary->avg_duration_ms ?? 0) . 'ms', 'per generation',          '#f87171', 'M12 8v4l3 3M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['All-Time Tokens',     number_format($allTime->total_tokens ?? 0),      number_format($allTime->total_calls ?? 0) . ' total calls', '#f59e0b', 'M4 7v10c0 2 1 3 3 3h10c2 0 3-1 3-3V7'],
    ] as [$label, $value, $sub, $color, $icon])
        <article class="rounded-xl p-4 flex items-start gap-3" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
                style="background:{{ $color }}18">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" style="color:{{ $color }}">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                </svg>
            </div>
            <div>
                <div class="text-lg font-bold leading-tight" style="color:{{ $color }}">{{ $value }}</div>
                <div class="font-mono text-[10px] mt-0.5" style="color:#e8e8f0">{{ $label }}</div>
                <div class="font-mono text-[9px] mt-0.5" style="color:#6b6b80">{{ $sub }}</div>
            </div>
        </article>
    @endforeach
</div>

<div class="grid gap-5 mb-5" style="grid-template-columns:1.4fr 1fr">

    {{-- ── Daily usage chart ────────────────────────────────────────────────── --}}
    <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <h3 class="font-head text-sm font-semibold mb-4" style="color:#e8e8f0">Daily Calls — Last 14 Days</h3>
        <div style="display:flex;align-items:flex-end;gap:5px;height:90px;">
            @foreach($dailyUsage->slice(-14) as $day)
                @php $pct = $maxCalls > 0 ? max(3, round(($day['calls'] / $maxCalls) * 100)) : 3; @endphp
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;"
                    title="{{ $day['label'] }}: {{ number_format($day['calls']) }} calls · {{ number_format($day['tokens']) }} tokens">
                    <span style="font-size:.6rem;color:#64748b;">{{ $day['calls'] ?: '' }}</span>
                    <div style="width:100%;border-radius:3px 3px 0 0;
                        background:linear-gradient(180deg,#818cf8,#6366f1);
                        height:{{ $pct }}px;min-height:3px;"></div>
                </div>
            @endforeach
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:.4rem;">
            <span style="font-size:.68rem;color:#64748b;">{{ $dailyUsage->slice(-14)->first()['label'] }}</span>
            <span style="font-size:.68rem;color:#64748b;">{{ $dailyUsage->last()['label'] }}</span>
        </div>
    </div>

    {{-- ── Feature breakdown ────────────────────────────────────────────────── --}}
    <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <h3 class="font-head text-sm font-semibold mb-4" style="color:#e8e8f0">Feature Usage · {{ now()->format('F') }}</h3>
        @php
            $maxFeat = max(1, $featureBreakdown->max('calls'));
            $featColors = ['shikshara_bot'=>'#818cf8','ai_notices'=>'#38bdf8','ai_sms'=>'#00d4a0','ai_homework'=>'#f59e0b','ai_report_remarks'=>'#a78bfa','ai_attendance_insight'=>'#f87171','ai_fee_insight'=>'#10b981','ai_exam_insight'=>'#06b6d4'];
        @endphp
        @forelse($featureBreakdown as $feat)
            @php
                $lbl   = ucwords(str_replace('_', ' ', ltrim($feat->feature_key, 'ai_')));
                $pct   = round(($feat->calls / $maxFeat) * 100);
                $col   = $featColors[$feat->feature_key] ?? '#6366f1';
            @endphp
            <div style="margin-bottom:.75rem;">
                <div style="display:flex;justify-content:space-between;font-size:.78rem;margin-bottom:.25rem;">
                    <span style="color:#e2e8f0;font-weight:500;">{{ $lbl }}</span>
                    <span style="color:#64748b;">{{ number_format($feat->calls) }} · {{ number_format($feat->tokens) }} tk</span>
                </div>
                <div style="height:5px;background:rgba(255,255,255,.07);border-radius:999px;">
                    <div style="height:100%;width:{{ $pct }}%;background:{{ $col }};border-radius:999px;"></div>
                </div>
            </div>
        @empty
            <p style="color:#64748b;font-size:.85rem;margin-top:1rem;">No AI calls recorded this month.</p>
        @endforelse
    </div>

</div>

{{-- ── Per-School Usage Table ──────────────────────────────────────────────── --}}
<div class="rounded-xl mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <div class="px-5 py-4 flex items-center justify-between"
        style="border-bottom:1px solid rgba(255,255,255,.07)">
        <div>
            <h3 class="font-head text-sm font-semibold" style="color:#e8e8f0">All Schools — AI Usage This Month</h3>
            <p class="font-mono text-[10px] mt-0.5" style="color:#6b6b80">
                Click a school to see full drilldown: role breakdown, daily chart, recent logs, plan limits
            </p>
        </div>
        <span class="font-mono text-[10px] px-3 py-1 rounded-full" style="background:rgba(99,102,241,.12);color:#818cf8">
            {{ $schoolUsage->count() }} active school(s)
        </span>
    </div>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:1px solid rgba(255,255,255,.06);">
                    <th style="padding:.6rem 1.25rem;text-align:left;font-size:.72rem;color:#6b6b80;font-weight:500;white-space:nowrap;">School</th>
                    <th style="padding:.6rem .75rem;text-align:left;font-size:.72rem;color:#6b6b80;font-weight:500;">Plan</th>
                    <th style="padding:.6rem .75rem;text-align:right;font-size:.72rem;color:#6b6b80;font-weight:500;">Bot Calls</th>
                    <th style="padding:.6rem .75rem;text-align:right;font-size:.72rem;color:#6b6b80;font-weight:500;">Gen Calls</th>
                    <th style="padding:.6rem .75rem;text-align:right;font-size:.72rem;color:#6b6b80;font-weight:500;">Total Tokens</th>
                    <th style="padding:.6rem .75rem;text-align:center;font-size:.72rem;color:#6b6b80;font-weight:500;">Max Tokens/Reply</th>
                    <th style="padding:.6rem .75rem;text-align:right;font-size:.72rem;color:#6b6b80;font-weight:500;">Users</th>
                    <th style="padding:.6rem .75rem;text-align:center;font-size:.72rem;color:#6b6b80;font-weight:500;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($schoolUsage as $row)
                    @php
                        $planSlug    = strtoupper($row->tenant?->plan ?? '—');
                        $planBg      = match($row->tenant?->plan) {
                            'max'  => 'rgba(168,85,247,.15)',
                            'pro'  => 'rgba(99,102,241,.15)',
                            'lite' => 'rgba(56,189,248,.12)',
                            'free' => 'rgba(100,116,139,.12)',
                            default=> 'rgba(255,255,255,.05)',
                        };
                        $planColor   = match($row->tenant?->plan) {
                            'max'  => '#c084fc',
                            'pro'  => '#818cf8',
                            'lite' => '#38bdf8',
                            'free' => '#64748b',
                            default=> '#64748b',
                        };
                        $maxTok = $row->plan?->ai_max_tokens ?? 500;
                    @endphp
                    <tr style="border-bottom:1px solid rgba(255,255,255,.04);transition:background .15s"
                        onmouseover="this.style.background='rgba(255,255,255,.02)'"
                        onmouseout="this.style.background=''">
                        <td style="padding:.7rem 1.25rem;">
                            <span style="font-weight:600;color:#e2e8f0;font-size:.85rem;">
                                {{ $row->tenant?->name ?? $row->tenant_id }}
                            </span>
                            <span style="display:block;font-size:.72rem;color:#64748b;">
                                {{ $row->tenant?->subdomain ?? $row->tenant_id }}.…
                            </span>
                        </td>
                        <td style="padding:.7rem .75rem;">
                            <span style="background:{{ $planBg }};color:{{ $planColor }};
                                border-radius:999px;padding:.15rem .6rem;font-size:.72rem;font-weight:700;white-space:nowrap;">
                                {{ $planSlug }}
                            </span>
                        </td>
                        <td style="padding:.7rem .75rem;text-align:right;font-size:.85rem;color:#818cf8;font-weight:600;">
                            {{ number_format($row->bot_calls) }}
                        </td>
                        <td style="padding:.7rem .75rem;text-align:right;font-size:.85rem;color:#38bdf8;">
                            {{ number_format($row->gen_calls) }}
                        </td>
                        <td style="padding:.7rem .75rem;text-align:right;font-size:.85rem;color:#00d4a0;">
                            {{ number_format($row->total_tokens) }}
                        </td>
                        <td style="padding:.7rem .75rem;text-align:center;">
                            <span class="font-mono text-[11px] font-bold" style="color:#f59e0b;">{{ $maxTok }}</span>
                            <span class="font-mono text-[9px]" style="color:#6b6b80;"> tk</span>
                        </td>
                        <td style="padding:.7rem .75rem;text-align:right;font-size:.82rem;color:#94a3b8;">
                            {{ number_format($row->unique_users) }}
                        </td>
                        <td style="padding:.7rem .75rem;text-align:center;">
                            <a href="{{ route('superadmin.ai-usage.school', $row->tenant_id) }}"
                                class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                style="border:1px solid rgba(129,140,248,.2);color:#818cf8"
                                onmouseover="this.style.background='rgba(129,140,248,.08)'"
                                onmouseout="this.style.background=''">
                                View →
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="padding:3rem;text-align:center;color:#64748b;font-size:.85rem;">
                            No AI usage recorded this month yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ── Recent Failures ─────────────────────────────────────────────────────── --}}
@if($recentFailures->isNotEmpty())
<div class="rounded-xl mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <div class="px-5 py-4 flex items-center gap-3" style="border-bottom:1px solid rgba(255,255,255,.07)">
        <h3 class="font-head text-sm font-semibold" style="color:#e8e8f0">Recent Failures</h3>
        <span style="background:rgba(248,113,113,.12);color:#f87171;border-radius:999px;padding:.15rem .6rem;font-size:.72rem;font-weight:600;">
            {{ $recentFailures->count() }}
        </span>
    </div>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:1px solid rgba(255,255,255,.06);">
                    @foreach(['School','Feature','Provider','Error','When'] as $h)
                        <th style="padding:.6rem 1.25rem;text-align:left;font-size:.72rem;color:#6b6b80;font-weight:500;">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($recentFailures as $log)
                    <tr style="border-bottom:1px solid rgba(255,255,255,.04);">
                        <td style="padding:.65rem 1.25rem;font-weight:600;color:#e2e8f0;font-size:.82rem;">
                            {{ $log->tenant?->name ?? $log->tenant_id }}
                        </td>
                        <td style="padding:.65rem 1.25rem;color:#94a3b8;font-size:.8rem;">
                            {{ ucwords(str_replace('_', ' ', ltrim($log->feature_key, 'ai_'))) }}
                        </td>
                        <td style="padding:.65rem 1.25rem;">
                            <span style="background:rgba(99,102,241,.1);color:#a5b4fc;border-radius:999px;padding:.15rem .55rem;font-size:.72rem;">
                                {{ $log->provider }}
                            </span>
                        </td>
                        <td style="padding:.65rem 1.25rem;font-size:.78rem;color:#f87171;max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                            title="{{ $log->error_message }}">
                            {{ Str::limit($log->error_message, 60) }}
                        </td>
                        <td style="padding:.65rem 1.25rem;font-size:.78rem;color:#64748b;white-space:nowrap;">
                            {{ $log->created_at?->diffForHumans() }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@endsection
