<section class="py-24 px-6 bg-navy relative overflow-hidden">
    {{-- Decorative ring --}}
    <div class="absolute top-0 right-0 -translate-y-1/3 translate-x-1/3 w-[500px] h-[500px] rounded-full border-[80px] border-gold/[0.04] pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 translate-y-1/3 -translate-x-1/3 w-[400px] h-[400px] rounded-full border-[60px] border-white/[0.02] pointer-events-none"></div>

    <div class="max-w-7xl mx-auto relative">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between mb-14 gap-6" data-animate>
            <div>
                <p class="section-tag text-gold-light text-xs font-semibold uppercase tracking-widest mb-3">Testimonials</p>
                <h2 class="font-display text-4xl lg:text-5xl font-bold text-white">
                    What our community <em class="italic text-gold-light">says</em>
                </h2>
            </div>
            {{-- Slider controls (desktop) --}}
            <div class="flex gap-3 hidden sm:flex" id="testimonial-controls">
                <button id="tprev"
                        class="w-11 h-11 rounded-xl border border-white/20 text-white/60 hover:border-gold hover:text-gold
                               flex items-center justify-center transition-all duration-150 active:scale-95"
                        aria-label="Previous testimonial">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M15 18l-6-6 6-6"/>
                    </svg>
                </button>
                <button id="tnext"
                        class="w-11 h-11 rounded-xl border border-white/20 text-white/60 hover:border-gold hover:text-gold
                               flex items-center justify-center transition-all duration-150 active:scale-95"
                        aria-label="Next testimonial">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M9 18l6-6-6-6"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Testimonial track --}}
        <div class="relative overflow-hidden" id="testimonial-wrapper">
            <div class="flex gap-6 transition-transform duration-500" id="testimonial-track"
                 style="--ease-out: cubic-bezier(0.23,1,0.32,1); transition-timing-function: var(--ease-out);">
                @foreach ($items as $t)
                    <div class="flex-shrink-0 w-full sm:w-[calc(50%-12px)] lg:w-[calc(33.333%-16px)]
                                bg-white/[0.06] border border-white/10 rounded-2xl p-7
                                hover:bg-white/[0.09] hover:border-white/20 transition-colors duration-200">

                        {{-- Stars --}}
                        <div class="flex gap-0.5 mb-5">
                            @for ($s = 1; $s <= 5; $s++)
                                <svg width="14" height="14" viewBox="0 0 24 24"
                                     fill="{{ $s <= $t->rating ? '#c8922a' : 'none' }}"
                                     stroke="#c8922a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                            @endfor
                        </div>

                        {{-- Quote --}}
                        <p class="text-white/70 text-[15px] leading-relaxed mb-7 italic">
                            "{{ $t->content }}"
                        </p>

                        {{-- Author --}}
                        <div class="flex items-center gap-3 pt-5 border-t border-white/[0.08]">
                            <div class="w-11 h-11 rounded-full bg-gold/20 border-2 border-gold/30 flex items-center justify-center
                                        font-display text-[15px] font-bold text-gold-light flex-shrink-0">
                                {{ strtoupper(substr($t->author_name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-white">{{ $t->author_name }}</p>
                                @if ($t->author_title)
                                    <p class="text-xs text-white/35">{{ $t->author_title }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Dot indicators --}}
        <div class="flex justify-center gap-2 mt-8" id="testimonial-dots">
            @foreach ($items as $idx => $t)
                <button class="testimonial-dot w-2 h-2 rounded-full transition-all duration-250
                               {{ $idx === 0 ? 'bg-gold w-5' : 'bg-white/25 hover:bg-white/50' }}"
                        data-index="{{ $idx }}" aria-label="Go to testimonial {{ $idx + 1 }}"></button>
            @endforeach
        </div>
    </div>
</section>

@push('scripts')
<script>
(function () {
    var track  = document.getElementById('testimonial-track');
    var dots   = document.querySelectorAll('.testimonial-dot');
    var prev   = document.getElementById('tprev');
    var next   = document.getElementById('tnext');
    if (!track) return;

    var items      = track.children;
    var total      = items.length;
    var current    = 0;
    var autoTimer  = null;
    var perView    = window.innerWidth >= 1024 ? 3 : window.innerWidth >= 640 ? 2 : 1;

    function getMax() {
        return Math.max(0, total - perView);
    }

    function go(idx) {
        current = Math.max(0, Math.min(idx, getMax()));
        var itemW = items[0].offsetWidth + 24; // gap-6 = 24px
        track.style.transform = 'translateX(-' + (current * itemW) + 'px)';

        dots.forEach(function (d, i) {
            if (i === current) {
                d.classList.add('bg-gold', 'w-5');
                d.classList.remove('bg-white/25');
            } else {
                d.classList.remove('bg-gold', 'w-5');
                d.classList.add('bg-white/25');
            }
        });
    }

    function nextSlide() { go(current >= getMax() ? 0 : current + 1); }
    function prevSlide() { go(current <= 0 ? getMax() : current - 1); }

    function startAuto() {
        autoTimer = setInterval(nextSlide, 5000);
    }
    function stopAuto() {
        clearInterval(autoTimer);
    }

    if (next) next.addEventListener('click', function () { stopAuto(); nextSlide(); startAuto(); });
    if (prev) prev.addEventListener('click', function () { stopAuto(); prevSlide(); startAuto(); });

    dots.forEach(function (d) {
        d.addEventListener('click', function () {
            stopAuto();
            go(parseInt(d.dataset.index, 10));
            startAuto();
        });
    });

    // Pause on hover
    var wrapper = document.getElementById('testimonial-wrapper');
    if (wrapper) {
        wrapper.addEventListener('mouseenter', stopAuto);
        wrapper.addEventListener('mouseleave', startAuto);
    }

    // Responsive
    window.addEventListener('resize', function () {
        perView = window.innerWidth >= 1024 ? 3 : window.innerWidth >= 640 ? 2 : 1;
        go(0);
    }, { passive: true });

    // Respect reduced motion
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    startAuto();
})();
</script>
@endpush
