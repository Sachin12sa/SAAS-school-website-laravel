@extends('central.superadmin.layouts.app')

@section('title', 'AI Usage — ' . ($tenant->name ?? $tenant->id))
@section('heading', $tenant->name ?? $tenant->id)
@section('subheading', 'AI usage drilldown · ' . now()->format('F Y') . ' · Plan: ' . strtoupper($tenant->plan ?? 'none'))

@section('actions')
    <a href="{{ route('superadmin.ai-usage.index') }}"
        class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
        style="border:1px solid rgba(255,255,255,.07);color:#6b6b80"
        onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
        ← All Schools
    </a>
    @if($tenant->domain ?? $tenant->subdomain ?? null)
        <a href="{{ 'http://' . ($tenant->subdomain ?? $tenant->id) . '.' . config('app.url') }}"
            target="_blank"
            class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
            style="border:1px solid rgba(52,200,142,.15);color:#34c88e"
            onmouseover="this.style.background='rgba(52,200,142,.05)'"
            onmouseout="this.style.background=''">
            Visit School ↗
        </a>
    @endif
@endsection

@php
    $successPct = ($summary->total_calls ?? 0) > 0
        ? round(($summary->successes / $summary->total_calls) * 100) : 100;
    $maxDayCalls = max(1, collect($dailyUsage)->max('calls'));

    // Plan limit helper
    $planLimits = [
        'admin_limit'   => $plan?->admin_limit   ?? 0,
        'teacher_limit' => $plan?->teacher_limit ?? 0,
        'staff_limit'   => $plan?->staff_limit   ?? 0,
        'parents_limit' => $plan?->parents_limit ?? 0,
        'student_limit' => $plan?->student_limit ?? 0,
        'ai_max_tokens' => $plan?->ai_max_tokens ?? 500,
    ];
@endphp

@section('content')

{{-- ── Plan Info Bar ───────────────────────────────────────────────────────── --}}
<div class="rounded-xl px-5 py-3 mb-5 flex items-center gap-6 flex-wrap"
    style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <div>
        <span class="font-mono text-[9px] uppercase tracking-widest" style="color:#6b6b80">Plan</span>
        @php
            $planColor = match($tenant->plan) {
                'max'  => '#c084fc', 'pro' => '#818cf8', 'lite' => '#38bdf8', default => '#64748b'
            };
        @endphp
        <span class="ml-2 font-mono text-[11px] font-bold px-2 py-0.5 rounded-full"
            style="color:{{ $planColor }};background:{{ $planColor }}18">
            {{ strtoupper($tenant->plan ?? 'none') }}
        </span>
    </div>
    <div class="h-5 w-px" style="background:rgba(255,255,255,.08)"></div>

    @foreach([
        ['Max Tokens/Reply', $planLimits['ai_max_tokens'], '#f59e0b'],
        ['Admin/day',   $planLimits['admin_limit']   ?: '✕', '#818cf8'],
        ['Teacher/day', $planLimits['teacher_limit'] ?: '✕', '#38bdf8'],
        ['Staff/day',   $planLimits['staff_limit']   ?: '✕', '#a78bfa'],
        ['Parent/day',  $planLimits['parents_limit'] ?: '✕', '#f59e0b'],
        ['Student/day', $planLimits['student_limit'] ?: '✕', '#34c88e'],
    ] as [$lbl, $val, $col])
        <div class="text-center">
            <div class="font-mono text-[11px] font-bold" style="color:{{ $col }}">{{ $val }}</div>
            <div class="font-mono text-[9px]" style="color:#6b6b80">{{ $lbl }}</div>
        </div>
    @endforeach

    @if($plan && $tenant->plan_expires_at ?? null)
        <div class="ml-auto text-right">
            <div class="font-mono text-[9px]" style="color:#6b6b80">Plan expires</div>
            <div class="font-mono text-[11px]" style="color:#e8e8f0">{{ \Carbon\Carbon::parse($tenant->plan_expires_at)->format('d M Y') }}</div>
        </div>
    @endif
</div>

{{-- ── KPI cards ───────────────────────────────────────────────────────────── --}}
<div class="grid gap-4 mb-5" style="grid-template-columns:repeat(5,1fr)">
    @foreach([
        ['Bot Calls',     number_format($summary->bot_calls   ?? ($summary->successes ?? 0)), 'Shikshara messages', '#818cf8'],
        ['Total Tokens',  number_format($summary->total_tokens ?? 0), 'input + output', '#38bdf8'],
        ['Input Tokens',  number_format($summary->input_tokens ?? 0), 'context tokens', '#06b6d4'],
        ['Output Tokens', number_format($summary->output_tokens ?? 0), 'reply tokens', '#34c88e'],
        ['Success Rate',  $successPct . '%', ($summary->failures ?? 0) . ' failed', $successPct >= 95 ? '#10b981' : '#f87171'],
    ] as [$label, $value, $sub, $color])
        <div class="rounded-xl p-4" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="text-xl font-bold" style="color:{{ $color }}">{{ $value }}</div>
            <div class="font-mono text-[10px] mt-1" style="color:#e8e8f0">{{ $label }}</div>
            <div class="font-mono text-[9px] mt-0.5" style="color:#6b6b80">{{ $sub }}</div>
        </div>
    @endforeach
