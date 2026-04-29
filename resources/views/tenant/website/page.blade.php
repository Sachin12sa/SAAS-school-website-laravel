@extends('tenant.website.layouts.app')
@section('title', ($page->meta_title ?: $page->title) . ' — ' . ($settings['school_name'] ?? ''))
@section('meta_description', $page->meta_description ?? '')

@section('content')

    {{-- Page banner --}}
    <div class="bg-navy py-14 px-6 relative overflow-hidden">
        @if(!empty($page->banner_image))
            <img src="{{ asset('storage/'.$page->banner_image) }}" alt=""
                 class="absolute inset-0 w-full h-full object-cover opacity-20">
        @endif
        <div class="max-w-7xl mx-auto relative">
            <h1 class="font-display text-5xl font-bold text-white">{{ $page->title }}</h1>
            @if(!empty($page->subtitle))
                <p class="text-white/70 mt-3 max-w-2xl text-lg">{{ $page->subtitle }}</p>
            @endif
        </div>
    </div>

    {{-- Page blocks --}}
    @if($page->visibleBlocks->count())
        @foreach($page->visibleBlocks as $block)
            @includeIf('tenant.website.blocks.'.$block->type, ['block' => $block])
        @endforeach
    @elseif(!empty($page->body))
        {{-- Fallback: render page body as HTML --}}
        <div class="max-w-4xl mx-auto px-6 py-14">
            <div class="prose prose-lg max-w-none text-gray-700 leading-relaxed [&>h2]:font-display [&>h2]:text-2xl [&>h2]:text-navy [&>h2]:font-bold [&>h2]:mt-8 [&>h2]:mb-4 [&>p]:mb-5">
                {!! $page->body !!}
            </div>
        </div>
    @else
        <div class="max-w-4xl mx-auto px-6 py-20 text-center">
            <div class="w-16 h-16 rounded-2xl bg-gray-100 flex items-center justify-center mx-auto mb-5">
                <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.75"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" class="text-gray-400">
                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                    <polyline points="10 9 9 9 8 9"/>
                </svg>
            </div>
            <p class="font-display text-xl text-gray-600 font-semibold">{{ $page->title }}</p>
            <p class="text-sm mt-2 text-gray-400">This page is being updated. Check back soon.</p>
        </div>
    @endif

@endsection
