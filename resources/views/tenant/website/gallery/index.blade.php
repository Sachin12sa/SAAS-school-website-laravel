@extends('tenant.website.layouts.app')
@section('title', 'Gallery — ' . ($settings['school_name'] ?? ''))

@section('content')

    <div class="bg-navy py-16 px-6">
        <div class="max-w-7xl mx-auto">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">Our gallery</p>
            <h1 class="font-display text-5xl font-bold text-white">Photo <em class="italic text-gold-light">collections</em></h1>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-16">
        @if ($galleries->count())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-7">
                @foreach ($galleries as $gallery)
                    <a href="{{ route('gallery.show', $gallery->id) }}"
                       class="group block bg-white border border-gray-100 rounded-xl overflow-hidden hover:-translate-y-1 hover:shadow-xl transition-all duration-300">
                        {{-- Cover --}}
                        <div class="aspect-video bg-gradient-to-br from-navy to-navy-mid overflow-hidden relative">
                            @if ($gallery->cover_image)
                                <img src="{{ asset('storage/' . $gallery->cover_image) }}"
                                     alt="{{ $gallery->name }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @else
                                <div class="flex items-center justify-center h-full text-white/20">
                                    <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                              d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            @endif
                            <div class="absolute bottom-2 right-3">
                                <span class="text-xs font-bold bg-navy/80 text-white px-2 py-1 rounded-full">
                                    {{ $gallery->images_count }} photos
                                </span>
                            </div>
                        </div>
                        <div class="p-5">
                            <h2 class="font-display text-lg font-semibold text-navy group-hover:text-gold transition-colors">
                                {{ $gallery->name }}
                            </h2>
                            @if ($gallery->description)
                                <p class="text-sm text-gray-500 mt-1 line-clamp-2">{{ $gallery->description }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="text-center py-24 text-gray-400">
                <p class="text-6xl mb-4">🖼️</p>
                <p class="font-display text-2xl text-gray-600">No galleries yet.</p>
                <p class="text-sm mt-2">Check back soon for photos of our school life.</p>
            </div>
        @endif
    </div>

@endsection
