@extends('central.superadmin.layouts.app')
@section('heading', 'Module Access')
@section('subheading', 'Grant or revoke optional modules per school — independent of their subscription plan.')

@section('content')

@php
    $__isSuperAdmin = auth('admin')->user()?->isSuperAdmin() ?? false;
@endphp

{{-- ── Toast notification ──────────────────────────────────────────── --}}
<div id="toast" style="
    position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;
    min-width:260px;max-width:380px;padding:.85rem 1.1rem;
    background:#111118;border:1px solid rgba(52,200,142,.3);
    border-radius:12px;color:#e8e8f0;font-size:.82rem;font-family:inherit;
    display:flex;align-items:center;gap:.6rem;
    transform:translateY(80px);opacity:0;transition:all .3s cubic-bezier(.22,1,.36,1);
    box-shadow:0 8px 32px rgba(0,0,0,.5);
    pointer-events:none;">
    <svg id="toast-icon" class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
    </svg>
    <span id="toast-msg">Done.</span>
</div>

@unless($__isSuperAdmin)
<div class="rounded-xl px-4 py-3 mb-4 flex items-center gap-2.5" style="background:rgba(245,166,35,.06);border:1px solid rgba(245,166,35,.18)">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="#f5a623" viewBox="0 0 24 24" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <p class="font-mono text-[10px]" style="color:#f5a623">
        Read-only view — toggling modules, bulk actions, AI tiers and add-on edits require full Super Admin access.
    </p>
</div>
@endunless

{{-- ── Header actions ───────────────────────────────────────────────── --}}
<div class="flex items-center justify-between mb-5 gap-4">
    {{-- Search + filter --}}
    <form method="GET" action="{{ route('superadmin.module-access.index') }}"
          class="flex items-center gap-2 flex-1">
        <input type="text" name="search" value="{{ $search }}"
            placeholder="Search school name or email…"
            class="flex-1 px-3 py-1.5 rounded-lg text-xs outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0;max-width:280px"
            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
            onblur="this.style.borderColor='rgba(255,255,255,.08)'">
        <select name="filter"
            class="px-3 py-1.5 rounded-lg text-xs outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.08);color:#e8e8f0"
            onchange="this.form.submit()">
            <option value="" {{ ! $filter ? 'selected' : '' }}>All Status</option>
            <option value="active"    {{ $filter === 'active'    ? 'selected' : '' }}>Active</option>
            <option value="suspended" {{ $filter === 'suspended' ? 'selected' : '' }}>Suspended</option>
        </select>
        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-medium"
            style="background:rgba(52,200,142,.12);border:1px solid rgba(52,200,142,.2);color:#34c88e">
            Filter
        </button>
        @if($search || $filter)
        <a href="{{ route('superadmin.module-access.index') }}"
           class="px-3 py-1.5 rounded-lg text-xs" style="color:#6b6b80">
            Clear
        </a>
        @endif
    </form>

    <div class="font-mono text-[10px]" style="color:#6b6b80">
        {{ $tenants->count() }} school{{ $tenants->count() !== 1 ? 's' : '' }}
    </div>
</div>

{{-- ── Legend ───────────────────────────────────────────────────────── --}}
<div class="flex items-center gap-4 mb-4 flex-wrap">
    <div class="flex items-center gap-1.5">
        <div class="w-4 h-4 rounded flex items-center justify-center" style="background:rgba(52,200,142,.15);border:1px solid rgba(52,200,142,.3)">
            <svg class="w-2.5 h-2.5" fill="none" stroke="#34c88e" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </div>
        <span class="font-mono text-[9px]" style="color:#6b6b80">via plan (locked)</span>
    </div>
    <div class="flex items-center gap-1.5">
        <div class="w-4 h-4 rounded" style="background:rgba(139,92,246,.15);border:1px solid rgba(139,92,246,.3)">
            <div class="w-full h-full flex items-center justify-center">
                <svg class="w-2.5 h-2.5" fill="none" stroke="#8b5cf6" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
        </div>
        <span class="font-mono text-[9px]" style="color:#6b6b80">override (click to revoke)</span>
    </div>
    <div class="flex items-center gap-1.5">
        <div class="w-4 h-4 rounded" style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08)"></div>
        <span class="font-mono text-[9px]" style="color:#6b6b80">not enabled (click to grant)</span>
    </div>
    <div class="flex items-center gap-1.5 ml-auto">
        <span class="font-mono text-[9px] px-2 py-0.5 rounded-full"
            style="background:rgba(99,102,241,.1);border:1px solid rgba(99,102,241,.2);color:#818cf8">
            ✦ AI Tier
        </span>
        <span class="font-mono text-[9px]" style="color:#6b6b80">— selector replaces individual AI toggles</span>
    </div>
