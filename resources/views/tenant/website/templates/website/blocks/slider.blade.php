{{--
    Hero Slider Block
    Expects: $sliders — collection of CmsSlider (is_active=true, ordered)
--}}
@php $sliders = $sliders ?? collect([]); $minHeight = $minHeight ?? '620px'; @endphp
@if ($sliders->isEmpty()) @php return; @endphp @endif

<section class="relative bg-navy overflow-hidden" id="hero-slider" style="min-height:{{ $minHeight }};">

    {{-- Slides container --}}
    <div id="slider-track" class="flex h-full transition-transform duration-700"
         style="transition-timing-function:cubic-bezier(0.23,1,0.32,1);">

        @foreach ($sliders as $idx => $slide)
        @php
            $photoUrl  = !empty($slide->photo) ? url('storage/' . $slide->photo) : null;
            $hasPhoto  = (bool) $photoUrl;
        @endphp
        <div class="slider-slide relative flex-shrink-0 w-full overflow-hidden"
             style="min-height:{{ $minHeight }};">

            {{-- Background photo --}}
            @if ($hasPhoto)
                <div class="absolute inset-0">
                    <img src="{{ $photoUrl }}" alt="{{ $slide->title }}"
                         class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-navy/70"></div>
                </div>
            @else
                {{-- Decorative grid + glow when no photo --}}
                <div class="absolute inset-0 opacity-[0.035]"
                     style="background-image:repeating-linear-gradient(0deg,transparent,transparent 39px,rgba(255,255,255,1) 40px),
                            repeating-linear-gradient(90deg,transparent,transparent 39px,rgba(255,255,255,1) 40px)">
                </div>
                <div class="absolute inset-0"
                     style="background:radial-gradient(ellipse 80% 60% at 60% 50%,rgba(200,146,42,.15) 0%,transparent 65%)">
                </div>
            @endif

            {{-- Bottom fade --}}
            <div class="absolute bottom-0 left-0 right-0 h-28"
                 style="background:linear-gradient(to top,rgba(13,37,69,.55),transparent)"></div>

            {{-- Content --}}
            <div class="relative max-w-7xl mx-auto px-6 flex items-center h-full" style="min-height:{{ $minHeight }};">
                <div class="max-w-2xl py-28">
                    @if ($idx === 0)
                        <div class="inline-flex items-center gap-2 mb-6 px-4 py-2 rounded-full
                                    text-xs font-semibold uppercase tracking-widest
                                    text-gold-light border border-gold/30 bg-gold/10">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-gold-light opacity-60"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-gold-light"></span>
                            </span>
                            Welcome
                        </div>
                    @endif

                    <h1 class="font-display text-4xl lg:text-5xl xl:text-6xl font-bold text-white leading-[1.12] mb-5">
                        {!! $slide->title !!}
                    </h1>

                    @if (!empty($slide->description))
                        <p class="text-white/65 text-[17px] leading-relaxed mb-9 max-w-xl">
                            {{ $slide->description }}
                        </p>
                    @endif

                    @if (!empty($slide->btn_text_1) || !empty($slide->btn_text_2))
                        <div class="flex gap-4 flex-wrap">
                            @if (!empty($slide->btn_text_1))
                                <a href="{{ $slide->btn_url_1 ?: '#' }}"
                                   class="inline-flex items-center gap-2 px-7 py-4 rounded-xl
                                          bg-gold hover:bg-gold-light text-navy font-semibold text-[15px]
                                          transition-all duration-150
                                          hover:-translate-y-0.5 hover:shadow-[0_8px_28px_rgba(200,146,42,.45)]
                                          active:scale-[0.97]">
                                    {{ $slide->btn_text_1 }}
                                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"
                                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                        <path d="M5 12h14M12 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            @endif
                            @if (!empty($slide->btn_text_2))
                                <a href="{{ $slide->btn_url_2 ?: '#' }}"
                                   class="inline-flex items-center gap-2 px-7 py-4 rounded-xl
                                          border border-white/25 text-white text-[15px] font-medium
                                          hover:bg-white/10 hover:border-white/50
                                          transition-all duration-150 active:scale-[0.97]">
                                    {{ $slide->btn_text_2 }}
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
        @endforeach

    </div>{{-- /slider-track --}}

    {{-- Prev / Next arrows --}}
    @if ($sliders->count() > 1)
        <button id="sl-prev"
                class="absolute left-5 top-1/2 -translate-y-1/2 z-20
                       w-11 h-11 rounded-full border border-white/25 bg-navy/40 backdrop-blur-sm
                       text-white/70 hover:border-gold hover:text-gold
                       flex items-center justify-center transition-all duration-150 active:scale-95"
                aria-label="Previous slide">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path d="M15 18l-6-6 6-6"/>
            </svg>
        </button>
        <button id="sl-next"
                class="absolute right-5 top-1/2 -translate-y-1/2 z-20
                       w-11 h-11 rounded-full border border-white/25 bg-navy/40 backdrop-blur-sm
                       text-white/70 hover:border-gold hover:text-gold
                       flex items-center justify-center transition-all duration-150 active:scale-95"
                aria-label="Next slide">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path d="M9 18l6-6-6-6"/>
            </svg>
        </button>

        {{-- Dot indicators --}}
        <div class="absolute bottom-7 left-0 right-0 flex justify-center gap-2 z-20" id="sl-dots">
            @foreach ($sliders as $idx => $slide)
                <button class="sl-dot rounded-full transition-all duration-300
                               {{ $idx === 0 ? 'bg-gold w-6 h-2' : 'bg-white/35 w-2 h-2 hover:bg-white/60' }}"
                        data-index="{{ $idx }}" aria-label="Go to slide {{ $idx + 1 }}"></button>
            @endforeach
        </div>
    @endif

    {{-- Slide counter badge --}}
    @if ($sliders->count() > 1)
        <div class="absolute top-5 right-5 z-20 text-xs font-semibold text-white/40 tabular-nums">
            <span id="sl-current">1</span> / {{ $sliders->count() }}
        </div>
    @endif

