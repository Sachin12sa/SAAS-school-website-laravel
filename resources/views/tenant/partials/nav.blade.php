<nav class="bg-navy sticky top-0 z-50 border-b-[3px] border-gold">
    <div class="max-w-7xl mx-auto px-6 flex items-center justify-between h-[72px]">

        <a href="{{ route('tenant.home') }}" class="flex items-center gap-3">
            @if (!empty($settings['logo']))
                <img src="{{ asset($settings['logo']) }}" alt="{{ $settings['school_name'] ?? '' }}" class="h-10 w-auto">
            @else
                <div
                    class="w-11 h-11 rounded-lg bg-gold flex items-center justify-center font-display font-bold text-xl text-navy">
                    {{ strtoupper(substr($settings['school_name'] ?? 'S', 0, 1)) }}
                </div>
            @endif
            <div>
                <p class="text-white font-display font-semibold text-[17px] leading-tight">
                    {{ $settings['school_name'] ?? tenant('name') }}
                </p>
                @if (!empty($settings['school_tagline']))
                    <p class="text-white/50 text-[11px] uppercase tracking-wider">{{ $settings['school_tagline'] }}</p>
                @endif
            </div>
        </a>

        <div class="hidden lg:flex items-center gap-1">
            {{-- Use DB menu if available, otherwise use hardcoded fallback --}}
            @if ($mainMenu && $mainMenu->items->count())
                @foreach ($mainMenu->items as $item)
                    @if ($item->children->isEmpty())
                        <a href="{{ $item->url }}" target="{{ $item->target }}"
                            class="px-4 py-2 rounded-lg text-sm font-medium text-white/80 hover:text-white hover:bg-white/10 transition-all">
                            {{ $item->title }}
                        </a>
                    @else
                        <div class="relative group">
                            <button
                                class="px-4 py-2 rounded-lg text-sm font-medium text-white/80 hover:text-white hover:bg-white/10 transition-all flex items-center gap-1">
                                {{ $item->title }}
                                <svg class="w-3 h-3 transition-transform group-hover:rotate-180" fill="currentColor"
                                    viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                        clip-rule="evenodd" />
                                </svg>
                            </button>
                            <div
                                class="absolute top-full left-0 mt-1 w-48 bg-white rounded-xl shadow-xl border border-gray-100
                          opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                @foreach ($item->children as $child)
                                    <a href="{{ $child->url }}" target="{{ $child->target }}"
                                        class="block px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale
                            first:rounded-t-xl last:rounded-b-xl transition-colors">
                                        {{ $child->title }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            @else
                {{-- Hardcoded fallback nav --}}
                <a href="{{ route('about') }}"
                    class="px-4 py-2 rounded-lg text-sm font-medium text-white/80 hover:text-white hover:bg-white/10 transition-all">About</a>
                <a href="{{ route('news.index') }}"
                    class="px-4 py-2 rounded-lg text-sm font-medium text-white/80 hover:text-white hover:bg-white/10 transition-all">News</a>
                <a href="{{ route('events.index') }}"
                    class="px-4 py-2 rounded-lg text-sm font-medium text-white/80 hover:text-white hover:bg-white/10 transition-all">Events</a>
                <a href="{{ route('teachers.index') }}"
                    class="px-4 py-2 rounded-lg text-sm font-medium text-white/80 hover:text-white hover:bg-white/10 transition-all">Teachers</a>
                <a href="{{ route('gallery.index') }}"
                    class="px-4 py-2 rounded-lg text-sm font-medium text-white/80 hover:text-white hover:bg-white/10 transition-all">Gallery</a>
                <a href="{{ route('contact') }}"
                    class="px-4 py-2 rounded-lg text-sm font-medium text-white/80 hover:text-white hover:bg-white/10 transition-all">Contact</a>
            @endif

            @if (!empty($settings['admission_open']) && $settings['admission_open'] === 'true')
                <a href="{{ route('admissions') }}"
                    class="ml-2 px-5 py-2 rounded-lg bg-gold hover:bg-gold-light text-navy text-sm font-semibold transition-all hover:-translate-y-0.5">
                    Apply Now
                </a>
            @endif
        </div>

        <button id="mobile-menu-btn" class="lg:hidden p-2 text-white/80 hover:text-white">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    <div id="mobile-menu" class="hidden lg:hidden bg-navy-mid px-6 pb-4">
        <a href="{{ route('about') }}"
            class="block py-3 text-white/80 hover:text-white text-sm font-medium border-b border-white/10">About</a>
        <a href="{{ route('news.index') }}"
            class="block py-3 text-white/80 hover:text-white text-sm font-medium border-b border-white/10">News</a>
        <a href="{{ route('events.index') }}"
            class="block py-3 text-white/80 hover:text-white text-sm font-medium border-b border-white/10">Events</a>
        <a href="{{ route('teachers.index') }}"
            class="block py-3 text-white/80 hover:text-white text-sm font-medium border-b border-white/10">Teachers</a>
        <a href="{{ route('gallery.index') }}"
            class="block py-3 text-white/80 hover:text-white text-sm font-medium border-b border-white/10">Gallery</a>
        <a href="{{ route('contact') }}"
            class="block py-3 text-white/80 hover:text-white text-sm font-medium border-b border-white/10">Contact</a>
        <a href="{{ route('admissions') }}"
            class="mt-4 block text-center py-3 bg-gold rounded-lg text-navy font-semibold text-sm">Apply Now</a>
    </div>
</nav>

<script>
    document.getElementById('mobile-menu-btn')
        .addEventListener('click', () => document.getElementById('mobile-menu').classList.toggle('hidden'));
</script>
