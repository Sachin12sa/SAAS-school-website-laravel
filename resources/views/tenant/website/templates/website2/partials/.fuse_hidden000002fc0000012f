@php
    $title = $hero?->heading ?: ($title ?? 'Explore');
    $subtitle = $hero?->subheading ?: ($subtitle ?? '');
    $badge = $hero?->badge_text ?: ($badge ?? 'Premium Plus');
    $scene = $hero?->template_style ?: 'aurora';
    $motion = $hero?->animation_style ?: 'reveal';
    $align = $hero?->text_align ?: 'center';
    $height = $hero?->min_height ?: '56vh';
    $image = $hero?->bgImageUrl();
@endphp

<section class="plus-hero plus-subhero plus-hero-scene-{{ $scene }} plus-hero-motion-{{ $motion }} plus-hero-align-{{ $align }}" style="min-height:{{ $height }}">
    @if($image)
        <div class="plus-hero-image" style="background-image:url('{{ $image }}');opacity:{{ $hero->safe_opacity }}"></div>
    @endif
    <div class="plus-hero-fallback"></div>
    @if(in_array($scene, ['orbital', 'stellar'], true))
        <div class="plus-hero-orbits" aria-hidden="true"><span></span><span></span><span></span></div>
    @endif
    <div class="plus-hero-content reveal">
        @if($badge)
            <div class="plus-pill"><span class="plus-dot"></span>{{ $badge }}</div>
        @endif
        <h1>{!! str_replace(['<em>', '</em>'], ['<em class="plus-gradient">', '</em>'], e($title)) !!}</h1>
        @if($subtitle)
            <p class="plus-copy" style="max-width:760px;margin-inline:auto">{{ $subtitle }}</p>
        @endif
    </div>
</section>