</div>

{{-- ── Main grid ────────────────────────────────────────────────────── --}}
@if($tenants->isEmpty())
<div class="rounded-xl p-12 text-center" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <p class="font-mono text-xs" style="color:#6b6b80">No schools found.</p>
</div>
@else
<div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <div class="overflow-x-auto">
        <table style="width:100%;border-collapse:collapse;min-width:800px">
            <thead>
                <tr style="border-bottom:1px solid rgba(255,255,255,.07)">
                    <th style="padding:.75rem 1.25rem;text-align:left;font-family:monospace;font-size:.65rem;color:#6b6b80;text-transform:uppercase;letter-spacing:.08em;font-weight:600;min-width:220px">
                        School
                    </th>
                    @foreach($modules as $slug => [$label])
                    <th style="padding:.75rem .75rem;text-align:center;font-family:monospace;font-size:.6rem;color:#6b6b80;text-transform:uppercase;letter-spacing:.06em;font-weight:600;white-space:nowrap">
                        <div class="flex flex-col items-center gap-1">
                            <span>{{ $label }}</span>
                            {{-- Bulk actions --}}
                            @if($__isSuperAdmin)
                            <div class="flex gap-1 mt-0.5">
                                <button onclick="bulkAction('{{ $slug }}','grant')"
                                    title="Grant to all schools"
                                    class="px-1.5 py-0.5 rounded text-[8px] font-mono transition-all"
                                    style="background:rgba(52,200,142,.08);border:1px solid rgba(52,200,142,.15);color:#34c88e"
                                    onmouseover="this.style.background='rgba(52,200,142,.18)'"
                                    onmouseout="this.style.background='rgba(52,200,142,.08)'">
                                    all ↓
                                </button>
                                <button onclick="bulkAction('{{ $slug }}','revoke')"
                                    title="Revoke override from all"
                                    class="px-1.5 py-0.5 rounded text-[8px] font-mono transition-all"
                                    style="background:rgba(255,77,77,.06);border:1px solid rgba(255,77,77,.15);color:#ff6b6b"
                                    onmouseover="this.style.background='rgba(255,77,77,.15)'"
                                    onmouseout="this.style.background='rgba(255,77,77,.06)'">
                                    revoke
                                </button>
                            </div>
                            @endif
                        </div>
                    </th>
                    @endforeach

                    {{-- AI Tier column --}}
                    <th style="padding:.75rem .75rem;text-align:center;font-family:monospace;font-size:.6rem;font-weight:600;white-space:nowrap;min-width:130px;border-left:1px solid rgba(99,102,241,.12)">
                        <div class="flex flex-col items-center gap-1">
                            <span style="color:#818cf8">✦ AI TIER</span>
                            <span class="font-normal normal-case text-[9px]" style="color:#475569;letter-spacing:0">
                                None / Starter / Pro / Unlimited
                            </span>
                        </div>
                    </th>

                    <th style="padding:.75rem 1rem;text-align:center;font-family:monospace;font-size:.6rem;color:#6b6b80;text-transform:uppercase;letter-spacing:.06em">
                        Actions
                    </th>
                </tr>
            </thead>
            <tbody>
                @foreach($tenants as $i => $tenant)
                @php
                    $tenantPlanFeatures = $planFeatureCache[$tenant->plan] ?? [];
                    $tenantOverrides    = $allOverrides->get($tenant->id, collect())->pluck('feature')->toArray();
                    $rowBg = $i % 2 === 0 ? 'transparent' : 'rgba(255,255,255,.015)';
                @endphp
                <tr style="background:{{ $rowBg }};border-bottom:1px solid rgba(255,255,255,.04);transition:background .1s"
                    onmouseover="this.style.background='rgba(52,200,142,.03)'"
                    onmouseout="this.style.background='{{ $rowBg }}'">

                    {{-- School Info --}}
                    <td style="padding:.75rem 1.25rem">
                        <div class="flex items-center gap-2.5">
                            @if($tenant->system_logo)
                                <img src="{{ $tenant->system_logo }}" alt=""
                                    class="w-7 h-7 rounded-lg object-cover flex-shrink-0"
                                    style="border:1px solid rgba(255,255,255,.08)">
                            @else
                                <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0"
                                    style="background:rgba(52,200,142,.08);border:1px solid rgba(52,200,142,.15)">
                                    <span class="font-mono font-bold text-[9px]" style="color:#34c88e">
                                        {{ strtoupper(substr($tenant->name, 0, 2)) }}
                                    </span>
                                </div>
                            @endif
                            <div>
                                <a href="{{ route('superadmin.schools.show', $tenant) }}"
                                   class="text-xs font-semibold hover:underline"
                                   style="color:#e8e8f0;text-decoration:none"
                                   onmouseover="this.style.color='#34c88e'"
                                   onmouseout="this.style.color='#e8e8f0'">
                                    {{ $tenant->name }}
                                </a>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="font-mono text-[9px]" style="color:#6b6b80">
                                        {{ $tenant->subdomain }}
                                    </span>
                                    <span class="font-mono text-[8px] px-1.5 py-0.5 rounded-full"
                                        style="background:{{ $tenant->status === 'active' ? 'rgba(52,200,142,.1)' : 'rgba(255,77,77,.1)' }};
                                               color:{{ $tenant->status === 'active' ? '#34c88e' : '#ff6b6b' }};
                                               border:1px solid {{ $tenant->status === 'active' ? 'rgba(52,200,142,.2)' : 'rgba(255,77,77,.2)' }}">
                                        {{ $tenant->status }}
                                    </span>
                                    <span class="font-mono text-[8px] px-1.5 py-0.5 rounded-full"
                                        style="background:rgba(255,255,255,.05);color:#475569;border:1px solid rgba(255,255,255,.06)">
                                        {{ $tenant->plan ?? 'no plan' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </td>

                    {{-- Module toggle cells --}}
                    @foreach($modules as $slug => [$label])
                    @php
                        $inPlan   = in_array($slug, $tenantPlanFeatures, true);
                        $override = in_array($slug, $tenantOverrides, true);
                        $enabled  = $inPlan || $override;
                    @endphp
                    <td style="padding:.5rem .75rem;text-align:center">
                        <button
                            data-tenant="{{ $tenant->id }}"
                            data-feature="{{ $slug }}"
                            data-in-plan="{{ $inPlan ? 'true' : 'false' }}"
                            @if($__isSuperAdmin) onclick="toggleModule(this)" @endif
                            title="{{ $inPlan
                                ? 'Included in plan — change plan to remove'
                                : ($override
                                    ? ($__isSuperAdmin ? 'Click to revoke override' : 'Override granted (read-only)')
                                    : ($__isSuperAdmin ? 'Click to grant access' : 'Not enabled (read-only)')) }}"
                            class="module-toggle w-7 h-7 rounded-lg flex items-center justify-center mx-auto transition-all"
                            style="
                                {{ $inPlan
                                    ? 'background:rgba(52,200,142,.12);border:1px solid rgba(52,200,142,.25);cursor:default'
                                    : ($override
                                        ? 'background:rgba(139,92,246,.15);border:1px solid rgba(139,92,246,.3);cursor:'.($__isSuperAdmin ? 'pointer' : 'default')
                                        : 'background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);cursor:'.($__isSuperAdmin ? 'pointer' : 'default'))
                                }}
                            "
                            {{ ($inPlan || ! $__isSuperAdmin) ? 'disabled' : '' }}>

                            @if($enabled)
                            <svg class="w-3.5 h-3.5" fill="none" stroke="{{ $inPlan ? '#34c88e' : '#8b5cf6' }}"
                                viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            @else
                            <svg class="w-3 h-3" fill="none" stroke="#374151" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            @endif
                        </button>
                    </td>
                    @endforeach

                    {{-- AI Tier selector --}}
                    @php
                        $aiInfo    = $aiTierMap[$tenant->id] ?? ['effective' => 'none', 'plan' => 'none'];
                        $aiCurrent = $aiInfo['effective'];
                        $aiPlan    = $aiInfo['plan'];

                        $tierColors = [
                            'none'      => ['rgba(255,255,255,.03)', 'rgba(255,255,255,.08)', '#6b6b80'],
                            'starter'   => ['rgba(16,185,129,.08)',  'rgba(16,185,129,.25)',  '#10b981'],
                            'pro'       => ['rgba(59,130,246,.1)',   'rgba(59,130,246,.3)',   '#3b82f6'],
                            'unlimited' => ['rgba(139,92,246,.12)',  'rgba(139,92,246,.3)',   '#8b5cf6'],
                        ];
                        [$tierBg, $tierBorder, $tierColor] = $tierColors[$aiCurrent];
                    @endphp
                    <td style="padding:.5rem .75rem;text-align:center;border-left:1px solid rgba(99,102,241,.08)">
                        <div class="flex flex-col items-center gap-1">
                            <select
                                class="ai-tier-select"
                                data-tenant="{{ $tenant->id }}"
                                data-plan-tier="{{ $aiPlan }}"
                                @if($__isSuperAdmin) onchange="setAiTier(this)" @else disabled @endif
                                style="
                                    background:{{ $tierBg }};
                                    border:1px solid {{ $tierBorder }};
                                    color:{{ $tierColor }};
                                    font-family:monospace;font-size:.65rem;font-weight:600;
                                    padding:.3rem .45rem;border-radius:8px;cursor:{{ $__isSuperAdmin ? 'pointer' : 'default' }};
                                    outline:none;min-width:90px;text-align:center;
                                    {{ $__isSuperAdmin ? '' : 'opacity:.85;' }}
                                ">
                                <option value="none"      {{ $aiCurrent === 'none'      ? 'selected' : '' }}>None</option>
                                <option value="starter"   {{ $aiCurrent === 'starter'   ? 'selected' : '' }}>Starter</option>
                                <option value="pro"       {{ $aiCurrent === 'pro'       ? 'selected' : '' }}>Pro</option>
                                <option value="unlimited" {{ $aiCurrent === 'unlimited' ? 'selected' : '' }}>Unlimited</option>
                            </select>
                            @if($aiPlan !== 'none')
                                <span class="font-mono text-[8px]" style="color:#475569">plan: {{ $aiPlan }}</span>
                            @endif
                        </div>
                    </td>

                    {{-- Edit / View link --}}
                    <td style="padding:.5rem 1rem;text-align:center">
                        <a href="{{ $__isSuperAdmin ? route('superadmin.schools.edit', $tenant) : route('superadmin.schools.show', $tenant) }}"
                           title="{{ $__isSuperAdmin ? 'Edit school' : 'View school' }}"
                           class="inline-flex items-center justify-center w-7 h-7 rounded-lg transition-all"
                           style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);color:#6b6b80"
                           onmouseover="this.style.borderColor='rgba(52,200,142,.3)';this.style.color='#34c88e'"
                           onmouseout="this.style.borderColor='rgba(255,255,255,.08)';this.style.color='#6b6b80'">
                            @if($__isSuperAdmin)
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            @else
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            @endif
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- ════════════════════════════════════════════════════════════════════════════
     PAID ADD-ONS OVERVIEW
     Shows which schools have which add-ons active (manually granted or purchased)
     ══════════════════════════════════════════════════════════════════════════ --}}
