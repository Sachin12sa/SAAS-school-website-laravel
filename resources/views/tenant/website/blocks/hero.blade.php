@php
    $wm        = $wm        ?? [];
    $heroTitle   = isset($block) ? $block->title   : ($wm['title']       ?? null);
    $heroContent = isset($block) ? $block->content : ($wm['subtitle']    ?? $wm['description'] ?? null);
    $heroPhoto   = !empty($wm['photo']) ? asset('storage/'.$wm['photo']) : null;
@endphp

<section class="relative bg-navy overflow-hidden min-h-[600px] flex items-center">
    <div class="absolute inset-0 opacity-[0.04]"
        style="background-image:repeating-linear-gradient(0deg,transparent,transparent 39px,rgba(255,255,255,1) 40px),
              repeating-linear-gradient(90deg,transparent,transparent 39px,rgba(255,255,255,1) 40px)">
    </div>
    <div class="absolute inset-0"
        style="background:radial-gradient(ellipse 80% 60% at 70% 50%,rgba(200,146,42,.10) 0%,transparent 60%)">
    </div>

    <div class="relative max-w-7xl mx-auto px-6 py-20 grid grid-cols-1 lg:grid-cols-2 gap-16 items-center w-full">
        <div>
            @if (!empty($settings['admission_open']) && $settings['admission_open'] === 'true')
                <div
                    class="inline-flex items-center gap-2 mb-5 px-4 py-2 rounded-full text-xs font-semibold
                    uppercase tracking-widest text-gold-light border border-gold/30 bg-gold/10">
                    <span class="w-1.5 h-1.5 rounded-full bg-gold-light animate-pulse"></span>
                    Admissions open for {{ date('Y') }}–{{ date('y', strtotime('+1 year')) }}
                </div>
            @endif

            <h1 class="font-display text-5xl lg:text-6xl font-bold text-white leading-[1.15] mb-6">
                @if ($heroTitle)
                    {!! $heroTitle !!}
                @elseif(!empty($settings['hero_headline']))
                    {!! $settings['hero_headline'] !!}
                @else
                    Shaping <em class="italic text-gold-light">bright minds</em> for tomorrow
                @endif
            </h1>

            <p class="text-white/60 text-lg leading-relaxed mb-8 max-w-lg">
                {{ $heroContent ?? ($settings['hero_subtext'] ?? 'A world-class learning environment where academic excellence meets character development.') }}
            </p>

            <div class="flex gap-4 flex-wrap">
                <a href="{{ route('admissions') }}"
                    class="px-7 py-4 rounded-lg bg-gold hover:bg-gold-light text-navy font-semibold text-[15px]
                  transition-all hover:-translate-y-0.5 hover:shadow-[0_8px_24px_rgba(200,146,42,.4)]">
                    Apply for Admission →
                </a>
                <a href="{{ route('about') }}"
                    class="px-7 py-4 rounded-lg border border-white/25 text-white text-[15px] font-medium
                  hover:bg-white/10 hover:border-white/50 transition-all">
                    About our school
                </a>
            </div>
        </div>

        @if($heroPhoto)
        <div class="rounded-2xl overflow-hidden shadow-2xl">
            <img src="{{ $heroPhoto }}" alt="{{ $heroTitle }}" class="w-full h-full object-cover">
        </div>
        @else
        <div class="bg-white/5 border border-white/10 rounded-2xl p-7">
            <div class="flex items-center justify-between mb-5">
                <span class="text-xs font-semibold uppercase tracking-widest text-white/40">Quick access</span>
                <span class="text-xs px-3 py-1 rounded-full bg-gold/20 text-gold-light font-semibold">
                    {{ date('Y') }}–{{ date('y', strtotime('+1 year')) }}
                </span>
            </div>
            @foreach ([['📋', 'Online Admission Form', 'Apply for the new academic year', 'admissions'], ['📄', 'Download Admit Card', 'For enrolled students', null], ['📊', 'Exam Results', 'View latest results', null], ['🏆', 'Achievements & Awards', 'See our recent honours', null]] as [$icon, $title, $sub, $routeName])
                <div
                    class="flex items-center gap-4 py-4 border-b border-white/[0.07] last:border-0 last:pb-0
                    hover:translate-x-1 transition-transform group
                    {{ $routeName ? 'cursor-pointer' : 'opacity-70' }}">
                    @if ($routeName)
                        <a href="{{ route($routeName) }}" class="flex items-center gap-4 w-full">
                    @endif
                    <div
                        class="w-10 h-10 rounded-lg bg-white/[0.06] flex items-center justify-center text-lg flex-shrink-0">
                        {{ $icon }}
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-white">{{ $title }}</p>
                        <p class="text-xs text-white/40 mt-0.5">{{ $sub }}</p>
                    </div>
                    <span class="text-white/25 group-hover:text-white/60 text-lg transition-colors">›</span>
                    @if ($routeName)
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
        @endif
    </div>
</section>
