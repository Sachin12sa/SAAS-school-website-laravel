@extends('tenant.website.layouts.app')
@php
    $wm  = $sections['welcome_message'] ?? [];
    $tch = $sections['teachers']        ?? [];
    $tes = $sections['testimonial']     ?? [];
    $svc = $sections['services']        ?? [];
    $sta = $sections['statistics']      ?? [];
    $cta = $sections['cta']             ?? [];
    $opt = $sections['options']         ?? [];
@endphp
@section('title', ($opt['page_title'] ?? ($settings['school_name'] ?? tenant('name'))))
@section('meta_description', $opt['meta_description'] ?? ($settings['meta_description'] ?? ''))

@section('content')

    {{-- ── HERO (Welcome Message section) ─────────────────── --}}
    @include('tenant.website.blocks.hero', [
        'settings' => $settings,
        'wm'       => $wm,
    ])

    {{-- ── STATS BAR ────────────────────────────────────────── --}}
    @include('tenant.website.blocks.stats', [
        'settings' => $settings,
        'sta'      => $sta,
    ])

    {{-- ── DYNAMIC PAGE BLOCKS or DEFAULT SECTIONS ──────────── --}}
    @if ($page && $page->visibleBlocks->count())
        @foreach ($page->visibleBlocks as $block)
            @includeIf("tenant.website.blocks.{$block->type}", ['block' => $block])
        @endforeach
    @else

        {{-- News --}}
        @if ($news->count())
            @include('tenant.website.partials.home-news', ['news' => $news])
        @endif

        {{-- Events --}}
        @if ($events->count())
            @include('tenant.website.partials.home-events', ['events' => $events])
        @endif

        {{-- Services section (from CMS) --}}
        @if(($svc['show_website'] ?? '1') === '1' && (!empty($svc['title']) || !empty($svc['description'])))
            @include('tenant.website.blocks.services', ['svc' => $svc])
        @endif

        {{-- Teachers --}}
        @if(($tch['show_website'] ?? '1') === '1' && $teachers->count())
            @include('tenant.website.partials.home-teachers', [
                'teachers' => $teachers,
                'tch'      => $tch,
            ])
        @endif

        {{-- Testimonials --}}
        @if(($tes['show_website'] ?? '1') === '1' && $testimonials->count())
            @include('tenant.website.blocks.testimonials', [
                'items' => $testimonials,
                'tes'   => $tes,
            ])
        @endif

        {{-- CTA Banner --}}
        @if(!empty($cta['cta_title']))
            @include('tenant.website.blocks.cta', [
                'settings' => $settings,
                'cta'      => $cta,
            ])
        @elseif ($settings['admission_open'] ?? false)
            @include('tenant.website.blocks.cta', ['settings' => $settings, 'cta' => []])
        @endif

    @endif

@endsection
