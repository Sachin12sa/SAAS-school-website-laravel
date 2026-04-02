<div class="bg-gold">
    <div class="max-w-7xl mx-auto px-6 py-7 grid grid-cols-2 md:grid-cols-4">
        @php
            $stats = [
                [$settings['stat_students'] ?? '1,200+', 'Students enrolled'],
                [$settings['stat_teachers'] ?? '80+', 'Expert teachers'],
                [$settings['stat_years'] ?? '30+', 'Years of excellence'],
                [$settings['stat_rate'] ?? '98%', 'Pass rate'],
            ];
        @endphp
        @foreach ($stats as $i => [$num, $label])
            {{-- Use inline border-right instead of dynamic Tailwind class --}}
            <div class="text-center py-2" style="{{ $i < 3 ? 'border-right: 1px solid rgba(13,37,69,0.15)' : '' }}">
                <div class="font-display text-4xl font-bold text-navy leading-none">{{ $num }}</div>
                <div class="text-xs font-medium uppercase tracking-wider text-navy/60 mt-1.5">{{ $label }}</div>
            </div>
        @endforeach
    </div>
</div>