</div>

<div class="grid gap-5 mb-5" style="grid-template-columns:1.5fr 1fr">

    {{-- ── Daily chart (30 days) ────────────────────────────────────────────── --}}
    <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <h3 class="font-head text-sm font-semibold mb-4" style="color:#e8e8f0">Daily AI Calls — Last 30 Days</h3>
        <div style="display:flex;align-items:flex-end;gap:3px;height:80px;">
            @foreach($dailyUsage as $day)
                @php $pct = max(3, round(($day['calls'] / $maxDayCalls) * 80)); @endphp
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:2px;"
                    title="{{ $day['label'] }}: {{ number_format($day['calls']) }} calls · {{ number_format($day['tokens']) }} tokens">
                    <div style="width:100%;border-radius:2px 2px 0 0;
                        background:{{ $day['calls'] > 0 ? 'linear-gradient(180deg,#818cf8,#6366f1)' : 'rgba(255,255,255,.06)' }};
                        height:{{ $pct }}px;min-height:3px;"></div>
                </div>
            @endforeach
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:.4rem;">
            <span style="font-size:.65rem;color:#64748b;">{{ $dailyUsage->first()['label'] }}</span>
            <span style="font-size:.65rem;color:#64748b;">{{ $dailyUsage->last()['label'] }}</span>
        </div>
        <div style="margin-top:.75rem;display:flex;gap:1rem;font-size:.72rem;color:#64748b;">
            <span>Total this month: <strong style="color:#818cf8">{{ number_format(collect($dailyUsage)->sum('calls')) }}</strong> calls</span>
            <span>Peak day: <strong style="color:#38bdf8">{{ number_format($maxDayCalls) }}</strong></span>
        </div>
    </div>

    {{-- ── Feature breakdown ────────────────────────────────────────────────── --}}
    <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <h3 class="font-head text-sm font-semibold mb-4" style="color:#e8e8f0">AI Features Used</h3>
        @php $maxFeat = max(1, $featureBreakdown->max('calls')); @endphp
        @forelse($featureBreakdown as $feat)
            @php
                $lbl = ucwords(str_replace('_', ' ', ltrim($feat->feature_key, 'ai_')));
                $pct = round(($feat->calls / $maxFeat) * 100);
                $col = $feat->feature_key === 'shikshara_bot' ? '#818cf8' : '#6366f1';
            @endphp
            <div style="margin-bottom:.75rem;">
                <div style="display:flex;justify-content:space-between;margin-bottom:.25rem;">
                    <span style="font-size:.78rem;color:#e2e8f0;font-weight:500;">
                        @if($feat->feature_key === 'shikshara_bot')🤖 @endif{{ $lbl }}
                    </span>
                    <span style="font-size:.75rem;color:#64748b;">{{ number_format($feat->calls) }} calls · {{ number_format($feat->tokens) }} tk</span>
                </div>
                <div style="height:5px;background:rgba(255,255,255,.07);border-radius:999px;">
                    <div style="height:100%;width:{{ $pct }}%;background:{{ $col }};border-radius:999px;"></div>
                </div>
            </div>
        @empty
            <p style="color:#64748b;font-size:.85rem;margin-top:1rem;">No AI activity this month.</p>
        @endforelse
    </div>

</div>

