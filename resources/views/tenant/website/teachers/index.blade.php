@extends('tenant.website.layouts.app')
@section('title', 'Our Teachers — ' . ($settings['school_name'] ?? ''))

@section('content')
    <div class="bg-navy py-16 px-6">
        <div class="max-w-7xl mx-auto">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">Our faculty</p>
            <h1 class="font-display text-5xl font-bold text-white">Meet our <em class="italic text-gold-light">educators</em>
            </h1>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-16">
        @forelse($teachers as $dept => $group)
            <div class="mb-14">
                @if ($dept)
                    <h2 class="font-display text-2xl font-bold text-navy mb-6 pb-3 border-b-2 border-gold/30">
                        {{ $dept }}</h2>
                @endif
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                    @foreach ($group as $teacher)
                        <div
                            class="bg-white border border-gray-100 rounded-xl overflow-hidden text-center hover:-translate-y-1 hover:shadow-xl transition-all duration-300">
                            <div
                                class="aspect-[4/3] bg-gradient-to-br from-navy-light to-navy flex items-center justify-center overflow-hidden">
                                @if ($teacher->photo)
                                    <img src="{{ asset($teacher->photo) }}" class="w-full h-full object-cover"
                                        alt="{{ $teacher->name }}">
                                @else
                                    <div
                                        class="w-16 h-16 rounded-full bg-gold/25 border-2 border-gold/40 flex items-center justify-center font-display text-2xl font-bold text-gold-light">
                                        {{ strtoupper(substr($teacher->name, 0, 1)) }}
                                    </div>
                                @endif
                            </div>
                            <div class="p-5">
                                <h3 class="font-display font-semibold text-navy text-base mb-0.5">{{ $teacher->name }}</h3>
                                <p class="text-gold text-sm font-medium">{{ $teacher->designation }}</p>
                                @if ($teacher->bio)
                                    <p class="text-gray-400 text-xs mt-2 line-clamp-2">{{ $teacher->bio }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-center text-gray-400 py-20">No teachers listed yet.</p>
        @endforelse
    </div>
@endsection
