@extends('tenant.website.layouts.app')
@section('title', 'Gallery — ' . ($settings['school_name'] ?? ''))

@section('content')

    <div class="bg-navy py-20 px-6 relative overflow-hidden">
        <div class="absolute inset-0 page-banner-overlay opacity-50"></div>
        <div class="max-w-7xl mx-auto relative">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">Our Gallery</p>
            <h1 class="font-display text-5xl font-bold text-white">Photo <em class="italic text-gold-light">collections</em></h1>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-16">
        @if ($galleries->count())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-7">
                @foreach ($galleries as $idx => $gallery)
                    @php $delays = [0, 100, 200, 300, 400, 500]; @endphp
                    <a href="{{ route('gallery.show', $gallery->id) }}"
                       data-animate data-animate-delay="{{ $delays[$idx % 6] }}"
                       class="group block bg-white border border-gray-100 rounded-2xl overflow-hidden
                              hover:-translate-y-1.5 hover:shadow-2xl hover:border-navy/10
                              transition-all duration-300">
                        <div class="aspect-video bg-gradient-to-br from-navy to-navy-mid overflow-hidden relative">
                            @if ($gallery->cover_image)
                                <img src="{{ url('storage/' . $gallery->cover_image) }}"
                                     alt="{{ $gallery->name }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                     loading="lazy">
                            @else
                                <div class="flex items-center justify-center h-full text-white/20">
                                    <svg class="w-16 h-16" fill="none" stroke="currentColor" stroke-width="1"
                                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                        <circle cx="8.5" cy="8.5" r="1.5"/>
                                        <polyline points="21 15 16 10 5 21"/>
                                    </svg>
                                </div>
                            @endif
                            <div class="absolute bottom-3 right-3">
                                <span class="text-xs font-bold bg-navy/80 text-white px-2.5 py-1 rounded-full flex items-center gap-1">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>
                                    </svg>
                                    {{ $gallery->images_count ?? 0 }} photos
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
            <div class="text-center py-24 text-gray-300">
                <div class="w-20 h-20 rounded-2xl bg-gray-100 flex items-center justify-center mx-auto mb-5">
                    <svg width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.5"
                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" class="text-gray-400">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <polyline points="21 15 16 10 5 21"/>
                    </svg>
                </div>
                <p class="font-display text-2xl text-gray-500 font-semibold mb-2">No galleries yet</p>
                <p class="text-sm text-gray-400">Check back soon for photos of our school life.</p>
            </div>
        @endif
    </div>

@endsection
