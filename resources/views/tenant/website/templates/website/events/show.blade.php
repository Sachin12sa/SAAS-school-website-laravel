@extends('tenant.website.templates.website.layouts.app')
@section('title', $event->title . ' — Events')

@section('content')

    {{-- Banner --}}
    <div class="bg-navy py-16 px-6 relative overflow-hidden">
        <div class="absolute inset-0 page-banner-overlay opacity-60"></div>
        <div class="max-w-4xl mx-auto relative">
            <nav class="flex items-center gap-2 text-xs text-white/40 mb-5 font-medium">
                <a href="{{ route('tenant.home') }}" class="hover:text-white transition-colors">Home</a>
                <span>/</span>
                <a href="{{ route('events.index') }}" class="hover:text-white transition-colors">Events</a>
                <span>/</span>
                <span class="text-white/60 truncate max-w-xs">{{ Str::limit($event->title, 40) }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-3 mb-4">
                <span class="text-[11px] font-bold uppercase tracking-wider px-3 py-1.5 rounded-full border
                             {{ $event->status === 'ongoing' ? 'bg-gold/20 text-gold-light border-gold/30' : 'bg-white/10 text-white/60 border-white/20' }}">
                    {{ ucfirst($event->status) }}
                </span>
                <time class="text-white/50 text-sm flex items-center gap-1.5">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    {{ $event->start_date->format('F d, Y') }}
                    @if ($event->end_date && !$event->start_date->isSameDay($event->end_date))
                        – {{ $event->end_date->format('F d, Y') }}
                    @endif
                </time>
            </div>

            <h1 class="font-display text-4xl md:text-5xl font-bold text-white leading-tight">{{ $event->title }}</h1>
            @if ($event->venue)
                <p class="text-white/60 mt-4 flex items-center gap-2 text-[15px]">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    {{ $event->venue }}
                </p>
            @endif
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-6 py-14">

        @if ($event->featured_image)
            <div class="rounded-2xl overflow-hidden mb-10 shadow-xl ring-1 ring-gray-100">
                <img src="{{ url($event->featured_image) }}" alt="{{ $event->title }}"
                     class="w-full object-cover max-h-[460px]" loading="eager" width="896" height="460">
            </div>
        @endif

        {{-- Event meta card --}}
        <div class="bg-navy/[0.04] border border-navy/[0.10] rounded-2xl p-7 mb-10 grid sm:grid-cols-3 gap-6">
            @foreach ([
                ['Date',  $event->start_date->format('l, F d, Y'), '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>'],
                ['Time',  $event->start_date->format('g:i A') . ($event->end_date ? ' – ' . $event->end_date->format('g:i A') : ''), '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'],
            ] as [$label, $val, $svg])
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-navy flex items-center justify-center flex-shrink-0 text-gold">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">{!! $svg !!}</svg>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gold mb-1">{{ $label }}</p>
                        <p class="font-semibold text-navy text-sm">{{ $val }}</p>
                    </div>
                </div>
            @endforeach
            @if ($event->venue)
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-navy flex items-center justify-center flex-shrink-0 text-gold">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gold mb-1">Venue</p>
                        <p class="font-semibold text-navy text-sm">{{ $event->venue }}</p>
                    </div>
                </div>
            @endif
        </div>

        @if ($event->description)
            <div class="prose prose-lg max-w-none text-gray-700 leading-relaxed
                        [&>p]:mb-5 [&>p]:text-[16px] [&>p]:leading-[1.8]
                        [&>h2]:font-display [&>h2]:text-2xl [&>h2]:text-navy [&>h2]:font-bold [&>h2]:mt-8 [&>h2]:mb-4
                        [&>ul]:list-disc [&>ul]:pl-6 [&>ul]:mb-5
                        [&>img]:rounded-xl [&>img]:shadow-md [&>img]:my-6">
                {!! $event->description !!}
            </div>
        @endif

        @include('tenant.website.partials.event-gallery')

        <div class="mt-10 pt-8 border-t border-gray-100">
            <a href="{{ route('events.index') }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-navy hover:text-gold
                      transition-colors border border-gray-200 rounded-xl px-5 py-2.5 hover:border-gold">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Back to all events
            </a>
        </div>
    </div>

@endsection
