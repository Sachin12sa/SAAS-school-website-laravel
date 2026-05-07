@extends('tenant.website.templates.website2.layout')
@section('title', ($hero?->meta_title ?: $page->meta_title ?: $page->title) . ' — ' . ($settings['school_name'] ?? tenant('name')))
@section('meta_description', $hero?->meta_description ?: ($page->meta_description ?? ''))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', [
        'hero' => $hero ?? null,
        'title' => $page->title,
        'subtitle' => $page->content ? '' : 'Dynamic page content',
        'badge' => 'Aurora Page',
    ])

    @if($page->visibleBlocks->count())
        @foreach($page->visibleBlocks as $block)
            @include('tenant.website.templates.website2.partials.section-block', [
                'block' => $block,
                'faqs' => $faqs ?? collect(),
                'testimonials' => $testimonials ?? collect(),
                'galleries' => $galleries ?? collect(),
                'news' => $news ?? collect(),
                'events' => $events ?? collect(),
                'teachers' => $teachers ?? collect(),
            ])
        @endforeach
    @elseif($page->content)
        <section class="plus-section">
            <div class="plus-container plus-panel reveal">
                <div class="plus-copy">{!! $page->content !!}</div>
            </div>
        </section>
    @else
        <section class="plus-section">
            <div class="plus-container plus-panel reveal" style="text-align:center">
                <p class="plus-kicker" style="display:inline-block">Coming Soon</p>
                <h2 class="plus-heading">This page is being prepared.</h2>
            </div>
        </section>
    @endif
@endsection