<div class="mt-10">

    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="font-head font-semibold text-sm" style="color:#e8e8f0">Paid Add-ons</h2>
            <p class="font-mono text-[10px] mt-0.5" style="color:#6b6b80">
                Health, Inventory add-ons — purchased or manually granted per school.
                <span style="color:#818cf8">AI access is controlled by the ✦ AI Tier column above.</span>
            </p>
        </div>
        @if($__isSuperAdmin)
        <a href="{{ route('superadmin.addons.index') }}"
            class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
            style="border:1px solid rgba(99,102,241,.2);color:#818cf8"
            onmouseover="this.style.background='rgba(99,102,241,.08)'" onmouseout="this.style.background=''">
            Edit Add-on Catalog →
        </a>
        @endif
    </div>

    @if($tenants->isEmpty())
        <div class="rounded-xl p-8 text-center" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <p class="font-mono text-xs" style="color:#6b6b80">No schools found.</p>
        </div>
    @else
    <div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <div class="overflow-x-auto">
            <table style="width:100%;border-collapse:collapse;min-width:600px">
                <thead>
                    <tr style="border-bottom:1px solid rgba(255,255,255,.07)">
                        <th style="padding:.75rem 1.25rem;text-align:left;font-family:monospace;font-size:.6rem;color:#6b6b80;text-transform:uppercase;letter-spacing:.08em;font-weight:600;min-width:220px">
                            School
                        </th>
                        @foreach($addonCatalog as $addon)
                        <th style="padding:.75rem .75rem;text-align:center;font-family:monospace;font-size:.6rem;color:#6b6b80;text-transform:uppercase;letter-spacing:.06em;font-weight:600;white-space:nowrap">
                            {{ $addon->name }}
                            @if($addon->badge)
                                <span class="block text-[8px] mt-0.5 font-normal normal-case tracking-normal"
                                    style="color:#475569">{{ $addon->badge }}</span>
                            @endif
                        </th>
                        @endforeach
                        <th style="padding:.75rem 1rem;text-align:center;font-family:monospace;font-size:.6rem;color:#6b6b80;text-transform:uppercase;letter-spacing:.06em">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tenants as $i => $tenant)
                    @php
                        $tenantActiveAddons = $allTenantAddons->get($tenant->id, collect())->pluck('addon_slug')->toArray();
                        $rowBg = $i % 2 === 0 ? 'transparent' : 'rgba(255,255,255,.015)';
                    @endphp
                    <tr style="background:{{ $rowBg }};border-bottom:1px solid rgba(255,255,255,.04)"
                        onmouseover="this.style.background='rgba(99,102,241,.03)'"
                        onmouseout="this.style.background='{{ $rowBg }}'">

                        {{-- School Info --}}
                        <td style="padding:.75rem 1.25rem">
                            <div class="flex items-center gap-2.5">
                                @if($tenant->system_logo)
                                    <img src="{{ $tenant->system_logo }}" alt=""
                                        class="w-7 h-7 rounded-lg object-cover flex-shrink-0"
                                        style="border:1px solid rgba(255,255,255,.08)">
                                @else
                                    <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0"
                                        style="background:rgba(99,102,241,.08);border:1px solid rgba(99,102,241,.15)">
                                        <span class="font-mono font-bold text-[9px]" style="color:#818cf8">
                                            {{ strtoupper(substr($tenant->name, 0, 2)) }}
                                        </span>
                                    </div>
                                @endif
                                <div>
                                    <a href="{{ route('superadmin.schools.show', $tenant) }}"
                                       class="text-xs font-semibold" style="color:#e8e8f0;text-decoration:none"
                                       onmouseover="this.style.color='#818cf8'" onmouseout="this.style.color='#e8e8f0'">
                                        {{ $tenant->name }}
                                    </a>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="font-mono text-[9px]" style="color:#6b6b80">{{ $tenant->subdomain }}</span>
                                        <span class="font-mono text-[8px] px-1 py-0.5 rounded-full"
                                            style="background:rgba(255,255,255,.05);color:#475569">{{ $tenant->plan ?? 'no plan' }}</span>
                                    </div>
                                </div>
                            </div>
                        </td>

                        {{-- Add-on cells --}}
                        @foreach($addonCatalog as $addon)
                        @php $hasAddon = in_array($addon->slug, $tenantActiveAddons, true); @endphp
                        <td style="padding:.5rem .75rem;text-align:center">
                            <div class="inline-flex items-center justify-center w-7 h-7 rounded-lg mx-auto"
                                title="{{ $hasAddon ? 'Active — ' . $addon->name : 'Not active' }}"
                                style="{{ $hasAddon
                                    ? 'background:rgba(99,102,241,.15);border:1px solid rgba(99,102,241,.3)'
                                    : 'background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07)' }}">
                                @if($hasAddon)
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="#818cf8" viewBox="0 0 24 24" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                @else
                                    <svg class="w-3 h-3" fill="none" stroke="#2d2d3f" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/>
                                    </svg>
                                @endif
                            </div>
                        </td>
                        @endforeach

                        {{-- Edit / View school add-ons --}}
                        <td style="padding:.5rem 1rem;text-align:center">
                            <a href="{{ $__isSuperAdmin ? route('superadmin.schools.edit', $tenant) : route('superadmin.schools.show', $tenant) }}"
                               title="{{ $__isSuperAdmin ? 'Edit school add-ons' : 'View school' }}"
                               class="inline-flex items-center justify-center w-7 h-7 rounded-lg transition-all"
                               style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);color:#6b6b80"
                               onmouseover="this.style.borderColor='rgba(99,102,241,.3)';this.style.color='#818cf8'"
                               onmouseout="this.style.borderColor='rgba(255,255,255,.08)';this.style.color='#6b6b80'">
                                @if($__isSuperAdmin)
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                                @else
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                @endif
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Legend --}}
    <div class="flex items-center gap-4 mt-3">
        <div class="flex items-center gap-1.5">
            <div class="w-4 h-4 rounded flex items-center justify-center"
                style="background:rgba(99,102,241,.15);border:1px solid rgba(99,102,241,.3)">
                <svg class="w-2.5 h-2.5" fill="none" stroke="#818cf8" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <span class="font-mono text-[9px]" style="color:#6b6b80">active (manual or purchased)</span>
        </div>
        <div class="flex items-center gap-1.5">
            <div class="w-4 h-4 rounded"
                style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07)"></div>
            <span class="font-mono text-[9px]" style="color:#6b6b80">not active</span>
        </div>
        <span class="font-mono text-[9px] ml-2" style="color:#475569">
            @if($__isSuperAdmin)
                To grant or revoke — use the edit button on each row.
            @else
                Read-only — ask a Super Admin to grant or revoke add-ons.
            @endif
        </span>
    </div>
    @endif
