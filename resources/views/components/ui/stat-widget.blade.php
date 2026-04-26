{{--
    <x-ui.stat-widget>
        Usage:
            <x-ui.stat-widget
                label="Total Students"
                value="1,248"
                trend="+12%"
                trendLabel="from last month"
                trendUp=true
                icon="bi-people-fill"
                iconColor="#06B6D4"
                href="{{ url('admin/students') }}"
            />

        Props:
            label       – metric name
            value       – the big number / text
            trend       – e.g. '+12%'
            trendLabel  – e.g. 'from last month'
            trendUp     – bool (green arrow) or false (red arrow)
            icon        – Bootstrap Icon class
            iconColor   – hex/css colour for the icon square
            href        – URL for the "View Details" button (optional)
            btnLabel    – button text (default: 'View Details')
--}}
@props([
    'label'      => 'Metric',
    'value'      => '0',
    'trend'      => null,
    'trendLabel' => 'from last month',
    'trendUp'    => true,
    'icon'       => 'bi-bar-chart-fill',
    'iconColor'  => '#06B6D4',
    'href'       => null,
    'btnLabel'   => 'View Details',
])

{{-- Derive a lighter icon background from iconColor --}}
@php
    $trendColor = $trendUp ? '#22c55e' : '#ef4444';
    $trendIcon  = $trendUp ? 'bi-arrow-up-right' : 'bi-arrow-down-right';
@endphp

<div {{ $attributes->class([
    'group relative flex flex-col gap-4',
    'rounded-2xl overflow-hidden',
    'bg-white/15 dark:bg-black/35',
    'backdrop-blur-md',
    'border border-white/20 dark:border-white/10',
    'shadow-glass',
    'p-5',
    'transition-all duration-300 hover:-translate-y-1 hover:shadow-glass-lg',
]) }}>

    {{-- Corner glow orb --}}
    <div class="pointer-events-none absolute -top-8 -right-8 w-28 h-28 rounded-full blur-2xl opacity-40 transition-opacity duration-300 group-hover:opacity-70"
         style="background: radial-gradient(circle, {{ $iconColor }}55, transparent 70%);"></div>

    {{-- Icon + label row --}}
    <div class="flex items-start justify-between gap-3">
        {{-- Icon box --}}
        <div class="flex-shrink-0 w-12 h-12 rounded-xl flex items-center justify-center text-xl border border-white/20 shadow-inner"
             style="background: {{ $iconColor }}22; color: {{ $iconColor }}; border-color: {{ $iconColor }}33;">
            <i class="bi {{ $icon }}"></i>
        </div>

        {{-- Trend badge --}}
        @if($trend)
            <div class="flex items-center gap-1 px-2 py-1 rounded-lg text-xs font-semibold backdrop-blur-sm"
                 style="background: {{ $trendColor }}22; color: {{ $trendColor }}; border: 1px solid {{ $trendColor }}33;">
                <i class="bi {{ $trendIcon }} text-xs"></i>
                <span>{{ $trend }}</span>
            </div>
        @endif
    </div>

    {{-- Value --}}
    <div class="flex flex-col gap-0.5">
        <div class="text-3xl font-bold text-white tracking-tight leading-none tabular-nums">
            {{ $value }}
        </div>
        <div class="text-sm font-medium text-white/60">{{ $label }}</div>
        @if($trend)
            <div class="text-xs text-white/40 mt-0.5">{{ $trend }} {{ $trendLabel }}</div>
        @endif
    </div>

    {{-- View Details button --}}
    @if($href)
        <a href="{{ $href }}"
           class="mt-auto block w-full text-center py-2 px-4 rounded-xl text-xs font-bold uppercase tracking-wider text-white
                  transition-all duration-200 hover:-translate-y-px hover:shadow-lg active:scale-[0.98]"
           style="background: linear-gradient(135deg, #0D9488 0%, #06B6D4 100%);">
            {{ $btnLabel }}
        </a>
    @endif
</div>
