@php
    $currentUrl = url()->current();
    $navLinkClass = "px-4 py-2 rounded-lg text-sm font-medium transition-colors duration-150";
    $navActive   = "bg-gold text-navy";
    $navInactive  = "hover:bg-gold-pale";
    $navStyle = $settings['nav_style'] ?? 'two-tier';
    $rootMenuItems = ($mainMenu && $mainMenu->items) ? $mainMenu->items : collect();
    $primaryUrls = ['/about', '/gallery', '/contact'];
    $primaryItems = $rootMenuItems->filter(fn ($item) => $item->children->isNotEmpty() || in_array($item->url, $primaryUrls, true))->values();
    $secondaryItems = $rootMenuItems->reject(fn ($item) => $primaryItems->contains('id', $item->id) || $item->url === '#')->values();
@endphp

<nav class="sticky top-0 z-50 border-b-[3px] border-gold {{ $navStyle === 'glass' ? 'backdrop-blur-xl bg-white/85' : '' }}" role="navigation" aria-label="Main navigation">
    <div class="hidden md:block bg-navy text-white/55">
        <div class="max-w-7xl mx-auto px-6 h-9 flex items-center justify-between text-xs">
            <div class="flex items-center gap-6">
                @if(!empty($settings['phone']) || !empty($settings['mobile_no']))
                    <span class="inline-flex items-center gap-2"><i class="bi bi-telephone-fill"></i>{{ $settings['phone'] ?? $settings['mobile_no'] }}</span>
                @endif
                @if(!empty($settings['email']) || !empty($settings['school_email']))
                    <span class="inline-flex items-center gap-2"><i class="bi bi-envelope-fill"></i>{{ $settings['email'] ?? $settings['school_email'] }}</span>
                @endif
            </div>
            <div class="flex items-center gap-5">
                @foreach(['facebook' => 'bi-facebook', 'twitter' => 'bi-twitter', 'instagram' => 'bi-instagram', 'youtube' => 'bi-youtube'] as $key => $icon)
                    @if(!empty($settings[$key . '_url']))
                        <a href="{{ $settings[$key . '_url'] }}" target="_blank" class="hover:text-gold transition-colors"><i class="bi {{ $icon }}"></i></a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    <div style="{{ $navStyle === 'glass' ? '' : 'background:var(--c-nav-bg);' }}color:var(--c-nav-text)">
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
                <p class="font-display font-semibold text-[17px] leading-tight" style="color:var(--c-nav-text)">
                    {{ $settings['school_name'] ?? tenant('name') }}
                </p>
                @if (!empty($settings['school_tagline']))
                    <p class="text-[11px] uppercase tracking-wider" style="color:color-mix(in srgb,var(--c-nav-text),transparent 42%)">{{ $settings['school_tagline'] }}</p>
                @endif
            </div>
        </a>

        {{-- Desktop nav --}}
        <div class="hidden lg:flex items-center gap-0.5">
            <a href="{{ route('tenant.home') }}"
               class="{{ $navLinkClass }} {{ request()->routeIs('tenant.home') ? $navActive : $navInactive }}">
                Home
            </a>
            @if ($primaryItems->count())
                @foreach ($primaryItems as $item)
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
                    ['Testimonials', 'testimonials.index'],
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
                class="lg:hidden p-2 rounded-lg hover:bg-gold-pale transition-colors"
                style="color:var(--c-nav-text)"
                aria-label="Toggle menu" aria-expanded="false" aria-controls="mobile-menu">
            <svg id="mobile-menu-icon" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>
    </div>

    @if($secondaryItems->count())
        <div class="hidden lg:block bg-navy border-t border-white/10">
            <div class="max-w-7xl mx-auto px-6 h-[58px] flex items-center gap-2">
                @foreach($secondaryItems as $item)
                    @if($item->children->isEmpty())
                        <a href="{{ $item->url }}" target="{{ $item->target }}"
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white/70 hover:text-white hover:bg-white/10 transition-colors">
                            <i class="bi bi-dot text-gold"></i>{{ $item->title }}
                        </a>
                    @else
                        <div class="relative nav-dropdown">
                            <button class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white/70 hover:text-white hover:bg-white/10 transition-colors">
                                <i class="bi bi-dot text-gold"></i>{{ $item->title }}
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                            </button>
                            <div class="nav-dropdown-panel absolute top-full left-0 mt-2 w-56 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-1.5">
                                @foreach ($item->children as $child)
                                    <a href="{{ $child->url }}" target="{{ $child->target }}" class="block px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors">
                                        {{ $child->title }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- Mobile menu (animated via CSS max-height) --}}
    <div id="mobile-menu" class="lg:hidden" style="background:color-mix(in srgb,var(--c-nav-bg),var(--c-navy) 8%)" aria-label="Mobile navigation">
        <div class="px-5 pb-5 pt-1 space-y-0.5">
            @if ($mainMenu && $mainMenu->items->count())
                @foreach ($mainMenu->items as $item)
                    <a href="{{ $item->url }}" target="{{ $item->target }}"
                       class="flex items-center gap-2 py-3 text-sm font-medium border-b last:border-0 transition-colors"
                       style="border-color:color-mix(in srgb,var(--c-nav-text),transparent 88%);color:var(--c-nav-text)">
                        {{ $item->title }}
                    </a>
                    @foreach($item->children as $child)
                        <a href="{{ $child->url }}" target="{{ $child->target }}"
                           class="flex items-center gap-2 py-2 pl-5 text-xs font-medium border-b last:border-0 transition-colors"
                           style="border-color:color-mix(in srgb,var(--c-nav-text),transparent 90%);color:color-mix(in srgb,var(--c-nav-text),transparent 22%)">
                            {{ $child->title }}
                        </a>
                    @endforeach
                @endforeach
            @else
                @foreach ([
                    ['About',    'about'],
                    ['News',     'news.index'],
                    ['Events',   'events.index'],
                    ['Teachers', 'teachers.index'],
                    ['Gallery',  'gallery.index'],
                    ['Testimonials', 'testimonials.index'],
                    ['Contact',  'contact'],
                ] as [$label, $routeName])
                    <a href="{{ route($routeName) }}"
                       class="flex items-center gap-2 py-3 text-sm font-medium border-b last:border-0 transition-colors"
                       style="border-color:color-mix(in srgb,var(--c-nav-text),transparent 88%);color:{{ request()->routeIs(rtrim($routeName, '.index') . '*') ? 'var(--c-gold)' : 'var(--c-nav-text)' }}">
                        {{ $label }}
                    </a>
                @endforeach
            @endif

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
