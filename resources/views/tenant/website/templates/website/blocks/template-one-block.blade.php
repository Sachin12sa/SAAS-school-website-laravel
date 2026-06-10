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
    .template-social-icons { display:flex; gap:14px; flex-wrap:wrap; margin-top:28px; }
    .template-social-icons a { width:52px; height:52px; border-radius:999px; display:grid; place-items:center; background:var(--c-navy,#0D1B2E); color:#fff; font-weight:800; font-size:13px; text-transform:uppercase; box-shadow:0 16px 34px rgba(13,27,46,.16); transition:transform .2s ease, background .2s ease; }
    .template-social-icons a:hover { transform:translateY(-3px); background:#8B1538; }
    .template-social-grid { display:grid; grid-template-columns:1fr 1fr 1fr; gap:28px; margin-top:54px; align-items:stretch; }
    .template-social-card { position:relative; overflow:hidden; min-height:340px; border-radius:18px; background:radial-gradient(circle at 18% 20%,rgba(255,255,255,.12),transparent 26%),linear-gradient(135deg,#071A2F,#8B1538); color:#fff; box-shadow:0 24px 70px rgba(7,26,47,.16); display:flex; align-items:flex-end; padding:26px; isolation:isolate; }
    .template-social-card:after { content:""; position:absolute; inset:0; background:linear-gradient(to top,rgba(7,26,47,.78),transparent 60%); z-index:-1; }
    .template-social-card strong { font-size:14px; letter-spacing:.08em; text-transform:uppercase; }
    .template-social-embed { min-height:340px; border-radius:18px; border:1px solid rgba(13,27,46,.1); background:#fff; box-shadow:0 24px 70px rgba(7,26,47,.14); overflow:hidden; display:flex; flex-direction:column; }
    .template-social-profile { height:64px; padding:14px 18px; display:flex; align-items:center; justify-content:space-between; gap:14px; border-bottom:1px solid rgba(13,27,46,.08); color:#071A2F; }
    .template-social-profile span { display:block; font-size:12px; color:#6b7280; margin-top:2px; }
    .template-social-profile a { background:#1687f3; color:#fff; padding:8px 13px; border-radius:7px; font-size:13px; font-weight:800; white-space:nowrap; }
    .template-social-preview { flex:1; min-height:250px; display:grid; place-items:center; text-align:center; padding:24px; background:linear-gradient(135deg,#eef2f6,#fff); color:#071A2F; }
    .template-social-preview .mark { width:118px; height:118px; border-radius:50%; background:linear-gradient(135deg,#071A2F,#8B1538); color:#fff; display:grid; place-items:center; font-family:var(--font-display,serif); font-size:42px; margin:0 auto 18px; }
    .program-balanced-grid { display:grid; grid-template-columns:repeat(12,minmax(0,1fr)); gap:28px; }
    .program-balanced-card { grid-column:span 4; }
    .program-count-1 .program-balanced-card { grid-column:4 / span 6; }
    .program-count-2 .program-balanced-card,
    .program-count-4 .program-balanced-card { grid-column:span 6; }
    .program-count-3 .program-balanced-card:first-child { grid-column:5 / span 4; }
    .program-count-3 .program-balanced-card:nth-child(n+2) { grid-column:span 6; }
    .program-count-5 .program-balanced-card:nth-child(-n+2) { grid-column:span 6; }
    .program-count-5 .program-balanced-card:nth-child(n+3) { grid-column:span 4; }
    .program-count-7 .program-balanced-card:nth-child(-n+4),
    .program-count-8 .program-balanced-card { grid-column:span 3; }
    .program-count-7 .program-balanced-card:nth-child(n+5) { grid-column:span 4; }
    @media(max-width:900px){.program-balanced-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.program-balanced-card,.program-count-1 .program-balanced-card,.program-count-2 .program-balanced-card,.program-count-3 .program-balanced-card:first-child,.program-count-3 .program-balanced-card:nth-child(n+2),.program-count-4 .program-balanced-card,.program-count-5 .program-balanced-card:nth-child(-n+2),.program-count-5 .program-balanced-card:nth-child(n+3),.program-count-7 .program-balanced-card:nth-child(-n+4),.program-count-7 .program-balanced-card:nth-child(n+5),.program-count-8 .program-balanced-card{grid-column:span 1}}
    @media(max-width:640px){.program-balanced-grid{grid-template-columns:1fr}}
    @media(max-width:900px){.template-social-grid{grid-template-columns:1fr}.template-social-card,.template-social-embed{min-height:280px}}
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
        @php
            $cmsPrograms = ($programs ?? collect())->isNotEmpty()
                ? $programs
                : \App\Models\CmsProgram::published()->where('show_on_home', true)->ordered()->get();
            $programCount = $cmsPrograms->isNotEmpty() ? $cmsPrograms->count() : count($extra['items'] ?? []);
        @endphp
        <section class="py-24 px-6 {{ $sectionClass }}">
            <div class="max-w-7xl mx-auto">
                <div class="text-center max-w-3xl mx-auto mb-12" data-animate>
                    <p class="section-tag text-xs font-semibold uppercase tracking-widest mb-3 template-block-accent">Programs</p>
                    <h2 class="font-display text-4xl lg:text-5xl font-bold">{{ $block->title }}</h2>
                    @if($block->subtitle)<p class="mt-4 opacity-70">{{ $block->subtitle }}</p>@endif
                </div>
                <div class="program-balanced-grid program-count-{{ min($programCount, 8) }}">
                    @forelse($cmsPrograms as $program)
                        <a href="{{ route('academics.program', $program->slug) }}" class="template-block-card program-balanced-card block overflow-hidden">
                            <div class="h-44 bg-navy/10">
                                @if($program->coverUrl())
                                    <img src="{{ $program->coverUrl() }}" alt="{{ $program->name }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full grid place-items-center text-white font-semibold" style="background:linear-gradient(135deg,var(--c-navy,#0D1B2E),color-mix(in srgb,var(--c-gold,#C9A227),black 24%));">{{ $program->name }}</div>
                                @endif
                            </div>
                            <div class="p-7">
                                <span class="text-[11px] font-bold uppercase tracking-widest template-block-accent">{{ $program->badge ?: 'Program' }}</span>
                                <h3 class="font-display text-2xl font-bold mt-3 mb-3 text-navy">{{ $program->name }}</h3>
                                <p class="text-gray-500 leading-relaxed">{{ \Illuminate\Support\Str::limit($program->summary, 120) }}</p>
                            </div>
                        </a>
                    @empty
                        @foreach(($extra['items'] ?? []) as $item)
                            <a href="{{ $item['url'] ?? $buttonUrl }}" class="template-block-card program-balanced-card p-7 block">
                                <span class="text-[11px] font-bold uppercase tracking-widest template-block-accent">{{ $item['badge'] ?? 'Program' }}</span>
                                <h3 class="font-display text-2xl font-bold mt-3 mb-3 text-navy">{{ $item['title'] ?? '' }}</h3>
                                <p class="text-gray-500 leading-relaxed">{{ $item['description'] ?? '' }}</p>
                            </a>
                        @endforeach
                    @endforelse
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

    @case('social_embed')
        @php
            $links = collect($extra['links'] ?? [])->filter(fn ($link) => !empty($link['url']));
            $cards = collect($extra['cards'] ?? []);
            $embed = $extra['embed'] ?? [];
        @endphp
        <section class="py-24 px-6 bg-white text-navy">
            <div class="max-w-7xl mx-auto">
                <div data-animate>
                    <p class="section-tag text-xs font-semibold uppercase tracking-widest mb-4" style="color:#b91c1c">{{ $block->subtitle ?: 'On Social Media' }}</p>
                    <h2 class="font-display text-4xl lg:text-6xl font-bold text-navy">{{ $block->title }}</h2>
                    @if($block->content)<div class="mt-6 max-w-3xl text-gray-600">{!! $block->content !!}</div>@endif
                    @if($links->isNotEmpty())
                        <div class="template-social-icons">
                            @foreach($links as $link)
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener" aria-label="{{ $link['name'] ?? $link['label'] ?? 'Social link' }}">
                                    {{ $link['label'] ?? '•' }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="template-social-grid">
                    @foreach($cards as $card)
                        @if(!empty($card['featured']))
                            <div class="template-social-embed" data-animate data-animate-delay="150">
                                <div class="template-social-profile">
                                    <div>
                                        <strong>{{ $embed['handle'] ?? 'shiksha__sadan' }}</strong>
                                        <span>{{ $embed['followers'] ?? 'Follow us for updates' }}</span>
                                    </div>
                                    <a href="{{ $embed['url'] ?? $card['url'] ?? '#' }}" target="_blank" rel="noopener">View profile</a>
                                </div>
                                <a class="template-social-preview" href="{{ $embed['url'] ?? $card['url'] ?? '#' }}" target="_blank" rel="noopener">
                                    <div>
                                        <div class="mark">ig</div>
                                        <strong>{{ $card['title'] ?? ($embed['title'] ?? 'Instagram') }}</strong>
                                        <p class="mt-2 text-sm text-gray-500">Open the embedded social profile link.</p>
                                    </div>
                                </a>
                            </div>
                        @else
                            <a class="template-social-card" href="{{ $card['url'] ?? '#' }}" target="_blank" rel="noopener" data-animate data-animate-delay="{{ $loop->first ? '0' : '300' }}">
                                <strong>{{ $card['title'] ?? 'Social Update' }}</strong>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>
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
