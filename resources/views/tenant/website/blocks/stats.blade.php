@php
    $sta = $sta ?? [];

    $widgetDefaults = [
        ['num' => $settings['stat_students'] ?? '1200', 'label' => 'Students Enrolled',  'suffix' => '+'],
        ['num' => $settings['stat_teachers'] ?? '80',   'label' => 'Expert Teachers',     'suffix' => '+'],
        ['num' => $settings['stat_years']    ?? '30',   'label' => 'Years of Excellence', 'suffix' => '+'],
        ['num' => $settings['stat_rate']     ?? '98',   'label' => 'Pass Rate',           'suffix' => '%'],
    ];

    if (!empty($sta['widgets'])) {
        $statsDisplay = collect($sta['widgets'])->take(4)->map(fn($w, $i) => [
            'num'    => $widgetDefaults[$i]['num'],
            'label'  => $w['widget_title'] ?? $widgetDefaults[$i]['label'],
            'suffix' => $widgetDefaults[$i]['suffix'],
        ])->toArray();
    } else {
        $statsDisplay = $widgetDefaults;
    }
@endphp

<div class="bg-gold relative overflow-hidden" id="stats-section">
    {{-- Subtle pattern --}}
    <div class="absolute inset-0 opacity-[0.06]"
         style="background-image:repeating-linear-gradient(45deg,rgba(13,37,69,1) 0px,rgba(13,37,69,1) 1px,transparent 0,transparent 50%);background-size:12px 12px">
    </div>

    <div class="relative max-w-7xl mx-auto px-6 py-10 grid grid-cols-2 md:grid-cols-4 gap-0">
        @foreach ($statsDisplay as $i => $stat)
            @php
                $raw    = preg_replace('/[^0-9]/', '', $stat['num']);
                $prefix = preg_replace('/[0-9,+%]/', '', $stat['num']);
                $prefix = trim($prefix, ' ');
            @endphp
            <div class="text-center py-3 {{ $i < count($statsDisplay) - 1 ? 'border-r border-navy/15' : '' }} px-4">
                <div class="font-display text-4xl lg:text-5xl font-bold text-navy leading-none">
                    @if ($prefix)
                        <span class="text-3xl">{{ $prefix }}</span>
                    @endif
                    <span class="stat-counter" data-target="{{ $raw }}">{{ number_format((int)$raw) }}</span><span>{{ $stat['suffix'] }}</span>
                </div>
                <div class="text-[11px] font-semibold uppercase tracking-widest text-navy/55 mt-2">{{ $stat['label'] }}</div>
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
(function () {
    var section = document.getElementById('stats-section');
    if (!section) return;

    var animated = false;
    function animateCounters() {
        if (animated) return;
        animated = true;
        var counters = section.querySelectorAll('.stat-counter');
        counters.forEach(function (el) {
            var target = parseInt(el.dataset.target, 10) || 0;
            var start  = 0;
            var duration = 1600;
            var startTime = null;
            function step(timestamp) {
                if (!startTime) startTime = timestamp;
                var progress = Math.min((timestamp - startTime) / duration, 1);
                // ease-out cubic
                var eased = 1 - Math.pow(1 - progress, 3);
                var current = Math.round(eased * target);
                el.textContent = current.toLocaleString();
                if (progress < 1) requestAnimationFrame(step);
                else el.textContent = target.toLocaleString();
            }
            requestAnimationFrame(step);
        });
    }

    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            if (entries[0].isIntersecting) {
                animateCounters();
                io.disconnect();
            }
        }, { threshold: 0.4 });
        io.observe(section);
    } else {
        animateCounters();
    }
})();
</script>
@endpush
