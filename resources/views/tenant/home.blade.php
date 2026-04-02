@extends('tenant.layouts.app')

@section('title', $settings['school_name'] ?? tenant('name'))
@section('meta_description', $settings['meta_description'] ?? '')

@section('content')

    {{-- HERO BLOCK --}}
    @include('tenant.blocks.hero', ['settings' => $settings])

    {{-- STATS BAR --}}
    @include('tenant.blocks.stats', ['settings' => $settings])

    {{-- DYNAMIC PAGE BLOCKS (if homepage has configured blocks) --}}
    @if ($page && $page->visibleBlocks->count())
        @foreach ($page->visibleBlocks as $block)
            @includeIf("tenant.blocks.{$block->type}", ['block' => $block])
        @endforeach
    @else
        {{-- Default sections when no blocks configured --}}

        {{-- NEWS --}}
        @if ($news->count())
            @include('tenant.partials.home-news', ['news' => $news])
        @endif

        {{-- EVENTS --}}
        @if ($events->count())
            @include('tenant.partials.home-events', ['events' => $events])
        @endif

        {{-- TEACHERS --}}
        @if ($teachers->count())
            @include('tenant.partials.home-teachers', ['teachers' => $teachers])
        @endif

        {{-- TESTIMONIALS --}}
        @if ($testimonials->count())
            @include('tenant.blocks.testimonials', ['items' => $testimonials])
        @endif

        {{-- CTA BANNER --}}
        @if ($settings['admission_open'] ?? false)
            @include('tenant.blocks.cta', ['settings' => $settings])
        @endif
    @endif

@endsection