</div>

<script>
const TOGGLE_URL   = @json(route('superadmin.module-access.toggle'));
const BULK_URL     = @json(route('superadmin.module-access.bulk'));
const AI_TIER_URL  = @json(route('superadmin.module-access.set-ai-tier'));
const CSRF         = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

// ── AI Tier tier colors (keyed by tier name) ─────────────────────────────
const TIER_STYLE = {
    none:      { bg: 'rgba(255,255,255,.03)', border: 'rgba(255,255,255,.08)', color: '#6b6b80' },
    starter:   { bg: 'rgba(16,185,129,.08)',  border: 'rgba(16,185,129,.25)',  color: '#10b981' },
    pro:       { bg: 'rgba(59,130,246,.1)',   border: 'rgba(59,130,246,.3)',   color: '#3b82f6' },
    unlimited: { bg: 'rgba(139,92,246,.12)',  border: 'rgba(139,92,246,.3)',   color: '#8b5cf6' },
};

function setAiTier(select) {
    const tenantId = select.dataset.tenant;
    const planTier = select.dataset.planTier;
    const tier     = select.value;

    const tierOrder = { none: 0, starter: 1, pro: 2, unlimited: 3 };
    if (tierOrder[tier] < tierOrder[planTier]) {
        showToast(`Cannot set below plan's AI tier (${planTier}).`, 'warn');
        select.value = planTier; // revert
        return;
    }

    select.disabled = true;

    fetch(AI_TIER_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: JSON.stringify({ tenant_id: tenantId, tier }),
    })
    .then(r => r.json().then(data => ({ ok: r.ok, data })))
    .then(({ ok, data }) => {
        if (ok) {
            // Restyle the select to match the new tier
            const s = TIER_STYLE[tier] || TIER_STYLE.none;
            select.style.background = s.bg;
            select.style.borderColor = s.border;
            select.style.color = s.color;
            showToast(data.message);
        } else {
            showToast(data.message || 'Failed to set AI tier.', 'warn');
            select.value = data.tier || planTier; // revert to server-returned tier
        }
    })
    .catch(() => showToast('Request failed.', 'error'))
    .finally(() => { select.disabled = false; });
}

