<section class="py-24 px-6 bg-white">
    <div class="max-w-7xl mx-auto">

        {{-- Header --}}
        <div class="flex items-end justify-between mb-14" data-animate>
            <div>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-3">Our Faculty</p>
                <h2 class="font-display text-4xl lg:text-5xl font-bold text-navy">
                    Meet our <em class="italic text-gold">educators</em>
                </h2>
            </div>
            <a href="{{ route('teachers.index') }}"
               class="hidden sm:flex items-center gap-1.5 text-sm font-semibold text-gold
                      hover:gap-3 transition-all duration-200 group">
                All teachers
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"
                     class="transition-transform group-hover:translate-x-1">
                    <path d="M5 12h14M12 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-5 lg:gap-6">
            @foreach ($teachers as $idx => $teacher)
                @php $delays = [0, 100, 200, 300, 400, 500, 600, 700]; @endphp
                <div data-animate data-animate-delay="{{ $delays[$idx % 8] }}"
                     class="group bg-white border border-gray-100 rounded-2xl overflow-hidden text-center
                            hover:-translate-y-2 hover:shadow-2xl hover:border-navy/10
                            transition-all duration-300">

                    {{-- Photo --}}
                    <div class="aspect-square bg-gradient-to-br from-navy-light to-navy flex items-center justify-center overflow-hidden">
                        @if ($teacher->photo)
                            <img src="{{ url($teacher->photo) }}" class="w-full h-full object-cover
                                 group-hover:scale-105 transition-transform duration-500"
                                 alt="{{ $teacher->name }}" loading="lazy">
                        @else
                            @php
                                $parts = explode(' ', $teacher->name);
                                $initials = strtoupper(substr($parts[0], 0, 1)) . (isset($parts[1]) ? strtoupper(substr($parts[1], 0, 1)) : '');
                            @endphp
                            <div class="w-20 h-20 rounded-full bg-gold/20 border-2 border-gold/40
                                        flex items-center justify-center font-display text-2xl font-bold text-gold-light">
                                {{ $initials }}
                            </div>
                        @endif
                    </div>

                    {{-- Info --}}
                    <div class="p-5">
                        <h3 class="font-display font-semibold text-navy text-[15px] mb-0.5 truncate">
                            {{ $teacher->name }}
                        </h3>
                        <p class="text-gold text-[13px] font-medium mb-1 truncate">{{ $teacher->designation }}</p>
                        @if ($teacher->department)
                            <p class="text-gray-400 text-xs">{{ $teacher->department }}</p>
                        @endif

                        {{-- Social links with SVG icons --}}
                        @if ($teacher->facebook || $teacher->twitter || $teacher->email)
                            <div class="flex justify-center gap-2 mt-4 pt-4 border-t border-gray-100">
                                @if ($teacher->facebook)
                                    <a href="{{ $teacher->facebook }}" target="_blank" rel="noopener"
                                       aria-label="Facebook"
                                       class="w-8 h-8 rounded-lg border border-gray-200 bg-gray-50 flex items-center justify-center
                                              text-gray-400 hover:bg-navy hover:text-white hover:border-navy
                                              transition-all duration-150 active:scale-95">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                            <path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/>
                                        </svg>
                                    </a>
                                @endif
                                @if ($teacher->twitter)
                                    <a href="{{ $teacher->twitter }}" target="_blank" rel="noopener"
                                       aria-label="Twitter / X"
                                       class="w-8 h-8 rounded-lg border border-gray-200 bg-gray-50 flex items-center justify-center
                                              text-gray-400 hover:bg-navy hover:text-white hover:border-navy
                                              transition-all duration-150 active:scale-95">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5"
                                             stroke-linecap="round" viewBox="0 0 24 24">
                                            <path d="M4 4l16 16M4 20L20 4"/>
                                        </svg>
                                    </a>
                                @endif
                                @if ($teacher->email)
                                    <a href="mailto:{{ $teacher->email }}"
                                       aria-label="Email"
                                       class="w-8 h-8 rounded-lg border border-gray-200 bg-gray-50 flex items-center justify-center
                                              text-gray-400 hover:bg-navy hover:text-white hover:border-navy
                                              transition-all duration-150 active:scale-95">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                            <polyline points="22,6 12,13 2,6"/>
                                        </svg>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Mobile view all --}}
        <div class="mt-8 text-center sm:hidden">
            <a href="{{ route('teachers.index') }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-gold">
                View all teachers →
            </a>
        </div>
    </div>
</section>
