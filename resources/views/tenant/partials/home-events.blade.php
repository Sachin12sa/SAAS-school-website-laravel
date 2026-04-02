<section class="py-20 px-6 bg-cream">
    <div class="max-w-7xl mx-auto">
        <div class="flex items-end justify-between mb-12">
            <div>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">Upcoming events</p>
                <h2 class="font-display text-4xl font-bold text-navy">Mark your <em class="italic text-gold">calendar</em>
                </h2>
            </div>
            <a href="{{ route('events.index') }}"
                class="text-sm font-semibold text-gold hover:gap-3 flex items-center gap-1.5 transition-all">Full
                calendar →</a>
        </div>

        <div class="space-y-4">
            @foreach ($events as $event)
                <a href="{{ route('events.show', $event->slug) }}"
                    class="bg-white border border-gray-100 rounded-xl p-6 grid grid-cols-[72px_1fr_auto] items-center gap-6 hover:translate-x-1 hover:shadow-md transition-all block">
                    <div class="bg-navy rounded-xl py-3 px-2 text-center text-white">
                        <div class="font-display text-3xl font-bold leading-none">{{ $event->start_date->format('d') }}
                        </div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-gold-light mt-1">
                            {{ $event->start_date->format('M') }}</div>
                    </div>
                    <div>
                        <h3 class="font-semibold text-navy text-[17px] mb-2">{{ $event->title }}</h3>
                        <div class="flex gap-5 flex-wrap">
                            @if ($event->venue)
                                <span class="text-sm text-gray-500">📍 {{ $event->venue }}</span>
                            @endif
                            <span class="text-sm text-gray-500">🕘 {{ $event->start_date->format('g:i A') }}</span>
                        </div>
                    </div>
                    <span
                        class="text-xs font-bold px-3 py-1.5 rounded-full uppercase tracking-wider
            {{ $event->status === 'ongoing' ? 'bg-gold/15 text-gold' : 'bg-navy/[0.07] text-navy' }}">
                        {{ ucfirst($event->status) }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
