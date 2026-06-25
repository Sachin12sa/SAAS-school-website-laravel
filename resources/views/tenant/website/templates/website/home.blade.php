@extends('tenant.website.templates.website.layouts.app')
@php
    $wm  = $sections['welcome_message'] ?? [];
    $tch = $sections['teachers']        ?? [];
    $tes = $sections['testimonial']     ?? [];
    $svc = $sections['services']        ?? [];
    $sta = $sections['statistics']      ?? [];
    $cta = $sections['cta']             ?? [];
    $opt = $sections['options']         ?? [];
@endphp
@section('title', ($homeHero?->meta_title ?? $opt['page_title'] ?? ($settings['school_name'] ?? tenant('name'))))
@section('meta_description', $homeHero?->meta_description ?? $opt['meta_description'] ?? ($settings['meta_description'] ?? ''))

@section('content')

    {{-- ── HERO: the editable main hero (which becomes slide 1 of its own carousel) ── --}}
    @if ($homeHero)
        @include('tenant.website.templates.website.partials.page-hero', [
            'hero'     => $homeHero,
            'fallback' => ['heading' => $wm['title'] ?? '', 'subheading' => $wm['subtitle'] ?? ''],
        ])
    @elseif ($sliders->count())
        @include('tenant.website.templates.website.blocks.slider', ['sliders' => $sliders])
    @else
        @include('tenant.website.templates.website.blocks.hero', [
            'settings' => $settings,
            'wm'       => $wm,
        ])
    @endif

    {{-- ── TEMPLATE 1 HOMEPAGE BLOCKS ──────────────────────────────────── --}}
    @if(isset($blocks) && $blocks->count())
        @foreach ($blocks as $block)
            @include('tenant.website.templates.website.blocks.template-one-block', [
                'block' => $block,
                'settings' => $settings,
                'news' => $news,
                'events' => $events,
                'teachers' => $teachers,
                'testimonials' => $testimonials,
                'galleries' => $galleries,
            ])
        @endforeach
    @elseif ($page && $page->visibleBlocks->count())
        @foreach ($page->visibleBlocks as $block)
            @includeIf("tenant.website.templates.website.blocks.{$block->type}", ['block' => $block])
        @endforeach
    @else
        {{-- ── STATS BAR ───────────────────────────────────────────────── --}}
        @include('tenant.website.templates.website.blocks.stats', [
            'settings' => $settings,
            'sta'      => $sta,
        ])

        {{-- ── KEY FEATURES (from CMS admin) ──────────────────────────── --}}
        @if ($features->count())
            @include('tenant.website.templates.website.blocks.features', ['features' => $features])
        @endif

        {{-- ── ACADEMIC PROGRAMS (dynamic) ─────────────────────────────── --}}
        @include('tenant.website.partials.home-programs', ['programs' => $programs ?? collect(), 'settings' => $settings])

        {{-- News --}}
        @if ($news->count())
            @include('tenant.website.templates.website.partials.home-news', ['news' => $news])
        @endif

        {{-- Events --}}
        @if ($events->count())
            @include('tenant.website.templates.website.partials.home-events', ['events' => $events])
        @endif

        {{-- Services section (from CMS) --}}
        @if(($svc['show_website'] ?? '1') === '1' && (!empty($svc['title']) || !empty($svc['description'])))
            @include('tenant.website.templates.website.blocks.services', ['svc' => $svc])
        @endif

        {{-- Teachers --}}
        @if(($tch['show_website'] ?? '1') === '1' && $teachers->count())
            @include('tenant.website.templates.website.partials.home-teachers', [
                'teachers' => $teachers,
                'tch'      => $tch,
            ])
        @endif

        {{-- Testimonials --}}
        @if(($tes['show_website'] ?? '1') === '1' && $testimonials->count())
            @include('tenant.website.templates.website.blocks.testimonials', [
                'items' => $testimonials,
                'tes'   => $tes,
            ])
        @endif

        {{-- Gallery (from CMS admin) --}}
        @if ($galleries->count())
            @include('tenant.website.templates.website.blocks.gallery', ['galleries' => $galleries])
        @endif

        {{-- FAQ (from CMS admin) --}}
        @if ($faqs->count())
            @include('tenant.website.templates.website.blocks.faq', ['faqs' => $faqs])
        @endif

        {{-- CTA Banner --}}
        @if(!empty($cta['cta_title']))
            @include('tenant.website.templates.website.blocks.cta', [
                'settings' => $settings,
                'cta'      => $cta,
            ])
        @elseif ($settings['admission_open'] ?? false)
            @include('tenant.website.templates.website.blocks.cta', ['settings' => $settings, 'cta' => []])
        @endif

    @endif

@endsection
