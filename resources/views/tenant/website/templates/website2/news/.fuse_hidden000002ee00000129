@extends('tenant.website.templates.website2.layout')
@section('title', 'News — ' . ($settings['school_name'] ?? tenant('name')))

@section('content')
    @include('tenant.website.templates.website2.partials.page-hero', ['hero' => $hero ?? null, 'title' => 'Latest News', 'subtitle' => 'Stories, notices, and achievements from our school.', 'badge' => 'News'])
    <section class="plus-section">
        <div class="plus-container">
            <div class="plus-card-grid">
                @forelse($posts as $post)
                    <a class="plus-card reveal" data-tilt href="{{ route('news.show', $post->slug) }}">
                        @if($post->featured_image)<div class="plus-frame" style="margin:-18px -18px 24px"><img src="{{ url('storage/'.$post->featured_image) }}" alt="{{ $post->title }}" style="height:220px"></div>@endif
                        <p class="plus-kicker">{{ optional($post->published_at)->format('M d, Y') }}</p>
                        <h3>{{ $post->title }}</h3>
                        <p>{{ $post->excerpt ?: str($post->body)->stripTags()->limit(140) }}</p>
                    </a>
                @empty
                    <div class="plus-panel reveal"><h2 class="plus-heading">No news yet.</h2></div>
                @endforelse
            </div>
            <div style="margin-top:42px">{{ $posts->links() }}</div>
        </div>
    </section>
@endsection
