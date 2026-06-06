@extends('tenant.website.templates.website.layouts.app')
@section('title', 'Academic Calendar — ' . ($settings['school_name'] ?? ''))
@section('meta_description', 'School academic calendar, holidays, exam dates and events.')

@section('content')

{{-- Page Header --}}
<div class="page-banner-overlay" style="background:linear-gradient(135deg,rgba(13,27,46,.95),rgba(23,53,102,.88))">
    <div class="py-20 text-center text-white">
        <p class="section-tag text-gold uppercase tracking-widest text-sm mb-3" data-animate>Academic Calendar</p>
        <h1 class="font-display text-4xl md:text-5xl font-bold mb-4" data-animate data-animate-delay="100">
            School Calendar
        </h1>
        <p class="text-white/70 max-w-xl mx-auto" data-animate data-animate-delay="200">
            Holidays, exams, events and important dates for {{ $settings['school_name'] ?? 'our school' }}.
        </p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-6 py-16">
    <div class="flex flex-col lg:flex-row gap-10">

        {{-- ── MAIN CALENDAR ──────────────────────────────────── --}}
        <div class="flex-1">

            {{-- Month navigation --}}
            <div class="flex items-center justify-between mb-8">
                <a href="{{ route('calendar.index', ['year' => $previous->year, 'month' => $previous->month]) }}"
                   class="flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 hover:border-gold hover:text-gold transition-colors text-sm font-medium">
                    ← {{ $previous->format('M Y') }}
                </a>
                <h2 class="font-display text-3xl font-bold text-navy">
                    {{ $current->format('F Y') }}
                </h2>
                <a href="{{ route('calendar.index', ['year' => $next->year, 'month' => $next->month]) }}"
                   class="flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 hover:border-gold hover:text-gold transition-colors text-sm font-medium">
                    {{ $next->format('M Y') }} →
                </a>
            </div>

            {{-- Legend --}}
            <div class="flex flex-wrap gap-3 mb-6 text-xs">
                @foreach(\App\Models\CalendarEvent::CATEGORIES as $key => $cat)
                    @if(in_array($key, ['academic', 'holiday', 'exam', 'notice', 'meeting']))
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-medium text-white"
                          style="background:{{ $cat['color'] }}">
                        <i class="bi {{ $cat['icon'] }}"></i>{{ $cat['label'] }}
                    </span>
                    @endif
                @endforeach
            </div>

            {{-- Calendar Grid --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                {{-- Day headers --}}
                <div class="grid grid-cols-7 bg-navy text-white text-center text-xs font-semibold uppercase tracking-wider">
                    @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $day)
                        <div class="py-3">{{ $day }}</div>
                    @endforeach
                </div>

                {{-- Days grid --}}
                @php
                    $today = now()->day;
                    $isCurrentMonth = ($year === now()->year && $month === now()->month);
                @endphp
                <div class="grid grid-cols-7">
                    {{-- Empty cells before first day --}}
                    @for($i = 0; $i < $firstDayOfWeek; $i++)
                        <div class="h-24 border-b border-r border-gray-50 bg-gray-50/40"></div>
                    @endfor

                    {{-- Day cells --}}
                    @for($day = 1; $day <= $daysInMonth; $day++)
                        @php
                            $dayEvents = $eventsByDay[$day] ?? collect();
                            $isToday   = $isCurrentMonth && $day === $today;
                            $hasHoliday = $dayEvents->where('is_holiday', true)->count() > 0;
                        @endphp
                        <div class="h-24 border-b border-r border-gray-100 p-1.5 transition-colors
                                    {{ $isToday ? 'bg-gold-pale' : ($hasHoliday ? 'bg-green-50' : 'hover:bg-gray-50') }}">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-sm font-semibold mb-1
                                         {{ $isToday ? 'bg-gold text-navy' : 'text-gray-700' }}">
                                {{ $day }}
                            </span>
                            @foreach($dayEvents->take(2) as $event)
                                @php
                                    $color = $event->color ?? (\App\Models\CalendarEvent::CATEGORIES[$event->category]['color'] ?? '#64748b');
                                @endphp
                                <div class="text-white text-[10px] font-medium px-1.5 py-0.5 rounded mb-0.5 truncate"
                                     style="background:{{ $color }}" title="{{ $event->title }}">
                                    {{ Str::limit($event->title, 16) }}
                                </div>
                            @endforeach
                            @if($dayEvents->count() > 2)
                                <span class="text-[10px] text-gray-500">+{{ $dayEvents->count() - 2 }} more</span>
                            @endif
                        </div>
                    @endfor

                    {{-- Fill remaining cells --}}
                    @php $totalCells = $firstDayOfWeek + $daysInMonth; $remaining = (7 - ($totalCells % 7)) % 7; @endphp
                    @for($i = 0; $i < $remaining; $i++)
                        <div class="h-24 border-b border-r border-gray-50 bg-gray-50/40"></div>
                    @endfor
                </div>
            </div>

            {{-- This month's events list --}}
            @if($events->count())
            <div class="mt-10">
                <h3 class="font-display text-2xl font-bold text-navy mb-5">Events This Month</h3>
                <div class="space-y-3">
                    @foreach($events as $event)
                    @php
                        $cat  = \App\Models\CalendarEvent::CATEGORIES[$event->category] ?? [];
                        $color = $event->color ?? ($cat['color'] ?? '#64748b');
                        $icon  = $cat['icon'] ?? 'bi-calendar-event';
                    @endphp
                    <div class="flex gap-4 p-4 bg-white rounded-xl border border-gray-100 shadow-sm hover:shadow-md transition-shadow"
                         data-animate>
                        <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white flex-shrink-0"
                             style="background:{{ $color }}">
                            <i class="bi {{ $icon }} text-lg"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <h4 class="font-semibold text-navy text-sm">{{ $event->title }}</h4>
                                @if($event->is_holiday)
                                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-green-100 text-green-700 font-semibold flex-shrink-0">
                                        Holiday
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">
                                <i class="bi bi-calendar3 me-1"></i>
                                {{ \Carbon\Carbon::parse($event->start_date)->format('D, d M Y') }}
                                @if($event->end_date && $event->end_date->ne($event->start_date))
                                    — {{ \Carbon\Carbon::parse($event->end_date)->format('d M') }}
                                @endif
                            </p>
                            @if($event->description)
                                <p class="text-xs text-gray-600 mt-1 line-clamp-2">{{ Str::limit($event->description, 120) }}</p>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @else
            <div class="mt-10 text-center py-12 bg-white rounded-2xl border border-gray-100">
                <i class="bi bi-calendar3 text-4xl text-gray-300 block mb-3"></i>
                <p class="text-gray-500">No events scheduled for {{ $current->format('F Y') }}.</p>
            </div>
            @endif
        </div>

        {{-- ── SIDEBAR ─────────────────────────────────────────── --}}
        <div class="lg:w-72 space-y-6">

            {{-- Upcoming (next 30 days) --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <h3 class="font-display text-lg font-bold text-navy mb-4 flex items-center gap-2">
                    <i class="bi bi-clock-history text-gold"></i>Upcoming (30 days)
                </h3>
                @forelse($upcomingEvents as $event)
                @php
                    $cat   = \App\Models\CalendarEvent::CATEGORIES[$event->category] ?? [];
                    $color = $event->color ?? ($cat['color'] ?? '#64748b');
                @endphp
                <div class="flex gap-3 py-3 border-b border-gray-100 last:border-0">
                    <div class="flex-shrink-0 text-center">
                        <div class="text-xs font-bold uppercase text-gray-500">
                            {{ \Carbon\Carbon::parse($event->start_date)->format('M') }}
                        </div>
                        <div class="text-2xl font-display font-bold" style="color:{{ $color }}">
                            {{ \Carbon\Carbon::parse($event->start_date)->format('j') }}
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-navy truncate">{{ $event->title }}</p>
                        <p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($event->start_date)->format('l') }}</p>
                        @if($event->is_holiday)
                            <span class="text-[10px] text-green-600 font-medium">Public Holiday</span>
                        @endif
                    </div>
                </div>
                @empty
                <p class="text-sm text-gray-500">No events in the next 30 days.</p>
                @endforelse
            </div>

            {{-- Holidays this month --}}
            @if($holidays->count())
            <div class="bg-green-50 rounded-2xl border border-green-100 p-5">
                <h3 class="font-semibold text-green-800 mb-3 flex items-center gap-2">
                    <i class="bi bi-sun text-green-600"></i>Holidays This Month
                </h3>
                @foreach($holidays as $h)
                <div class="flex items-center gap-2 py-2 border-b border-green-100/60 last:border-0">
                    <span class="text-xs font-bold text-green-700 w-6 text-center">
                        {{ \Carbon\Carbon::parse($h->start_date)->format('j') }}
                    </span>
                    <span class="text-sm text-green-900">{{ $h->title }}</span>
                </div>
                @endforeach
            </div>
            @endif

            {{-- Quick nav to other months --}}
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <h3 class="font-semibold text-navy mb-3">Quick Navigate</h3>
                <div class="grid grid-cols-3 gap-1.5">
                    @for($m = 1; $m <= 12; $m++)
                        @php $isActive = ($m == $month && $year == $year); @endphp
                        <a href="{{ route('calendar.index', ['year' => $year, 'month' => $m]) }}"
                           class="text-center py-2 rounded-lg text-xs font-medium transition-colors
                                  {{ $m == $month ? 'bg-gold text-navy' : 'hover:bg-gold-pale text-gray-600' }}">
                            {{ \Carbon\Carbon::createFromDate($year, $m, 1)->format('M') }}
                        </a>
                    @endfor
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
