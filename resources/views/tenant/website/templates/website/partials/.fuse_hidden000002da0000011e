<section class="py-24 px-6 bg-cream">
    <div class="max-w-7xl mx-auto">

        {{-- Header --}}
        <div class="flex items-end justify-between mb-14" data-animate>
            <div>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">Upcoming Events</p>
                <h2 class="font-display text-4xl lg:text-5xl font-bold text-navy">
                    Mark your <em class="italic text-gold">calendar</em>
                </h2>
            </div>
            <a href="{{ route('events.index') }}"
               class="hidden sm:flex items-center gap-1.5 text-sm font-semibold text-gold
                      hover:gap-3 transition-all duration-200 group">
                Full calendar
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"
                     class="transition-transform group-hover:translate-x-1">
                    <path d="M5 12h14M12 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <div class="space-y-4">
            @foreach ($events as $idx => $event)
                <a href="{{ route('events.show', $event->slug) }}"
                   data-animate data-animate-delay="{{ $idx * 80 }}"
                   class="group bg-white border border-gray-100 rounded-2xl p-5 sm:p-6
                          grid grid-cols-[68px_1fr_auto] items-center gap-5 sm:gap-7
                          hover:translate-x-1 hover:shadow-lg hover:border-navy/10
                          transition-all duration-200">

                    {{-- Date badge --}}
                    <div class="bg-navy rounded-xl py-3 px-2 text-center text-white flex-shrink-0">
                        <div class="font-display text-2xl font-bold leading-none">
                            {{ $event->start_date->format('d') }}
                        </div>
                        <div class="text-[10px] font-bold uppercase tracking-widest text-gold-light mt-1.5">
                            {{ $event->start_date->format('M') }}
                        </div>
                    </div>

                    {{-- Content --}}
                    <div class="min-w-0">
                        <h3 class="font-semibold text-navy text-[16px] mb-2 truncate group-hover:text-navy-mid">
                            {{ $event->title }}
                        </h3>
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
                                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10"/>
                                    <polyline points="12 6 12 12 16 14"/>
                                </svg>
                                {{ $event->start_date->format('g:i A') }}
                            </span>
                        </div>
                    </div>

                    {{-- Status badge --}}
                    <span class="hidden sm:inline-flex flex-shrink-0 text-[11px] font-bold px-3 py-1.5 rounded-full uppercase tracking-wider
                                {{ $event->status === 'ongoing' ? 'bg-gold/15 text-gold' : 'bg-navy/[0.07] text-navy/70' }}">
                        {{ ucfirst($event->status) }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Mobile view all --}}
        <div class="mt-8 text-center sm:hidden">
            <a href="{{ route('events.index') }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-gold">
                View full calendar →
            </a>
        </div>
    </div>
</section>
