@php
    $wm          = $wm ?? [];
    $heroTitle   = isset($block) ? $block->title   : ($wm['title']       ?? null);
    $heroContent = isset($block) ? $block->content : ($wm['subtitle']    ?? $wm['description'] ?? null);
    $heroPhoto   = !empty($wm['photo']) ? url('storage/' . $wm['photo']) : null;

    // Quick-access items (SVG icons instead of emoji)
    $quickItems = [
        [
            'route' => 'admissions',
            'title' => 'Online Admission Form',
            'sub'   => 'Apply for the new academic year',
            'icon'  => '<path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>',
        ],
        [
            'route' => null,
            'title' => 'Download Admit Card',
            'sub'   => 'For enrolled students',
            'icon'  => '<path d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
        ],
        [
            'route' => null,
            'title' => 'Exam Results',
            'sub'   => 'View latest results',
            'icon'  => '<path d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
        ],
        [
            'route' => null,
            'title' => 'Achievements & Awards',
            'sub'   => 'See our recent honours',
            'icon'  => '<path d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>',
        ],
    ];
@endphp

<section class="relative bg-navy overflow-hidden min-h-[620px] flex items-center">
    {{-- Grid overlay --}}
    <div class="absolute inset-0 opacity-[0.035]"
         style="background-image:repeating-linear-gradient(0deg,transparent,transparent 39px,rgba(255,255,255,1) 40px),
                repeating-linear-gradient(90deg,transparent,transparent 39px,rgba(255,255,255,1) 40px)">
    </div>
    {{-- Gold radial glow --}}
    <div class="absolute inset-0"
         style="background:radial-gradient(ellipse 80% 60% at 70% 50%,rgba(200,146,42,.12) 0%,transparent 60%)">
    </div>
    {{-- Bottom fade --}}
    <div class="absolute bottom-0 left-0 right-0 h-24"
         style="background:linear-gradient(to top, rgba(13,37,69,.4), transparent)">
    </div>

    <div class="relative max-w-7xl mx-auto px-6 py-24 grid grid-cols-1 lg:grid-cols-2 gap-16 items-center w-full">

        {{-- Left: copy --}}
        <div>
            @if (!empty($settings['admission_open']) && $settings['admission_open'] === 'true')
                <div class="inline-flex items-center gap-2 mb-6 px-4 py-2 rounded-full text-xs font-semibold
                            uppercase tracking-widest text-gold-light border border-gold/30 bg-gold/10">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-gold-light opacity-60"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-gold-light"></span>
                    </span>
                    Admissions open for {{ date('Y') }}–{{ date('y', strtotime('+1 year')) }}
                </div>
            @endif

            <h1 class="font-display text-5xl lg:text-[3.5rem] xl:text-6xl font-bold text-white leading-[1.12] mb-6">
                @if ($heroTitle)
                    {{-- Audit C4 FIX: escape admin-set content to prevent XSS --}}
                    {{ $heroTitle }}
                @elseif (!empty($settings['hero_headline']))
                    {{ $settings['hero_headline'] }}
                @else
                    Shaping <em class="italic text-gold-light">bright minds</em><br>for tomorrow
                @endif
            </h1>

            <p class="text-white/60 text-[17px] leading-relaxed mb-9 max-w-lg">
                {{ $heroContent ?? ($settings['hero_subtext'] ?? 'A world-class learning environment where academic excellence meets character development.') }}
            </p>

            <div class="flex gap-4 flex-wrap">
                <a href="{{ route('admissions') }}"
                   class="inline-flex items-center gap-2 px-7 py-4 rounded-xl bg-gold hover:bg-gold-light text-navy
                          font-semibold text-[15px] transition-all duration-150
                          hover:-translate-y-0.5 hover:shadow-[0_8px_28px_rgba(200,146,42,.45)]
                          active:scale-[0.97]">
                    Apply for Admission
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"
                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </a>
                <a href="{{ route('about') }}"
                   class="inline-flex items-center gap-2 px-7 py-4 rounded-xl border border-white/25 text-white
                          text-[15px] font-medium hover:bg-white/10 hover:border-white/50
                          transition-all duration-150 active:scale-[0.97]">
                    About our school
                </a>
            </div>

            {{-- Trust indicators --}}
            @php
                $trustStats = [
                    [$settings['stat_students'] ?? '1,200+', 'Students'],
                    [$settings['stat_teachers'] ?? '80+',    'Teachers'],
                    [$settings['stat_years']    ?? '30+',    'Years'],
                ];
            @endphp
            <div class="flex gap-7 mt-10 pt-8 border-t border-white/[0.10]">
                @foreach ($trustStats as $stat)
                    <div>
                        <p class="font-display text-2xl font-bold text-white">{{ $stat[0] }}</p>
                        <p class="text-xs text-white/40 uppercase tracking-wider mt-0.5">{{ $stat[1] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Right: photo or quick-access card --}}
        @if ($heroPhoto)
            <div class="rounded-2xl overflow-hidden shadow-2xl ring-1 ring-white/10">
                <img src="{{ $heroPhoto }}" alt="{{ $heroTitle ?? $settings['school_name'] ?? '' }}"
                     class="w-full h-full object-cover" loading="eager">
            </div>
        @else
            <div class="bg-white/[0.05] border border-white/[0.10] rounded-2xl p-7 backdrop-blur-sm">
                <div class="flex items-center justify-between mb-5">
                    <span class="text-xs font-semibold uppercase tracking-widest text-white/40">Quick Access</span>
                    <span class="text-xs px-3 py-1.5 rounded-full bg-gold/20 text-gold-light font-semibold">
                        {{ date('Y') }}–{{ date('y', strtotime('+1 year')) }}
                    </span>
                </div>
                @foreach ($quickItems as $qi)
                    <div class="flex items-center gap-4 py-4 border-b border-white/[0.07] last:border-0 last:pb-0
                                group {{ $qi['route'] ? 'hover:translate-x-1' : 'opacity-60' }} transition-transform duration-150">
                        @if ($qi['route'])
                            <a href="{{ route($qi['route']) }}" class="flex items-center gap-4 w-full">
                        @endif
                        <div class="w-10 h-10 rounded-xl bg-white/[0.07] border border-white/[0.08]
                                    flex items-center justify-center flex-shrink-0 text-gold-light
                                    group-hover:bg-gold/20 transition-colors duration-150">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75"
                                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                {!! $qi['icon'] !!}
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-white truncate">{{ $qi['title'] }}</p>
                            <p class="text-xs text-white/40 mt-0.5">{{ $qi['sub'] }}</p>
                        </div>
                        <svg class="w-4 h-4 text-white/20 group-hover:text-white/50 flex-shrink-0 transition-colors"
                             fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path d="M9 18l6-6-6-6"/>
                        </svg>
                        @if ($qi['route'])
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
