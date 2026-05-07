@extends('tenant.website.templates.website2.layout')
@section('title', $post->title . ' — ' . ($settings['school_name'] ?? tenant('name')))
@section('meta_description', $post->meta_description ?: $post->excerpt)

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => null, 'title' => $post->title, 'subtitle' => $post->excerpt, 'badge' => optional($post->published_at)->format('M d, Y') ?: 'News'])
    <section class="plus-section">
        <article class="plus-container plus-panel reveal" style="max-width:960px">
            @if($post->featured_image)<div class="plus-frame" style="margin-bottom:34px"><img src="{{ url('storage/'.$post->featured_image) }}" alt="{{ $post->title }}"></div>@endif
            <div class="plus-copy">{!! $post->body !!}</div>
        </article>
    </section>
@endsection