// ── Toggle a single module for a school ──────────────────────────────────
function toggleModule(btn) {
    if (btn.dataset.inPlan === 'true') return; // locked

    const tenantId = btn.dataset.tenant;
    const feature  = btn.dataset.feature;

    btn.disabled = true;
    btn.style.opacity = '.5';

    fetch(TOGGLE_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: JSON.stringify({ tenant_id: tenantId, feature }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.source === 'plan') {
            showToast(data.message, 'warn');
        } else {
            updateToggleUI(btn, data.enabled, data.source);
            showToast(data.message);
        }
    })
    .catch(() => showToast('Request failed. Please try again.', 'error'))
    .finally(() => { btn.disabled = (btn.dataset.inPlan === 'true'); btn.style.opacity = '1'; });
}

function updateToggleUI(btn, enabled, source) {
    if (enabled && source === 'override') {
        btn.style.cssText = 'background:rgba(139,92,246,.15);border:1px solid rgba(139,92,246,.3);cursor:pointer;width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;margin:0 auto;transition:all .15s';
        btn.innerHTML = `<svg style="width:14px;height:14px" fill="none" stroke="#8b5cf6" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`;
    } else {
        btn.style.cssText = 'background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);cursor:pointer;width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;margin:0 auto;transition:all .15s';
        btn.innerHTML = `<svg style="width:12px;height:12px" fill="none" stroke="#374151" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>`;
    }
}

