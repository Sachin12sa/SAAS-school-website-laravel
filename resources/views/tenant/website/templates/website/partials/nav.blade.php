@php
    $currentUrl = url()->current();
    $navLinkClass = "px-4 py-2 rounded-lg text-sm font-medium transition-colors duration-150";
    $navActive   = "bg-gold text-navy";
    $navInactive  = "hover:bg-gold-pale";
    $navStyle = $settings['nav_style'] ?? 'two-tier';
    $rootMenuItems = ($mainMenu && $mainMenu->items) ? $mainMenu->items : collect();
    $primaryUrls = ['/about', '/gallery', '/contact'];
    // "Home" has its own dedicated link and "School App" is replaced by the Login button —
    // drop both from the dynamic menu so they don't appear twice.
    $homeUrls = array_map(fn ($u) => rtrim((string) $u, '/'), ['#', '/', url('/'), route('tenant.home')]);
    $rootMenuItems = $rootMenuItems->reject(function ($item) use ($homeUrls) {
        $title = strtolower(trim($item->title));
        return $title === 'home'
            || str_contains($title, 'school app')
            || in_array(rtrim((string) $item->url, '/'), $homeUrls, true);
    })->values();
    $primaryItems = $rootMenuItems->filter(fn ($item) => $item->children->isNotEmpty() || in_array($item->url, $primaryUrls, true))->values();
    $secondaryItems = $rootMenuItems->reject(fn ($item) => $primaryItems->contains('id', $item->id) || $item->url === '#')->values();

    // Essential public links — always reachable. Shown only if the menu doesn't already include them.
    $menuUrlSet = collect();
    foreach ($rootMenuItems as $mi) {
        $menuUrlSet->push(rtrim((string) $mi->url, '/'));
        foreach ($mi->children as $mc) { $menuUrlSet->push(rtrim((string) $mc->url, '/')); }
    }
    $essentialLinks = collect([
        ['Gallery', route('gallery.index')],
        ['News',    route('news.index')],
        ['Events',  route('events.index')],
        ['Contact', route('contact')],
    ])->reject(fn ($l) => $menuUrlSet->contains(rtrim($l[1], '/')))->values();
@endphp

