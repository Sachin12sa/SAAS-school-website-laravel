@extends('tenant.website.layouts.app')
@section('title', $event->title . ' — Events')

@section('content')

    <div class="bg-navy py-14 px-6">
        <div class="max-w-4xl mx-auto">
            <div class="flex flex-wrap items-center gap-4 mb-4">
                <span class="text-xs font-bold uppercase tracking-wider px-2.5 py-1 rounded {{ $event->status === 'upcoming' ? 'bg-gold/20 text-gold' : 'bg-white/10 text-white/60' }}">
                    {{ ucfirst($event->status) }}
                </span>
                <span class="text-white/50 text-sm">
                    {{ $event->start_date->format('F d, Y') }}
                    @if ($event->end_date && !$event->start_date->isSameDay($event->end_date))
                        – {{ $event->end_date->format('F d, Y') }}
                    @endif
                </span>
            </div>
            <h1 class="font-display text-4xl md:text-5xl font-bold text-white leading-tight">{{ $event->title }}</h1>
            @if ($event->venue)
                <p class="text-white/60 mt-4 flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    {{ $event->venue }}
                </p>
            @endif
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-6 py-14">

        {{-- Featured image --}}
        @if ($event->featured_image)
            <div class="rounded-2xl overflow-hidden mb-10 shadow-lg">
                <img src="{{ asset($event->featured_image) }}" alt="{{ $event->title }}" class="w-full object-cover max-h-[460px]">
            </div>
        @endif

        {{-- Event meta card --}}
        <div class="bg-navy-mid/5 border border-navy/10 rounded-xl p-6 mb-10 grid sm:grid-cols-3 gap-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gold mb-1">Date</p>
                <p class="font-semibold text-navy">{{ $event->start_date->format('l, F d, Y') }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gold mb-1">Time</p>
                <p class="font-semibold text-navy">{{ $event->start_date->format('g:i A') }}
                    @if ($event->end_date) – {{ $event->end_date->format('g:i A') }} @endif
                </p>
            </div>
            @if ($event->venue)
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gold mb-1">Venue</p>
                <p class="font-semibold text-navy">{{ $event->venue }}</p>
            </div>
            @endif
        </div>

        {{-- Description --}}
        @if ($event->description)
            <div class="prose prose-lg max-w-none text-gray-700 leading-relaxed [&>p]:mb-5">
                {!! $event->description !!}
            </div>
        @endif

        <div class="mt-10 pt-8 border-t border-gray-100">
            <a href="{{ route('events.index') }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-gold hover:text-gold-light transition-colors">
                ← Back to all events
            </a>
        </div>
    </div>

@endsection
