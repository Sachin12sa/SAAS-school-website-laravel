{{--
    Reusable page hero partial.
    Usage: @include('tenant.website.templates.website.partials.page-hero', ['hero' => $hero, 'fallback' => ['heading' => 'Default Title']])
--}}
@php
    $hero     = $hero ?? null;
    $fallback = $fallback ?? [];

    $heading    = $hero?->heading    ?? $fallback['heading']    ?? '';
    $subheading = $hero?->subheading ?? $fallback['subheading'] ?? '';
    $badge      = $hero?->badge_text ?? $fallback['badge']      ?? '';
    $btnPText   = $hero?->primary_button_text   ?? '';
    $btnPUrl    = $hero?->primary_button_url    ?? '#';
    $btnSText   = $hero?->secondary_button_text ?? '';
    $btnSUrl    = $hero?->secondary_button_url  ?? '#';
    $bgUrl      = $hero?->bgImageUrl();
    $opacity    = $hero?->safe_opacity ?? 0.22;
    $overlay    = $hero?->overlayGradient() ?? 'linear-gradient(135deg,rgba(6,14,28,0.96) 0%,rgba(13,27,46,0.85) 55%,rgba(200,146,42,0.07) 100%)';
    $badgeStyle = $hero?->badgeInlineStyle() ?? 'background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.14);color:rgba(255,255,255,0.88)';
    $minH       = $hero?->min_height  ?? '68vh';
    $align      = $hero?->text_align  ?? 'center';
    $showRings  = $hero?->show_rings  ?? true;
    $stats      = $hero?->stats       ?? [];
    $metaTitle  = $hero?->meta_title  ?? '';
    $metaDesc   = $hero?->meta_description ?? '';
    $isCenter   = $align === 'center';
    // Template 1 hero entrance animation (per-hero; editorial, distinct from Template 2's
    // Aurora motion). Unknown/empty values fall back to a gentle fade so T1 always animates.
    $t1anims = ['none', 'fade', 'rise', 'zoom', 'underline'];
    $anim    = in_array($hero?->animation_style, $t1anims, true) ? $hero->animation_style : 'fade';
@endphp

@if($metaTitle)  @section('title', $metaTitle)               @endif
@if($metaDesc)   @section('meta_description', $metaDesc)     @endif

@once
@push('styles')
<style>
/* Template 1 hero — calm, school-appropriate entrance motion (one plays on load). */
@keyframes t1hero-fade { from { opacity:0; transform:translateY(22px); } to { opacity:1; transform:none; } }
@keyframes t1hero-rise { from { opacity:0; transform:translateY(30px); } to { opacity:1; transform:none; } }
@keyframes t1hero-zoom { from { transform:scale(1.09); } to { transform:scale(1); } }
@keyframes t1hero-underline { from { transform:scaleX(0); } to { transform:scaleX(1); } }

/* Fade Up — the whole hero settles gently into place. */
.t1hero-anim-fade .t1hero-stack { animation:t1hero-fade 1s cubic-bezier(.22,.61,.36,1) both; }

/* Rise — each line rises in sequence (dignified, editorial). */
.t1hero-anim-rise .t1hero-stack > * { opacity:0; animation:t1hero-rise .85s cubic-bezier(.22,.61,.36,1) both; }
.t1hero-anim-rise .t1hero-stack > *:nth-child(1){ animation-delay:.06s; }
.t1hero-anim-rise .t1hero-stack > *:nth-child(2){ animation-delay:.2s; }
.t1hero-anim-rise .t1hero-stack > *:nth-child(3){ animation-delay:.34s; }
.t1hero-anim-rise .t1hero-stack > *:nth-child(4){ animation-delay:.48s; }
.t1hero-anim-rise .t1hero-stack > *:nth-child(5){ animation-delay:.62s; }

/* Slow Zoom — a calm cinematic push on the background photo. */
.t1hero-anim-zoom .t1hero-stack { animation:t1hero-fade 1s cubic-bezier(.22,.61,.36,1) both; }
.t1hero-anim-zoom .t1hero-bg { animation:t1hero-zoom 16s ease-out both; transform-origin:center; }

/* Underline — the heading gets an animated accent rule (academic, formal). */
.t1hero-anim-underline .t1hero-stack { animation:t1hero-fade 1s cubic-bezier(.22,.61,.36,1) both; }
.t1hero-anim-underline h1 { position:relative; display:inline-block; }
.t1hero-anim-underline h1::after {
    content:""; position:absolute; left:0; right:0; bottom:-12px; height:3px; border-radius:2px;
    background:rgba(200,146,42,.95);
    transform:scaleX(0); transform-origin:left;
    animation:t1hero-underline .9s .55s cubic-bezier(.22,.61,.36,1) forwards;
}

@media (prefers-reduced-motion: reduce) {
    .t1hero[class*="t1hero-anim-"] .t1hero-stack,
    .t1hero[class*="t1hero-anim-"] .t1hero-stack > *,
    .t1hero-anim-zoom .t1hero-bg { animation:none !important; opacity:1 !important; transform:none !important; }
    .t1hero-anim-underline h1::after { animation:none !important; transform:scaleX(1); }
}
</style>
@endpush
@endonce