{{-- ── Shikshara Bot — Per-Role Breakdown ─────────────────────────────────── --}}
<div class="rounded-xl p-5 mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <h3 class="font-head text-sm font-semibold mb-4" style="color:#e8e8f0">
        🤖 Shikshara Bot — Usage by Role <span class="font-mono text-[10px] ml-2" style="color:#6b6b80">vs daily plan limit</span>
    </h3>
    <div class="grid gap-3" style="grid-template-columns:repeat(3,1fr)">
        @foreach($roleMap as $typeId => $roleInfo)
            @php
                $row      = $roleBreakdown->get($typeId);
                $calls    = (int) ($row?->calls  ?? 0);
                $tokens   = (int) ($row?->tokens ?? 0);
                $limit    = (int) ($planLimits[$roleInfo['limit_col']] ?? 0);
                $limitTxt = $limit > 0 ? $limit . '/day' : 'Disabled';
                $enabled  = $limit > 0;
            @endphp
            <div class="rounded-xl p-4" style="border:1px solid rgba(255,255,255,{{ $calls > 0 ? '.1' : '.04' }});background:rgba(255,255,255,{{ $calls > 0 ? '.03' : '.01' }})">
                <div class="flex items-center justify-between mb-3">
                    <span class="font-mono text-[11px] font-semibold" style="color:{{ $roleInfo['color'] }}">
                        {{ $roleInfo['label'] }}
                    </span>
                    <span class="font-mono text-[9px] px-2 py-0.5 rounded-full"
                        style="background:{{ $enabled ? $roleInfo['color'] . '18' : 'rgba(255,255,255,.05)' }};
                               color:{{ $enabled ? $roleInfo['color'] : '#6b6b80' }}">
                        {{ $limitTxt }}
                    </span>
                </div>
                <div class="text-2xl font-bold mb-1" style="color:{{ $calls > 0 ? $roleInfo['color'] : '#374151' }}">
                    {{ number_format($calls) }}
                </div>
                <div class="font-mono text-[9px] mb-2" style="color:#6b6b80">
                    messages this month
                </div>
                @if($calls > 0)
                    <div class="font-mono text-[9px]" style="color:#4b5563">
                        {{ number_format($tokens) }} tokens
                        · {{ $calls > 0 ? round($tokens / $calls) : 0 }} avg/msg
                    </div>
                @endif
                @if(!$enabled)
                    <div class="font-mono text-[9px] mt-1" style="color:#f87171">
                        ⊘ Disabled on {{ strtoupper($tenant->plan ?? 'this') }} plan
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

{{-- ── Recent Logs ──────────────────────────────────────────────────────────── --}}
<div class="rounded-xl" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <div class="px-5 py-4 flex items-center justify-between"
        style="border-bottom:1px solid rgba(255,255,255,.07)">
        <h3 class="font-head text-sm font-semibold" style="color:#e8e8f0">Recent AI Logs</h3>
        <span class="font-mono text-[10px]" style="color:#6b6b80">Last 20 entries</span>
    </div>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:1px solid rgba(255,255,255,.06);">
                    @foreach(['Feature','Provider / Model','Tokens (in+out)','Duration','Status','When'] as $h)
                        <th style="padding:.55rem 1.25rem;text-align:left;font-size:.7rem;color:#6b6b80;font-weight:500;white-space:nowrap;">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($recentLogs as $log)
                    @php
                        $statusColor = $log->status === 'success' ? '#10b981' : '#f87171';
                        $fLabel = ucwords(str_replace('_', ' ', ltrim($log->feature_key ?? '', 'ai_')));
                    @endphp
                    <tr style="border-bottom:1px solid rgba(255,255,255,.03);transition:background .1s"
                        onmouseover="this.style.background='rgba(255,255,255,.02)'"
                        onmouseout="this.style.background=''">
                        <td style="padding:.6rem 1.25rem;font-size:.8rem;color:#e2e8f0;font-weight:500;">
                            @if($log->feature_key === 'shikshara_bot')🤖 @endif{{ $fLabel }}
                        </td>
                        <td style="padding:.6rem 1.25rem;">
                            <span style="font-size:.78rem;color:#818cf8;">{{ $log->provider }}</span>
                            <span style="display:block;font-size:.68rem;color:#6b6b80;font-family:monospace;">{{ Str::limit($log->model ?? '—', 28) }}</span>
                        </td>
                        <td style="padding:.6rem 1.25rem;font-size:.8rem;color:#94a3b8;white-space:nowrap;">
                            @if($log->status === 'success')
                                {{ number_format($log->input_tokens) }} + {{ number_format($log->output_tokens) }}
                                = <strong style="color:#38bdf8">{{ number_format($log->total_tokens) }}</strong>
                            @else
                                —
                            @endif
                        </td>
                        <td style="padding:.6rem 1.25rem;font-size:.78rem;color:#64748b;white-space:nowrap;">
                            {{ $log->duration_ms ? $log->duration_ms . 'ms' : '—' }}
                        </td>
                        <td style="padding:.6rem 1.25rem;">
                            <span style="color:{{ $statusColor }};font-size:.78rem;font-weight:600;">
                                {{ ucfirst($log->status) }}
                            </span>
                            @if($log->error_message)
                                <span style="display:block;font-size:.68rem;color:#f87171;"
                                    title="{{ $log->error_message }}">
                                    {{ Str::limit($log->error_message, 30) }}
                                </span>
                            @endif
                        </td>
                        <td style="padding:.6rem 1.25rem;font-size:.75rem;color:#64748b;white-space:nowrap;">
                            {{ $log->created_at?->diffForHumans() }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding:3rem;text-align:center;color:#64748b;font-size:.85rem;">
                            No AI logs for this school yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