// ── Bulk action (grant / revoke entire column) ────────────────────────────
function bulkAction(feature, action) {
    const label     = feature.replace(/_/g, ' ');
    const confirmMsg = action === 'grant'
        ? `Grant "${label}" access to ALL schools? (Schools with this in their plan are unchanged.)`
        : `Revoke the "${label}" override from all schools? (Plan-included access is unchanged.)`;

    if (! confirm(confirmMsg)) return;

    fetch(BULK_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: JSON.stringify({ feature, action }),
    })
    .then(r => r.json())
    .then(data => {
        showToast(data.message);
        // Reload to reflect changes across all rows
        setTimeout(() => window.location.reload(), 1200);
    })
    .catch(() => showToast('Bulk action failed.', 'error'));
}

// ── Toast ─────────────────────────────────────────────────────────────────
let toastTimer;
function showToast(msg, type = 'success') {
    const toast = document.getElementById('toast');
    const icon  = document.getElementById('toast-icon');
    const text  = document.getElementById('toast-msg');

    text.textContent = msg;

    const colors = {
        success: { border: 'rgba(52,200,142,.3)', icon: '#34c88e', path: 'M5 13l4 4L19 7' },
        warn:    { border: 'rgba(249,115,22,.3)', icon: '#f97316', path: 'M12 9v2m0 4h.01M4.93 19h14.14a2 2 0 001.74-3L13.74 4a2 2 0 00-3.48 0L3.19 16a2 2 0 001.74 3z' },
        error:   { border: 'rgba(255,77,77,.3)',  icon: '#ff4d4d', path: 'M6 18L18 6M6 6l12 12' },
    };
    const c = colors[type] || colors.success;
    toast.style.borderColor = c.border;
    icon.setAttribute('stroke', c.icon);
    icon.querySelector('path').setAttribute('d', c.path);

    toast.style.transform = 'translateY(0)';
    toast.style.opacity   = '1';

    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.style.transform = 'translateY(80px)';
        toast.style.opacity   = '0';
    }, 3000);
}
</script>

@endsection
