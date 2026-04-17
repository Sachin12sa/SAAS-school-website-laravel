@php
    $sta = $sta ?? [];

    // If CmsPageSection statistics widgets configured, use those labels
    // Otherwise fall back to site settings or defaults
    $widgetDefaults = [
        ['num' => $settings['stat_students'] ?? '1,200+', 'label' => 'Students enrolled'],
        ['num' => $settings['stat_teachers'] ?? '80+',    'label' => 'Expert teachers'],
        ['num' => $settings['stat_years']    ?? '30+',    'label' => 'Years of excellence'],
        ['num' => $settings['stat_rate']     ?? '98%',    'label' => 'Pass rate'],
    ];

    // If statistics section has widget configs, use those titles
    if (!empty($sta['widgets'])) {
        $statsDisplay = collect($sta['widgets'])->take(4)->map(fn($w, $i) => [
            'num'   => $widgetDefaults[$i]['num'],
            'label' => $w['widget_title'] ?? $widgetDefaults[$i]['label'],
        ])->toArray();
    } else {
        $statsDisplay = $widgetDefaults;
    }

    $bgColor = '#c8922a'; // gold default
@endphp

<div style="background:{{ $bgColor }}">
    <div class="max-w-7xl mx-auto px-6 py-7 grid grid-cols-2 md:grid-cols-4">
        @foreach ($statsDisplay as $i => $stat)
            <div class="text-center py-2" style="{{ $i < 3 ? 'border-right: 1px solid rgba(13,37,69,0.15)' : '' }}">
                <div class="font-display text-4xl font-bold text-navy leading-none">{{ $stat['num'] }}</div>
                <div class="text-xs font-medium uppercase tracking-wider text-navy/60 mt-1.5">{{ $stat['label'] }}</div>
            </div>
        @endforeach
    </div>
</div>
