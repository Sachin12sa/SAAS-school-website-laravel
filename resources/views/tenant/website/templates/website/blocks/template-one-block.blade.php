@php
    $extra = $block->merged_extra;
    $accent = $extra['accent'] ?? ($settings['secondary_color'] ?? '#C9A227');
    $bg = $extra['background'] ?? 'white';
    $sectionClass = match ($bg) {
        'dark', 'navy' => 'bg-navy text-white',
        'cream' => 'bg-cream text-navy',
        default => 'bg-white text-navy',
    };
    $buttonUrl = $block->button_url ?: '#';
@endphp

@once
<style>
    .template-block-card { border:1px solid rgba(13,27,46,.08); border-radius:18px; background:#fff; box-shadow:0 18px 45px rgba(13,27,46,.08); transition:transform .25s ease, box-shadow .25s ease; }
    .template-block-card:hover { transform:translateY(-4px); box-shadow:0 24px 60px rgba(13,27,46,.13); }
    .template-block-dark-card { background:rgba(255,255,255,.07); border-color:rgba(255,255,255,.12); box-shadow:none; }
    .template-block-accent { color:var(--c-gold, #C9A227); }
    .template-block-dot { width:8px; height:8px; border-radius:999px; background:var(--c-gold, #C9A227); display:inline-block; }
</style>
@endonce

@switch($block->type)
    @case('stats')
        <section class="py-14 px-6 bg-navy text-white">
            <div class="max-w-6xl mx-auto grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach ([
                    ['value' => $extra['students'] ?? '500+', 'label' => 'Students'],
                    ['value' => $extra['teachers'] ?? '40+', 'label' => 'Teachers'],
                    ['value' => $extra['years'] ?? '26', 'label' => 'Years'],
                    ['value' => $extra['programmes'] ?? '3', 'label' => 'Programmes'],
                ] as $stat)
                    <div class="template-block-card template-block-dark-card p-6 text-center">
                        <div class="font-display text-4xl font-bold template-block-accent">{{ $stat['value'] }}</div>
                        <div class="mt-2 text-xs uppercase tracking-widest text-white/55">{{ $stat['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </section>
        @break

    @case('about_intro')
        <section class="py-24 px-6 {{ $sectionClass }}">
            <div class="max-w-7xl mx-auto grid lg:grid-cols-2 gap-12 items-center">
                <div data-animate>
                    @if(!empty($extra['badge']))<p class="section-tag text-xs font-semibold uppercase tracking-widest mb-3 template-block-accent">{{ $extra['badge'] }}</p>@endif
                    <h2 class="font-display text-4xl lg:text-5xl font-bold mb-6">{{ $block->title }}</h2>
                    @if($block->subtitle)<p class="text-lg opacity-70 mb-5">{{ $block->subtitle }}</p>@endif
                    <div class="prose max-w-none opacity-75">{!! $block->content !!}</div>
                    @if($block->button_text)
                        <a href="{{ $buttonUrl }}" class="inline-flex mt-8 px-6 py-3 rounded-xl font-semibold bg-gold text-navy">{{ $block->button_text }}</a>
                    @endif
                </div>
                <div class="template-block-card overflow-hidden min-h-[320px] bg-navy/5">
                    @if($block->image_url)
                        <img src="{{ $block->image_url }}" alt="{{ $block->title }}" class="w-full h-full object-cover">
                    @else
                        <div class="h-full min-h-[320px] flex items-center justify-center font-display text-7xl text-navy/10">{{ strtoupper(substr($settings['school_name'] ?? tenant('name'), 0, 1)) }}</div>
                    @endif
                </div>
            </div>
        </section>
        @break

    @case('programs')
        <section class="py-24 px-6 {{ $sectionClass }}">
            <div class="max-w-7xl mx-auto">
                <div class="text-center max-w-3xl mx-auto mb-12" data-animate>
                    <p class="section-tag text-xs font-semibold uppercase tracking-widest mb-3 template-block-accent">Programs</p>
                    <h2 class="font-display text-4xl lg:text-5xl font-bold">{{ $block->title }}</h2>
                    @if($block->subtitle)<p class="mt-4 opacity-70">{{ $block->subtitle }}</p>@endif
                </div>
                <div class="grid md:grid-cols-3 gap-7">
                    @foreach(($extra['items'] ?? []) as $item)
                        <a href="{{ $item['url'] ?? $buttonUrl }}" class="template-block-card p-7 block">
                            <span class="text-[11px] font-bold uppercase tracking-widest template-block-accent">{{ $item['badge'] ?? 'Program' }}</span>
                            <h3 class="font-display text-2xl font-bold mt-3 mb-3 text-navy">{{ $item['title'] ?? '' }}</h3>
                            <p class="text-gray-500 leading-relaxed">{{ $item['description'] ?? '' }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
        @break

    @case('values')
        <section class="py-24 px-6 {{ $sectionClass }}">
            <div class="max-w-7xl mx-auto grid lg:grid-cols-[.9fr_1.1fr] gap-12 items-start">
                <div data-animate>
                    <p class="section-tag text-xs font-semibold uppercase tracking-widest mb-3 template-block-accent">Values</p>
                    <h2 class="font-display text-4xl lg:text-5xl font-bold mb-4">{{ $block->title }}</h2>
                    @if($block->subtitle)<p class="opacity-70">{{ $block->subtitle }}</p>@endif
                </div>
                <div class="grid sm:grid-cols-2 gap-5">
                    @foreach(($extra['items'] ?? []) as $item)
                        <div class="template-block-card p-6">
                            <div class="w-10 h-10 rounded-full bg-gold text-navy flex items-center justify-center font-bold mb-4">{{ $item['number'] ?? $loop->iteration }}</div>
                            <h3 class="font-display text-xl font-bold text-navy">{{ $item['title'] ?? '' }}</h3>
                            <p class="mt-2 text-gray-500">{{ $item['description'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        @break

    @case('legacy')
        <section class="py-24 px-6 {{ $sectionClass }}">
            <div class="max-w-5xl mx-auto">
                <div class="text-center mb-12">
                    <p class="section-tag text-xs font-semibold uppercase tracking-widest mb-3 template-block-accent">Our Story</p>
                    <h2 class="font-display text-4xl lg:text-5xl font-bold">{{ $block->title }}</h2>
                    @if($block->content)<p class="mt-5 opacity-70 leading-relaxed">{{ $block->content }}</p>@endif
                </div>
                <div class="space-y-4">
                    @foreach(($extra['timeline'] ?? []) as $item)
                        <div class="template-block-card p-5 flex gap-5 items-start">
                            <strong class="font-display text-3xl template-block-accent min-w-[88px]">{{ $item['year'] ?? '' }}</strong>
                            <p class="text-gray-600 mt-1">{{ $item['text'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        @break

    @case('news_feed')
        @if($news->count())
            @include('tenant.website.templates.website.partials.home-news', ['news' => $news])
        @endif
        @break

    @case('events_feed')
        @if($events->count())
            @include('tenant.website.templates.website.partials.home-events', ['events' => $events])
        @endif
        @break

    @case('gallery_preview')
        @if($galleries->count())
            @include('tenant.website.templates.website.blocks.gallery', ['galleries' => $galleries])
        @endif
        @break

    @case('testimonial_slider')
        @if($testimonials->count())
            @include('tenant.website.templates.website.blocks.testimonials', ['items' => $testimonials])
        @endif
        @break

    @case('contact_strip')
        <section class="py-20 px-6 bg-white">
            <div class="max-w-6xl mx-auto template-block-card p-8 md:p-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div>
                    <p class="section-tag text-xs font-semibold uppercase tracking-widest mb-3 template-block-accent">Contact</p>
                    <h2 class="font-display text-3xl md:text-4xl font-bold text-navy">{{ $block->title }}</h2>
                    @if($block->subtitle)<p class="mt-3 text-gray-500">{{ $block->subtitle }}</p>@endif
                </div>
                @if($block->button_text)
                    <a href="{{ $buttonUrl }}" class="inline-flex px-6 py-3 rounded-xl font-semibold bg-navy text-white">{{ $block->button_text }}</a>
                @endif
            </div>
        </section>
        @break

    @case('cta_banner')
        <section class="py-24 px-6 bg-navy text-white relative overflow-hidden">
            <div class="absolute inset-0 opacity-30 pointer-events-none" style="background:radial-gradient(circle at 50% 30%, {{ $accent }}55, transparent 34%);"></div>
            <div class="max-w-4xl mx-auto text-center relative">
                <p class="section-tag text-xs font-semibold uppercase tracking-widest mb-3 template-block-accent">Admissions</p>
                <h2 class="font-display text-4xl lg:text-5xl font-bold">{{ $block->title }}</h2>
                @if($block->subtitle)<p class="mt-5 text-white/70">{{ $block->subtitle }}</p>@endif
                @if($block->button_text)
                    <a href="{{ $buttonUrl }}" class="inline-flex mt-8 px-7 py-3 rounded-xl font-semibold bg-gold text-navy">{{ $block->button_text }}</a>
                @endif
            </div>
        </section>
        @break
    @default
        @include('tenant.website.templates.website.blocks.page-section-block', compact('block', 'settings', 'news', 'events', 'teachers', 'testimonials', 'galleries'))
@endswitch