<nav class="sticky top-0 z-50 border-b-[3px] border-gold {{ $navStyle === 'glass' ? 'backdrop-blur-xl bg-white/85' : '' }}" role="navigation" aria-label="Main navigation">
    <div class="hidden md:block bg-navy text-white/55">
        <div class="w-full px-5 lg:px-10 xl:px-14 h-9 flex items-center justify-between text-xs">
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
    <div class="w-full px-5 lg:px-10 xl:px-14 flex items-center justify-between h-[72px]">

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

            {{-- Essential public links (Gallery, News, Events, Contact) --}}
            @foreach ($essentialLinks as [$label, $href])
                <a href="{{ $href }}" class="{{ $navLinkClass }} {{ rtrim($currentUrl,'/') === rtrim($href,'/') ? $navActive : $navInactive }}">{{ $label }}</a>
            @endforeach

            {{-- Calendar dropdown in navbar --}}
            <div class="relative nav-dropdown">
                <button class="{{ $navLinkClass }} {{ $navInactive }} flex items-center gap-1.5"
                        aria-haspopup="true" aria-expanded="false">
                    <i class="bi bi-calendar3"></i>
                    Calendar
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-dropdown-panel absolute top-full right-0 mt-2 w-72 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-2" id="calendarDropdown">
                    <div class="px-4 py-2 border-b border-gray-100 flex items-center justify-between">
                        <span class="text-xs font-bold text-navy uppercase tracking-wider">Upcoming Events</span>
                        <a href="{{ route('calendar.index') }}" class="text-xs text-gold hover:underline font-medium">View full →</a>
                    </div>
                    <div id="calendarDropdownItems" class="px-2 py-1">
                        <div class="text-xs text-gray-400 px-2 py-3 text-center">Loading...</div>
                    </div>
                    <div class="px-4 pt-2 pb-1 border-t border-gray-100">
                        <a href="{{ route('calendar.index') }}"
                           class="block w-full text-center py-2 rounded-lg bg-navy text-white text-xs font-semibold hover:bg-navy/90 transition-colors">
                            <i class="bi bi-calendar3-week me-1"></i>Open Full Calendar
                        </a>
                    </div>
                </div>
            </div>

            {{-- Student portal links --}}
            <div class="relative nav-dropdown">
                <button class="{{ $navLinkClass }} {{ $navInactive }} flex items-center gap-1.5"
                        aria-haspopup="true">
                    <i class="bi bi-person-circle"></i>
                    Portal
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-dropdown-panel absolute top-full right-0 mt-2 w-52 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-1.5">
                    <a href="{{ route('admit-card') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors">
                        <i class="bi bi-card-heading text-gold"></i>Admit Card
                    </a>
                    <a href="{{ route('exam-results') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors">
                        <i class="bi bi-clipboard2-check text-gold"></i>Exam Results
                    </a>
                    <a href="{{ route('certificates') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors">
                        <i class="bi bi-award text-gold"></i>Certificates
                    </a>
                </div>
            </div>

            <a href="{{ route('tenant.login') }}"
               class="ml-2 inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-navy text-white text-sm font-semibold
                      transition-all duration-150 hover:bg-navy/90 active:scale-[0.97]">
                <i class="bi bi-box-arrow-in-right"></i>Login
            </a>

            @if (!empty($settings['admission_open']) && $settings['admission_open'] === 'true')
                <a href="{{ route('admissions') }}"
                   class="ml-2 px-5 py-2.5 rounded-lg bg-gold hover:bg-gold-light text-navy text-sm font-semibold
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
            <div class="w-full px-5 lg:px-10 xl:px-14 h-[58px] flex items-center gap-2">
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

    @push('scripts')
    <script>
    // Load upcoming calendar events into navbar dropdown
    (function () {
        const dropdown = document.getElementById('calendarDropdown');
        const items    = document.getElementById('calendarDropdownItems');
        if (!dropdown || !items) return;

        let loaded = false;
        dropdown.closest('.nav-dropdown').addEventListener('mouseenter', function () {
            if (loaded) return;
            loaded = true;
            fetch('{{ route('calendar.upcoming.json') }}')
                .then(r => r.json())
                .then(function (events) {
                    if (!events.length) {
                        items.innerHTML = '<p class="text-xs text-gray-400 px-2 py-3 text-center">No upcoming events.</p>';
                        return;
                    }
                    items.innerHTML = events.map(function (e) {
                        return `<div class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-gray-50 transition-colors cursor-pointer" onclick="location.href='{{ route('calendar.index') }}'">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0" style="background:${e.color}22">
                                <i class="bi ${e.icon}" style="color:${e.color};font-size:13px"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-navy truncate">${e.title}</p>
                                <p class="text-[10px] text-gray-400">${e.day}, ${e.date}${e.is_holiday ? ' · <span style=\'color:#16a34a\'>Holiday</span>' : ''}</p>
                            </div>
                        </div>`;
                    }).join('');
                })
                .catch(function () {
                    items.innerHTML = '<p class="text-xs text-gray-400 px-2 py-3 text-center">Unable to load events.</p>';
                });
        });
    })();
    </script>
    @endpush

    {{-- Mobile menu (animated via CSS max-height) --}}
    <div id="mobile-menu" class="lg:hidden" style="background:color-mix(in srgb,var(--c-nav-bg),var(--c-navy) 8%)" aria-label="Mobile navigation">
        <div class="px-5 pb-5 pt-1 space-y-0.5">
            <a href="{{ route('tenant.home') }}"
               class="flex items-center gap-2 py-3 text-sm font-medium border-b last:border-0 transition-colors"
               style="border-color:color-mix(in srgb,var(--c-nav-text),transparent 88%);color:var(--c-nav-text)">
                Home
            </a>
            @if ($rootMenuItems->count())
                @foreach ($rootMenuItems as $item)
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

            @foreach ($essentialLinks as [$label, $href])
                <a href="{{ $href }}" class="flex items-center gap-2 py-3 text-sm font-medium border-b last:border-0 transition-colors" style="border-color:color-mix(in srgb,var(--c-nav-text),transparent 88%);color:var(--c-nav-text)">{{ $label }}</a>
            @endforeach

            <a href="{{ route('tenant.login') }}"
               class="flex items-center justify-center gap-2 mt-3 py-3 bg-navy rounded-xl text-white font-semibold text-sm hover:bg-navy/90 transition-colors">
                <i class="bi bi-box-arrow-in-right"></i>Login
            </a>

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
