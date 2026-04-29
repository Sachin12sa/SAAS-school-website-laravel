@extends('tenant.website.layouts.app')
@section('title', 'Events — ' . ($settings['school_name'] ?? ''))

@section('content')

    <div class="bg-navy py-20 px-6 relative overflow-hidden">
        <div class="absolute inset-0 page-banner-overlay opacity-50"></div>
        <div class="max-w-7xl mx-auto relative">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">Events</p>
            <h1 class="font-display text-5xl font-bold text-white">School <em class="italic text-gold-light">calendar</em></h1>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-16">

        @if ($upcoming->count())
            <h2 class="font-display text-2xl font-bold text-navy mb-7" data-animate>Upcoming Events</h2>
            <div class="space-y-4 mb-16">
                @foreach ($upcoming as $idx => $event)
                    <a href="{{ route('events.show', $event->slug) }}"
                       data-animate data-animate-delay="{{ min($idx * 60, 400) }}"
                       class="group bg-white border border-gray-100 rounded-2xl p-5 sm:p-6
                              grid grid-cols-[68px_1fr_auto] items-center gap-5 sm:gap-7
                              hover:translate-x-1 hover:shadow-lg hover:border-navy/10
                              transition-all duration-200">
                        <div class="bg-navy rounded-xl py-3 px-2 text-center text-white flex-shrink-0">
                            <div class="font-display text-2xl font-bold leading-none">{{ $event->start_date->format('d') }}</div>
                            <div class="text-[10px] font-bold uppercase tracking-widest text-gold-light mt-1.5">{{ $event->start_date->format('M') }}</div>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-semibold text-navy text-[16px] mb-2 truncate">{{ $event->title }}</h3>
                            <div class="flex gap-4 flex-wrap">
                                @if ($event->venue)
                                    <span class="flex items-center gap-1.5 text-sm text-gray-500">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                            <circle cx="12" cy="10" r="3"/>
                                        </svg>
                                        {{ $event->venue }}
                                    </span>
                                @endif
                                <span class="flex items-center gap-1.5 text-sm text-gray-500">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"
                                         stroke-linecap="round" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                                    </svg>
                                    {{ $event->start_date->format('g:i A') }}
                                </span>
                            </div>
                        </div>
                        <span class="hidden sm:inline-flex text-xs font-bold px-3 py-1.5 rounded-full uppercase tracking-wider bg-gold/10 text-gold flex-shrink-0">
                            Upcoming
                        </span>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($completed->count())
            <h2 class="font-display text-2xl font-bold text-navy mb-7" data-animate>Past Events</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($completed as $idx => $event)
                    <div data-animate data-animate-delay="{{ min($idx * 60, 400) }}"
                         class="border border-gray-100 rounded-2xl p-5 flex gap-4 items-center opacity-75
                                hover:opacity-100 hover:border-gray-200 transition-all duration-200">
                        <div class="bg-gray-100 rounded-xl py-2.5 px-3 text-center flex-shrink-0">
                            <div class="font-display text-xl font-bold text-gray-500">{{ $event->start_date->format('d') }}</div>
                            <div class="text-[10px] font-semibold uppercase tracking-wider text-gray-400 mt-0.5">{{ $event->start_date->format('M Y') }}</div>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-medium text-gray-600 truncate">{{ $event->title }}</h3>
                            @if ($event->venue)
                                <p class="text-sm text-gray-400 mt-0.5 flex items-center gap-1">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2"
                                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                        <circle cx="12" cy="10" r="3"/>
                                    </svg>
                                    {{ $event->venue }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if (!$upcoming->count() && !$completed->count())
            <div class="text-center py-24">
                <div class="w-20 h-20 rounded-2xl bg-gray-100 flex items-center justify-center mx-auto mb-5">
                    <svg width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.5"
                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" class="text-gray-400">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                </div>
                <p class="font-display text-2xl text-gray-500 font-semibold mb-2">No events yet</p>
                <p class="text-sm text-gray-400">Check back soon for upcoming school events.</p>
            </div>
        @endif
    </div>

@endsection