@php
    // Unified hero: the single (main) hero IS slide 1. If this page has extra slides
    // (each with a heading), render ONE carousel led by the main hero. Empty slides are
    // ignored, so an unfinished slide never blanks the page. One slide → static hero.
    $extraSlides = ($hero && $hero->page_slug)
        ? \App\Models\CmsSlider::forPage($hero->page_slug)->active()->ordered()->get()
            ->filter(fn ($s) => $s->hasContent())->values()
        : collect();

    $heroSlides = $extraSlides->isNotEmpty()
        ? collect([(object) [
            'title'       => $heading,
            'description' => $subheading,
            'btn_text_1'  => $btnPText,
            'btn_url_1'   => $btnPUrl,
            'btn_text_2'  => $btnSText,
            'btn_url_2'   => $btnSUrl,
            'photo'       => $hero?->bg_image_path,
        ]])->merge($extraSlides)
        : collect();
@endphp

@if($heroSlides->isNotEmpty())
    @include('tenant.website.templates.website.blocks.slider', ['sliders' => $heroSlides, 'minHeight' => $minH])
@else
<section class="t1hero t1hero-anim-{{ $anim }} relative bg-navy overflow-hidden flex items-center"
         style="min-height:{{ $minH }};">

    {{-- Background image --}}
    @if($bgUrl)
        <div class="absolute inset-0">
            <img src="{{ $bgUrl }}" alt="" class="t1hero-bg w-full h-full object-cover"
                 style="opacity:{{ $opacity }};" loading="eager">
        </div>
    @endif

    {{-- Overlay gradient --}}
    <div class="absolute inset-0" style="background:{{ $overlay }};"></div>

    {{-- Grid texture --}}
    @if(!$bgUrl)
    <div class="absolute inset-0 opacity-[0.03]"
         style="background-image:repeating-linear-gradient(0deg,transparent,transparent 39px,rgba(255,255,255,1) 40px),
                repeating-linear-gradient(90deg,transparent,transparent 39px,rgba(255,255,255,1) 40px)">
    </div>
    @endif

    {{-- Decorative rings --}}
    @if($showRings)
    <div class="absolute top-0 right-0 w-72 h-72 rounded-full border-[70px] border-gold/[0.05]
                translate-x-1/3 -translate-y-1/3 pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-48 h-48 rounded-full border-[50px] border-gold/[0.04]
                -translate-x-1/4 translate-y-1/4 pointer-events-none"></div>
    @endif

    {{-- Bottom fade --}}
    <div class="absolute bottom-0 left-0 right-0 h-20"
         style="background:linear-gradient(to top,rgba(13,37,69,.4),transparent)"></div>

    <div class="relative max-w-7xl mx-auto px-6 py-20 w-full {{ $isCenter ? 'text-center' : '' }}">
        <div class="t1hero-stack {{ $isCenter ? 'max-w-3xl mx-auto' : 'max-w-2xl' }}">

            {{-- Badge --}}
            @if($badge)
                <div class="inline-flex items-center gap-2 mb-5 px-4 py-2 rounded-full
                            text-xs font-semibold uppercase tracking-widest"
                     style="{{ $badgeStyle }}">
                    {{ $badge }}
                </div>
            @endif

            {{-- Heading --}}
            @if($heading)
                <h1 class="font-display text-4xl lg:text-5xl xl:text-6xl font-bold text-white leading-[1.12] mb-5">
                    {!! $heading !!}
                </h1>
            @endif

            {{-- Subheading --}}
            @if($subheading)
                <p class="text-white/65 text-[17px] leading-relaxed mb-8 max-w-2xl {{ $isCenter ? 'mx-auto' : '' }}">
                    {{ $subheading }}
                </p>
            @endif

            {{-- CTA Buttons --}}
            @if($btnPText || $btnSText)
                <div class="flex gap-4 flex-wrap {{ $isCenter ? 'justify-center' : '' }}">
                    @if($btnPText)
                        <a href="{{ $btnPUrl }}"
                           class="inline-flex items-center gap-2 px-7 py-4 rounded-xl
                                  bg-gold hover:bg-gold-light text-navy font-semibold text-[15px]
                                  transition-all duration-150
                                  hover:-translate-y-0.5 hover:shadow-[0_8px_28px_rgba(200,146,42,.45)]
                                  active:scale-[0.97]">
                            {{ $btnPText }}
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"
                                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M5 12h14M12 5l7 7-7 7"/>
                            </svg>
                        </a>
                    @endif
                    @if($btnSText)
                        <a href="{{ $btnSUrl }}"
                           class="inline-flex items-center gap-2 px-7 py-4 rounded-xl
                                  border border-white/25 text-white text-[15px] font-medium
                                  hover:bg-white/10 hover:border-white/50
                                  transition-all duration-150 active:scale-[0.97]">
                            {{ $btnSText }}
                        </a>
                    @endif
                </div>
            @endif

            {{-- Stats strip --}}
            @if(!empty($stats))
                <div class="flex flex-wrap gap-8 mt-10 pt-8 border-t border-white/[0.10]
                            {{ $isCenter ? 'justify-center' : '' }}">
                    @foreach($stats as $stat)
                        @if(!empty($stat['value']))
                            <div>
                                <p class="font-display text-2xl font-bold text-white">{{ $stat['value'] }}</p>
                                <p class="text-xs text-white/40 uppercase tracking-wider mt-0.5">{{ $stat['label'] ?? '' }}</p>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

        </div>
    </div>
</section>
@endif