</section>

@push('scripts')
<script>
(function () {
    var track   = document.getElementById('slider-track');
    var dots    = document.querySelectorAll('.sl-dot');
    var prev    = document.getElementById('sl-prev');
    var next    = document.getElementById('sl-next');
    var counter = document.getElementById('sl-current');
    if (!track) return;

    var total   = {{ $sliders->count() }};
    var current = 0;
    var timer   = null;

    function getSlideWidth() {
        return track.parentElement.offsetWidth;
    }

    function go(idx) {
        current = ((idx % total) + total) % total;
        track.style.transform = 'translateX(-' + (current * getSlideWidth()) + 'px)';
        if (counter) counter.textContent = current + 1;

        dots.forEach(function (d, i) {
            if (i === current) {
                d.classList.add('bg-gold', 'w-6');
                d.classList.remove('bg-white/35', 'w-2', 'hover:bg-white/60');
            } else {
                d.classList.remove('bg-gold', 'w-6');
                d.classList.add('bg-white/35', 'w-2', 'hover:bg-white/60');
            }
        });
    }

    function startAuto() {
        if (total <= 1) return;
        timer = setInterval(function () { go(current + 1); }, 5500);
    }
    function stopAuto() { clearInterval(timer); }

    if (prev) prev.addEventListener('click', function () { stopAuto(); go(current - 1); startAuto(); });
    if (next) next.addEventListener('click', function () { stopAuto(); go(current + 1); startAuto(); });

    dots.forEach(function (d) {
        d.addEventListener('click', function () {
            stopAuto();
            go(parseInt(d.dataset.index, 10));
            startAuto();
        });
    });

    // Pause on hover
    var section = document.getElementById('hero-slider');
    if (section) {
        section.addEventListener('mouseenter', stopAuto);
        section.addEventListener('mouseleave', startAuto);
    }

    // Recalculate on resize
    window.addEventListener('resize', function () { go(current); }, { passive: true });

    // Touch / swipe
    var startX = null;
    track.addEventListener('touchstart', function (e) {
        startX = e.touches[0].clientX;
    }, { passive: true });
    track.addEventListener('touchend', function (e) {
        if (startX === null) return;
        var diff = startX - e.changedTouches[0].clientX;
        if (Math.abs(diff) > 50) { stopAuto(); go(diff > 0 ? current + 1 : current - 1); startAuto(); }
        startX = null;
    }, { passive: true });

    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        startAuto();
    }
})();
</script>
@endpush
