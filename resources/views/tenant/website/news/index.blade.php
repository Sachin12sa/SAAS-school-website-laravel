@extends('tenant.website.layouts.app')
@section('title', 'News — ' . ($settings['school_name'] ?? ''))

@section('content')

    <div class="bg-navy py-16 px-6">
        <div class="max-w-7xl mx-auto">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">School news</p>
            <h1 class="font-display text-5xl font-bold text-white">Latest <em class="italic text-gold-light">updates</em></h1>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-16">
        {{-- Tag filters --}}
        @if ($tags->count())
            <div class="flex flex-wrap gap-3 mb-10">
                <a href="{{ route('news.index') }}"
                    class="px-4 py-2 rounded-full text-sm font-medium bg-navy text-white">All</a>
                @foreach ($tags as $tag)
                    <a href="{{ route('news.index', ['tag' => $tag->slug]) }}"
                        class="px-4 py-2 rounded-full text-sm font-medium border border-gray-200 text-gray-600 hover:bg-navy hover:text-white hover:border-navy transition-all">
                        {{ $tag->name }} <span class="text-gray-400 text-xs">({{ $tag->news_posts_count }})</span>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
            @forelse($posts as $post)
                <article
                    class="bg-white border border-gray-100 rounded-xl overflow-hidden hover:-translate-y-1 hover:shadow-xl transition-all duration-300">
                    <div class="aspect-video bg-gradient-to-br from-navy to-navy-mid overflow-hidden">
                        @if ($post->featured_image)
                            <img src="{{ asset($post->featured_image) }}" class="w-full h-full object-cover"
                                alt="{{ $post->title }}">
                        @endif
                    </div>
                    <div class="p-6">
                        <div class="flex items-center gap-3 mb-3">
                            @if ($post->tags->first())
                                <span
                                    class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded bg-gold-pale text-gold">{{ $post->tags->first()->name }}</span>
                            @endif
                            <span class="text-xs text-gray-400">{{ $post->published_at?->format('M d, Y') }}</span>
                        </div>
                        <h2 class="font-display text-lg font-semibold text-navy leading-snug mb-2 line-clamp-2">
                            {{ $post->title }}</h2>
                        <p class="text-sm text-gray-500 line-clamp-3 mb-4">{{ $post->excerpt }}</p>
                        <a href="{{ route('news.show', $post->slug) }}"
                            class="text-sm font-bold text-gold hover:text-gold-light transition-colors">Read more →</a>
                    </div>
                </article>
            @empty
                <div class="col-span-3 text-center py-20 text-gray-400">
                    <p class="text-5xl mb-4">📰</p>
                    <p class="font-display text-xl text-gray-600">No news published yet.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-12">{{ $posts->links() }}</div>
    </div>

@endsection
