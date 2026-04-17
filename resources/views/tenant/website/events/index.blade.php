@extends('tenant.website.layouts.app')
@section('title', 'Events — ' . ($settings['school_name'] ?? ''))

@section('content')
    <div class="bg-navy py-16 px-6">
        <div class="max-w-7xl mx-auto">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">Events</p>
            <h1 class="font-display text-5xl font-bold text-white">School <em class="italic text-gold-light">calendar</em>
            </h1>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-16">
        @if ($upcoming->count())
            <h2 class="font-display text-2xl font-bold text-navy mb-6">Upcoming events</h2>
            <div class="space-y-4 mb-16">
                @foreach ($upcoming as $event)
                    <a href="{{ route('events.show', $event->slug) }}"
                        class="bg-white border border-gray-100 rounded-xl p-6 grid grid-cols-[72px_1fr_auto] items-center gap-6 hover:translate-x-1 hover:shadow-md transition-all block">
                        <div class="bg-navy rounded-xl py-3 px-2 text-center text-white">
                            <div class="font-display text-3xl font-bold leading-none">{{ $event->start_date->format('d') }}
                            </div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-gold-light mt-1">
                                {{ $event->start_date->format('M') }}</div>
                        </div>
                        <div>
                            <h3 class="font-semibold text-navy text-lg mb-1.5">{{ $event->title }}</h3>
                            <div class="flex gap-5 flex-wrap">
                                @if ($event->venue)
                                    <span class="text-sm text-gray-500">📍 {{ $event->venue }}</span>
                                @endif
                                <span class="text-sm text-gray-500">🕘 {{ $event->start_date->format('g:i A') }}</span>
                            </div>
                        </div>
                        <span
                            class="text-xs font-bold px-3 py-1.5 rounded-full uppercase bg-gold/10 text-gold">Upcoming</span>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($completed->count())
            <h2 class="font-display text-2xl font-bold text-navy mb-6">Past events</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($completed as $event)
                    <div class="border border-gray-100 rounded-xl p-5 flex gap-4 items-center opacity-70">
                        <div class="bg-gray-100 rounded-lg py-2 px-3 text-center flex-shrink-0">
                            <div class="font-display text-xl font-bold text-gray-500">{{ $event->start_date->format('d') }}
                            </div>
                            <div class="text-[10px] font-semibold uppercase text-gray-400">
                                {{ $event->start_date->format('M Y') }}</div>
                        </div>
                        <div>
                            <h3 class="font-medium text-gray-700">{{ $event->title }}</h3>
                            @if ($event->venue)
                                <p class="text-sm text-gray-400 mt-0.5">{{ $event->venue }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
