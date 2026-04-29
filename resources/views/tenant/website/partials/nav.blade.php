@php
    $currentUrl = url()->current();
    $navLinkClass = "px-4 py-2 rounded-lg text-sm font-medium transition-colors duration-150";
    $navActive   = "text-white bg-white/15";
    $navInactive  = "text-white/75 hover:text-white hover:bg-white/10";
@endphp

<nav class="bg-navy sticky top-0 z-50 border-b-[3px] border-gold" role="navigation" aria-label="Main navigation">
    <div class="max-w-7xl mx-auto px-6 flex items-center justify-between h-[72px]">

        {{-- Logo --}}
        <a href="{{ route('tenant.home') }}" class="flex items-center gap-3 flex-shrink-0">
            @if (!empty($settings['logo']))
                <img src="{{ url('storage/' . $settings['logo']) }}" alt="{{ $settings['school_name'] ?? '' }}" class="h-10 w-auto">
            @else
                <div class="w-11 h-11 rounded-lg bg-gold flex items-center justify-center font-display font-bold text-xl text-navy">
                    {{ strtoupper(substr($settings['school_name'] ?? 'S', 0, 1)) }}
                </div>
            @endif
            <div class="hidden sm:block">
                <p class="text-white font-display font-semibold text-[17px] leading-tight">
                    {{ $settings['school_name'] ?? tenant('name') }}
                </p>
                @if (!empty($settings['school_tagline']))
                    <p class="text-white/50 text-[11px] uppercase tracking-wider">{{ $settings['school_tagline'] }}</p>
                @endif
            </div>
        </a>

        {{-- Desktop nav --}}
        <div class="hidden lg:flex items-center gap-0.5">
            @if ($mainMenu && $mainMenu->items->count())
                @foreach ($mainMenu->items as $item)
                    @if ($item->children->isEmpty())
                        <a href="{{ $item->url }}" target="{{ $item->target }}"
                           class="{{ $navLinkClass }} {{ $currentUrl === $item->url ? $navActive : $navInactive }}">
                            {{ $item->title }}
                        </a>
                    @else
                        <div class="relative nav-dropdown">
                            <button class="{{ $navLinkClass }} {{ $navInactive }} flex items-center gap-1.5"
                                    aria-haspopup="true" aria-expanded="false">
                                {{ $item->title }}
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover:rotate-180"
                                     fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <polyline points="6 9 12 15 18 9"/>
                                </svg>
                            </button>
                            <div class="nav-dropdown-panel absolute top-full left-0 mt-2 w-52 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-1.5">
                                @foreach ($item->children as $child)
                                    <a href="{{ $child->url }}" target="{{ $child->target }}"
                                       class="block px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors first:rounded-t-xl last:rounded-b-xl">
                                        {{ $child->title }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            @else
                {{-- Fallback nav links --}}
                @foreach ([
                    ['About',    'about'],
                    ['News',     'news.index'],
                    ['Events',   'events.index'],
                    ['Teachers', 'teachers.index'],
                    ['Gallery',  'gallery.index'],
                    ['Contact',  'contact'],
                ] as [$label, $routeName])
                    <a href="{{ route($routeName) }}"
                       class="{{ $navLinkClass }} {{ request()->routeIs(rtrim($routeName, '.index') . '*') ? $navActive : $navInactive }}">
                        {{ $label }}
                    </a>
                @endforeach
            @endif

            @if (!empty($settings['admission_open']) && $settings['admission_open'] === 'true')
                <a href="{{ route('admissions') }}"
                   class="ml-3 px-5 py-2.5 rounded-lg bg-gold hover:bg-gold-light text-navy text-sm font-semibold
                          transition-all duration-150 hover:-translate-y-0.5 hover:shadow-[0_6px_20px_rgba(200,146,42,.4)]
                          active:scale-[0.97]">
                    Apply Now
                </a>
            @endif
        </div>

        {{-- Mobile hamburger --}}
        <button id="mobile-menu-btn"
                class="lg:hidden p-2 rounded-lg text-white/80 hover:text-white hover:bg-white/10 transition-colors"
                aria-label="Toggle menu" aria-expanded="false" aria-controls="mobile-menu">
            <svg id="mobile-menu-icon" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    {{-- Mobile menu (animated via CSS max-height) --}}
    <div id="mobile-menu" class="lg:hidden bg-navy-mid" aria-label="Mobile navigation">
        <div class="px-5 pb-5 pt-1 space-y-0.5">
            @foreach ([
                ['About',    'about'],
                ['News',     'news.index'],
                ['Events',   'events.index'],
                ['Teachers', 'teachers.index'],
                ['Gallery',  'gallery.index'],
                ['Contact',  'contact'],
            ] as [$label, $routeName])
                <a href="{{ route($routeName) }}"
                   class="flex items-center gap-2 py-3 text-sm font-medium border-b border-white/[0.07] last:border-0
                          {{ request()->routeIs(rtrim($routeName, '.index') . '*') ? 'text-gold-light' : 'text-white/75 hover:text-white' }}
                          transition-colors">
                    {{ $label }}
                </a>
            @endforeach

            @if (!empty($settings['admission_open']) && $settings['admission_open'] === 'true')
                <a href="{{ route('admissions') }}"
                   class="block mt-3 text-center py-3 bg-gold rounded-xl text-navy font-semibold text-sm
                          hover:bg-gold-light transition-colors active:scale-[0.98]">
                    Apply Now →
                </a>
            @endif
        </div>
    </div>
</nav>
