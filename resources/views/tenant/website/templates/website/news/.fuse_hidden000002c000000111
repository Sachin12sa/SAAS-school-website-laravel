@extends('tenant.website.templates.website.layouts.app')
@section('title', $post->meta_title ?: $post->title)
@section('meta_description', $post->meta_description ?: $post->excerpt)
@if ($post->featured_image)
    @section('og_image', url($post->featured_image))
@endif

@section('content')

    {{-- Banner --}}
    <div class="bg-navy py-16 px-6 relative overflow-hidden">
        <div class="absolute inset-0 page-banner-overlay opacity-60"></div>
        <div class="max-w-4xl mx-auto relative">
            {{-- Breadcrumb --}}
            <nav class="flex items-center gap-2 text-xs text-white/40 mb-5 font-medium">
                <a href="{{ route('tenant.home') }}" class="hover:text-white transition-colors">Home</a>
                <span>/</span>
                <a href="{{ route('news.index') }}" class="hover:text-white transition-colors">News</a>
                <span>/</span>
                <span class="text-white/60 truncate max-w-xs">{{ Str::limit($post->title, 40) }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-3 mb-4">
                @if ($post->tags->first())
                    <span class="text-[11px] font-bold uppercase tracking-wider px-3 py-1.5 rounded-full bg-gold/20 text-gold-light border border-gold/20">
                        {{ $post->tags->first()->name }}
                    </span>
                @endif
                <time class="text-white/50 text-sm flex items-center gap-1.5"
                      datetime="{{ $post->published_at?->toDateString() }}">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    {{ $post->published_at?->format('F d, Y') }}
                </time>
                @if ($post->author)
                    <span class="text-white/50 text-sm flex items-center gap-1.5">
                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>
                        </svg>
                        {{ $post->author->name }}
                    </span>
                @endif
            </div>

            <h1 class="font-display text-4xl md:text-5xl font-bold text-white leading-tight">{{ $post->title }}</h1>
            @if ($post->excerpt)
                <p class="text-white/65 mt-4 text-lg leading-relaxed max-w-3xl">{{ $post->excerpt }}</p>
            @endif
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-6 py-14">

        {{-- Featured Image --}}
        @if ($post->featured_image)
            <div class="rounded-2xl overflow-hidden mb-10 shadow-xl ring-1 ring-gray-100">
                <img src="{{ url($post->featured_image) }}" alt="{{ $post->title }}"
                     class="w-full object-cover max-h-[480px]" loading="eager" width="896" height="480">
            </div>
        @endif

        {{-- Article body --}}
        <div class="prose prose-lg max-w-none text-gray-700 leading-relaxed
                    [&>h2]:font-display [&>h2]:text-2xl [&>h2]:text-navy [&>h2]:font-bold [&>h2]:mt-10 [&>h2]:mb-4
                    [&>h3]:font-display [&>h3]:text-xl [&>h3]:text-navy [&>h3]:font-semibold [&>h3]:mt-8 [&>h3]:mb-3
                    [&>p]:mb-5 [&>p]:text-[16px] [&>p]:leading-[1.8]
                    [&>ul]:list-disc [&>ul]:pl-6 [&>ul]:mb-5 [&>ul>li]:mb-1.5
                    [&>ol]:list-decimal [&>ol]:pl-6 [&>ol]:mb-5
                    [&>blockquote]:border-l-4 [&>blockquote]:border-gold [&>blockquote]:pl-5 [&>blockquote]:italic [&>blockquote]:text-gray-500 [&>blockquote]:my-6
                    [&>img]:rounded-xl [&>img]:shadow-md [&>img]:my-6">
            {!! $post->body !!}
        </div>

        {{-- Tags --}}
        @if ($post->tags->count())
            <div class="flex flex-wrap gap-2 mt-10 pt-8 border-t border-gray-100">
                <span class="text-sm font-semibold text-gray-400 mr-1 flex items-center gap-1.5">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/>
                        <line x1="7" y1="7" x2="7.01" y2="7"/>
                    </svg>
                    Tags:
                </span>
                @foreach ($post->tags as $tag)
                    <a href="{{ route('news.index', ['tag' => $tag->slug]) }}"
                       class="px-3 py-1.5 rounded-full text-sm bg-gray-100 text-gray-600
                              hover:bg-navy hover:text-white transition-all duration-150">
                        {{ $tag->name }}
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Back --}}
        <div class="mt-10">
            <a href="{{ route('news.index') }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-navy hover:text-gold
                      transition-colors border border-gray-200 rounded-xl px-5 py-2.5 hover:border-gold">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Back to all news
            </a>
        </div>
    </div>

    {{-- Related posts --}}
    @if (isset($related) && $related->count())
        <section class="bg-gray-50 py-16 px-6 border-t border-gray-100">
            <div class="max-w-7xl mx-auto">
                <h2 class="font-display text-2xl font-bold text-navy mb-8">Related articles</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
                    @foreach ($related as $r)
                        <article class="group bg-white border border-gray-100 rounded-2xl overflow-hidden
                                        hover:-translate-y-1 hover:shadow-xl transition-all duration-300">
                            <div class="aspect-video bg-gradient-to-br from-navy to-navy-mid overflow-hidden">
                                @if ($r->featured_image)
                                    <img src="{{ url($r->featured_image) }}"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                         alt="{{ $r->title }}" loading="lazy">
                                @endif
                            </div>
                            <div class="p-5">
                                <time class="text-xs text-gray-400 mb-2 block">{{ $r->published_at?->format('M d, Y') }}</time>
                                <h3 class="font-display text-base font-semibold text-navy leading-snug mb-3 line-clamp-2">
                                    {{ $r->title }}
                                </h3>
                                <a href="{{ route('news.show', $r->slug) }}"
                                   class="text-sm font-bold text-gold hover:text-gold-light transition-colors flex items-center gap-1">
                                    Read more
                                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path d="M5 12h14M12 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

@endsection
