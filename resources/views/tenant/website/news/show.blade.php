@extends('tenant.website.layouts.app')
@section('title', $post->meta_title ?: $post->title)
@section('meta_description', $post->meta_description ?: $post->excerpt)

@section('content')

    {{-- Banner --}}
    <div class="bg-navy py-14 px-6">
        <div class="max-w-4xl mx-auto">
            <div class="flex flex-wrap items-center gap-3 mb-4">
                @if ($post->tags->first())
                    <span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded bg-gold/20 text-gold">
                        {{ $post->tags->first()->name }}
                    </span>
                @endif
                <span class="text-white/50 text-sm">{{ $post->published_at?->format('F d, Y') }}</span>
            </div>
            <h1 class="font-display text-4xl md:text-5xl font-bold text-white leading-tight">{{ $post->title }}</h1>
            @if ($post->excerpt)
                <p class="text-white/70 mt-4 text-lg leading-relaxed max-w-3xl">{{ $post->excerpt }}</p>
            @endif
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-6 py-14">

        {{-- Featured Image --}}
        @if ($post->featured_image)
            <div class="rounded-2xl overflow-hidden mb-10 shadow-lg">
                <img src="{{ asset($post->featured_image) }}" alt="{{ $post->title }}" class="w-full object-cover max-h-[480px]">
            </div>
        @endif

        {{-- Article body --}}
        <div class="prose prose-lg prose-navy max-w-none text-gray-700 leading-relaxed [&>h2]:font-display [&>h2]:text-2xl [&>h2]:text-navy [&>h2]:font-bold [&>h2]:mt-8 [&>h2]:mb-4 [&>p]:mb-5 [&>ul]:list-disc [&>ul]:pl-6 [&>ol]:list-decimal [&>ol]:pl-6">
            {!! $post->body !!}
        </div>

        {{-- Tags --}}
        @if ($post->tags->count())
            <div class="flex flex-wrap gap-2 mt-10 pt-8 border-t border-gray-100">
                <span class="text-sm font-semibold text-gray-500 mr-2">Tags:</span>
                @foreach ($post->tags as $tag)
                    <a href="{{ route('news.index', ['tag' => $tag->slug]) }}"
                       class="px-3 py-1.5 rounded-full text-sm bg-gray-100 text-gray-600 hover:bg-navy hover:text-white transition-all">
                        {{ $tag->name }}
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Back link --}}
        <div class="mt-10">
            <a href="{{ route('news.index') }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-gold hover:text-gold-light transition-colors">
                ← Back to all news
            </a>
        </div>
    </div>

    {{-- Related posts --}}
    @if ($related->count())
        <div class="bg-gray-50 py-14 px-6">
            <div class="max-w-7xl mx-auto">
                <h2 class="font-display text-2xl font-bold text-navy mb-8">Related articles</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
                    @foreach ($related as $r)
                        <article class="bg-white border border-gray-100 rounded-xl overflow-hidden hover:-translate-y-1 hover:shadow-xl transition-all duration-300">
                            <div class="aspect-video bg-gradient-to-br from-navy to-navy-mid overflow-hidden">
                                @if ($r->featured_image)
                                    <img src="{{ asset($r->featured_image) }}" class="w-full h-full object-cover" alt="{{ $r->title }}">
                                @endif
                            </div>
                            <div class="p-5">
                                <p class="text-xs text-gray-400 mb-2">{{ $r->published_at?->format('M d, Y') }}</p>
                                <h3 class="font-display text-base font-semibold text-navy leading-snug mb-3 line-clamp-2">{{ $r->title }}</h3>
                                <a href="{{ route('news.show', $r->slug) }}" class="text-sm font-bold text-gold hover:text-gold-light transition-colors">Read →</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

@endsection
