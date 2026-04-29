@extends('tenant.website.layouts.app')
@php
    $ab  = $sections['about']   ?? [];
    $opt = $sections['options'] ?? [];
    $schoolName = $settings['school_name'] ?? tenant('name') ?? 'Our School';
@endphp
@section('title', ($opt['page_title'] ?? 'About Us') . ' — ' . $schoolName)
@section('meta_description', $opt['meta_description'] ?? 'Learn more about ' . $schoolName)

@section('content')

    {{-- Page Banner --}}
    <div class="bg-navy py-20 px-6 relative overflow-hidden">
        @if (!empty($opt['banner_photo']))
            <img src="{{ url('storage/' . $opt['banner_photo']) }}" alt=""
                 class="absolute inset-0 w-full h-full object-cover opacity-20" loading="eager">
        @endif
        <div class="absolute inset-0 page-banner-overlay"></div>
        {{-- Decorative --}}
        <div class="absolute right-0 top-0 w-64 h-64 rounded-full border-[60px] border-gold/[0.05] translate-x-1/3 -translate-y-1/3 pointer-events-none"></div>

        <div class="max-w-7xl mx-auto relative">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">About Us</p>
            <h1 class="font-display text-5xl lg:text-6xl font-bold text-white">
                {{ $ab['title'] ?? 'Our Story & Mission' }}
            </h1>
            @if (!empty($ab['description']))
                <p class="text-white/65 mt-4 max-w-2xl text-lg leading-relaxed">{{ $ab['description'] }}</p>
            @endif
        </div>
    </div>

    {{-- Main about section --}}
    <section class="py-20 px-6">
        <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">

            {{-- Text --}}
            <div data-animate>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">Who We Are</p>
                <h2 class="font-display text-4xl font-bold text-navy mb-6 leading-tight">
                    {{ $ab['who_we_are_title'] ?? 'Shaping the Future,<br>One Student at a Time' }}
                </h2>
                <div class="text-gray-600 text-[15px] leading-relaxed space-y-4 prose max-w-none">
                    @if (!empty($ab['who_we_are_content']))
                        {!! nl2br(e($ab['who_we_are_content'])) !!}
                    @else
                        <p>{{ $schoolName }} has been a cornerstone of quality education in our community since its founding. We believe every child has the potential to excel when given the right environment, guidance, and opportunities.</p>
                        <p>Our dedicated faculty and staff work tirelessly to create a nurturing learning environment where students can grow academically, socially, and emotionally.</p>
                    @endif
                </div>

                {{-- Quick facts --}}
                <div class="grid grid-cols-2 gap-5 mt-10">
                    @foreach ([
                        [$settings['stat_students'] ?? '1,200+', 'Students', '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>'],
                        [$settings['stat_teachers'] ?? '80+',    'Teachers', '<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>'],
                        [$settings['stat_years']    ?? '30+',    'Years of excellence', '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'],
                        [$settings['stat_rate']     ?? '98%',    'Pass rate', '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>'],
                    ] as [$num, $label, $svg])
                        <div class="flex items-center gap-3 p-4 rounded-xl bg-navy/[0.04] border border-navy/[0.08]">
                            <div class="w-10 h-10 rounded-lg bg-navy flex items-center justify-center flex-shrink-0 text-gold">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75"
                                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    {!! $svg !!}
                                </svg>
                            </div>
                            <div>
                                <p class="font-display text-xl font-bold text-navy leading-none">{{ $num }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $label }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Image --}}
            <div data-animate data-animate-delay="200">
                @if (!empty($ab['photo']))
                    <div class="rounded-2xl overflow-hidden shadow-2xl ring-1 ring-navy/10">
                        <img src="{{ url('storage/' . $ab['photo']) }}" alt="{{ $schoolName }}"
                             class="w-full h-full object-cover" loading="lazy">
                    </div>
                @else
                    <div class="rounded-2xl bg-gradient-to-br from-navy-light to-navy p-12 text-center shadow-2xl">
                        <div class="w-24 h-24 rounded-2xl bg-gold/20 border-2 border-gold/30 mx-auto flex items-center justify-center mb-6">
                            <span class="font-display text-4xl font-bold text-gold-light">
                                {{ strtoupper(substr($schoolName, 0, 2)) }}
                            </span>
                        </div>
                        <h3 class="font-display text-2xl font-bold text-white mb-2">{{ $schoolName }}</h3>
                        <p class="text-white/50 text-sm">{{ $settings['school_tagline'] ?? 'Excellence in Education' }}</p>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Mission & Vision --}}
    <section class="py-20 px-6 bg-cream">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-14" data-animate>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">Our Foundation</p>
                <h2 class="font-display text-4xl font-bold text-navy">Mission, Vision & Values</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
                @php
                    $pillars = [
                        [
                            'title' => $ab['mission_title'] ?? 'Our Mission',
                            'text'  => $ab['mission_text']  ?? 'To provide holistic, quality education that empowers students to become responsible, creative, and compassionate global citizens.',
                            'svg'   => '<path d="M12 22s8-4 8-10V5l-8-2-8 2v7c0 6 8 10 8 10z"/>',
                            'delay' => 0,
                        ],
                        [
                            'title' => $ab['vision_title']  ?? 'Our Vision',
                            'text'  => $ab['vision_text']   ?? 'To be the leading institution that transforms education, building a community of lifelong learners who contribute meaningfully to society.',
                            'svg'   => '<circle cx="12" cy="12" r="2"/><path d="M12 2a10 10 0 00-7.39 16.74M12 2a10 10 0 017.39 16.74M12 22a10 10 0 01-7.39-3.26M12 22a10 10 0 007.39-3.26"/>',
                            'delay' => 150,
                        ],
                        [
                            'title' => $ab['values_title']  ?? 'Our Values',
                            'text'  => $ab['values_text']   ?? 'Integrity, Excellence, Respect, Creativity and Compassion are the core values that guide every decision we make at ' . $schoolName . '.',
                            'svg'   => '<path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/>',
                            'delay' => 300,
                        ],
                    ];
                @endphp

                @foreach ($pillars as $pillar)
                    <div data-animate data-animate-delay="{{ $pillar['delay'] }}"
                         class="bg-white border border-gray-100 rounded-2xl p-8 hover:shadow-xl hover:-translate-y-1
                                transition-all duration-300 group">
                        <div class="w-14 h-14 rounded-xl bg-navy flex items-center justify-center mb-5 text-gold">
                            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.75"
                                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                {!! $pillar['svg'] !!}
                            </svg>
                        </div>
                        <h3 class="font-display text-xl font-bold text-navy mb-3">{{ $pillar['title'] }}</h3>
                        <p class="text-gray-500 text-[15px] leading-relaxed">{{ $pillar['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Why choose us --}}
    @php
        $whyItems = [
            ['Experienced Faculty',       'Our teachers bring years of expertise and passion to every classroom.',       '<path d="M12 14l9-5-9-5-9 5 9 5z"/><path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>'],
            ['Modern Infrastructure',     'State-of-the-art labs, libraries, and sports facilities for holistic growth.',  '<path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
            ['Individual Attention',      'Small class sizes ensure every student receives personalised guidance.',        '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>'],
            ['Co-Curricular Activities',  'From sports to arts, we nurture every talent beyond the textbook.',            '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>'],
            ['Safe Learning Environment', 'A secure, inclusive campus where every child feels valued and respected.',     '<path d="M12 22s8-4 8-10V5l-8-2-8 2v7c0 6 8 10 8 10z"/>'],
            ['Parent Partnership',        'Regular communication ensures parents are always part of the journey.',        '<path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/>'],
        ];
    @endphp

    <section class="py-20 px-6 bg-white">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-14" data-animate>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">Our Strengths</p>
                <h2 class="font-display text-4xl font-bold text-navy">Why Choose {{ $schoolName }}?</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($whyItems as $idx => $item)
                    @php $delays = [0,100,200,300,400,500]; @endphp
                    <div data-animate data-animate-delay="{{ $delays[$idx] }}"
                         class="flex gap-4 p-6 rounded-2xl border border-gray-100 hover:border-navy/15
                                hover:shadow-md transition-all duration-200 group">
                        <div class="w-11 h-11 rounded-xl bg-navy/[0.06] flex items-center justify-center flex-shrink-0
                                    group-hover:bg-navy transition-colors duration-200 text-navy group-hover:text-gold">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75"
                                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                {!! $item[2] !!}
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-semibold text-navy text-[15px] mb-1">{{ $item[0] }}</h4>
                            <p class="text-gray-500 text-sm leading-relaxed">{{ $item[1] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA --}}
    @include('tenant.website.blocks.cta', ['settings' => $settings, 'cta' => [
        'cta_title'   => 'Join the ' . $schoolName . ' Family',
        'description' => 'Give your child the education they deserve. Admissions are now open.',
        'button_text' => 'Apply for Admission',
    ]])

@endsection
