{{--
    Features Block
    Expects: $features — collection of CmsFeature (ordered by sort_order)
--}}
@php $features = $features ?? collect([]); @endphp
@if ($features->isEmpty()) @php return; @endphp @endif

<section class="py-20 px-6 bg-white">
    <div class="max-w-7xl mx-auto">

        {{-- Section header --}}
        <div class="text-center mb-14" data-animate>
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">
                What We Offer
            </p>
            <h2 class="font-display text-4xl lg:text-5xl font-bold text-navy">
                Our Key Features
            </h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($features as $idx => $feat)
            <div data-animate data-animate-delay="{{ min($idx * 80, 480) }}"
                 class="group relative border border-gray-100 rounded-2xl p-7
                        hover:-translate-y-1.5 hover:shadow-2xl hover:border-navy/10
                        transition-all duration-300 bg-white overflow-hidden">

                {{-- Subtle gold accent corner --}}
                <div class="absolute top-0 right-0 w-20 h-20 rounded-bl-[80px] bg-gold/[0.04]
                            group-hover:bg-gold/[0.10] transition-colors duration-300"></div>

                {{-- Icon --}}
                <div class="relative w-14 h-14 rounded-xl bg-navy/[0.06] flex items-center justify-center mb-5
                            group-hover:bg-navy transition-colors duration-250">
                    @if (!empty($feat->icon))
                        <i class="{{ $feat->icon }} text-2xl text-navy group-hover:text-white transition-colors duration-250"></i>
                    @else
                        <svg class="w-7 h-7 text-navy group-hover:text-white transition-colors"
                             fill="none" stroke="currentColor" stroke-width="1.75"
                             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                        </svg>
                    @endif
                </div>

                <h3 class="font-display text-lg font-semibold text-navy mb-2 leading-snug">
                    {{ $feat->title }}
                </h3>

                @if (!empty($feat->description))
                    <p class="text-gray-500 text-sm leading-relaxed mb-4">
                        {{ $feat->description }}
                    </p>
                @endif

                @if (!empty($feat->btn_text))
                    <a href="{{ $feat->btn_url ?: '#' }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-navy/70
                              hover:text-navy transition-colors duration-150 group/link">
                        {{ $feat->btn_text }}
                        <svg class="w-3.5 h-3.5 group-hover/link:translate-x-0.5 transition-transform duration-150"
                             fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path d="M5 12h14M12 5l7 7-7 7"/>
                        </svg>
                    </a>
                @endif

                {{-- Bottom accent bar --}}
                <div class="absolute bottom-0 left-0 h-0.5 w-0 group-hover:w-full bg-gold
                            rounded-full transition-all duration-500"></div>
            </div>
            @endforeach
        </div>

    </div>
</section>
