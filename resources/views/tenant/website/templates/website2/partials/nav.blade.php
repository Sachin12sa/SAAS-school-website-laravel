@php
    $applyLabel = $settings['plus_apply_label'] ?? 'Apply Now';
    $applyUrl = $settings['plus_apply_url'] ?? route('admissions');
    $navStyle = $settings['plus_nav_style'] ?? 'glass';
    $navDensity = $settings['plus_nav_density'] ?? 'standard';

    $routeMap = [
        'home' => route('tenant.home'),
        'about' => route('about'),
        'teachers' => route('teachers.index'),
        'events' => route('events.index'),
        'news' => route('news.index'),
        'gallery' => route('gallery.index'),
        'contact' => route('contact'),
        'admission' => route('admissions'),
        'admissions' => route('admissions'),
        'faq' => route('faq'),
        'admit-card' => route('admit-card'),
        'exam-results' => route('exam-results'),
        'certificates' => route('certificates'),
    ];

    $fallbackLinks = collect([
        (object) ['title' => 'Home', 'url' => route('tenant.home'), 'children' => collect()],
        (object) ['title' => 'About', 'url' => route('about'), 'children' => collect()],
        (object) ['title' => 'Programs', 'url' => url('/programs'), 'children' => collect()],
        (object) ['title' => 'Timeline', 'url' => route('about') . '#timeline', 'children' => collect()],
        (object) ['title' => 'Gallery', 'url' => route('gallery.index'), 'children' => collect()],
        (object) ['title' => 'Contact', 'url' => route('contact'), 'children' => collect()],
    ]);

    $menuItems = ($mainMenu && $mainMenu->items && $mainMenu->items->count() > 1)
        ? $mainMenu->items
        : collect();

    if ($menuItems->isEmpty()) {
        $menuItems = $fallbackLinks;
    }

    $hasHome = $menuItems->contains(function ($item) use ($routeMap) {
        $url = $item->url ?? ($routeMap[$item->route_name ?? ''] ?? null);

        return ($item->route_name ?? null) === 'home'
            || ($url && $url !== '#' && trim(parse_url($url, PHP_URL_PATH) ?: '', '/') === '');
    });

    if (! $hasHome) {
        $menuItems = collect([(object) ['title' => 'Home', 'url' => route('tenant.home'), 'children' => collect()]])
            ->merge($menuItems);
    }

    // "School App" is replaced by the Login button; collapse duplicate labels.
    $seenTitles = [];
    $menuItems = $menuItems->reject(function ($item) use (&$seenTitles) {
        $t = strtolower(trim((string) ($item->title ?? $item->label ?? '')));
        if ($t === '' || str_contains($t, 'school app') || isset($seenTitles[$t])) {
            return true;
        }
        $seenTitles[$t] = true;
        return false;
    })->values();

    $primaryItems = $menuItems->take(7);
    $secondaryItems = $menuItems->slice(7);

    $itemTitle = fn ($item) => $item->title ?? $item->label ?? 'Untitled';
    $itemChildren = fn ($item) => collect($item->children ?? []);
    $itemTarget = fn ($item) => $item->target ?? (($item->target_new_window ?? false) ? '_blank' : '_self');
    $itemUrl = function ($item) use ($routeMap) {
        $url = $item->url ?? null;
        if ($url) {
            return $url;
        }

        if (($item->is_external ?? false) && ! empty($item->external_link)) {
            return $item->external_link;
        }

        $route = $item->route_name ?? null;
        if ($route && isset($routeMap[$route])) {
            return $routeMap[$route];
        }

        return $route ? url('/' . \Illuminate\Support\Str::slug($route)) : '#';
    };
    $isActive = function ($url) {
        $path = trim(parse_url($url, PHP_URL_PATH) ?: '', '/');
        return $path === ''
            ? request()->path() === '/'
            : request()->is($path) || request()->is($path . '/*');
    };

    // Essential public links — shown only if that label isn't already in the menu.
    $essentialLinks = collect([
        ['Gallery', route('gallery.index')],
        ['News',    route('news.index')],
        ['Events',  route('events.index')],
        ['Contact', route('contact')],
    ])->reject(fn ($l) => isset($seenTitles[strtolower($l[0])]))->values();
@endphp
<header class="plus-nav plus-nav-{{ $navStyle }} plus-nav-{{ $navDensity }}">
    <div class="plus-nav-inner">
        <a class="plus-brand" href="{{ route('tenant.home') }}">
            <span class="plus-logo-mark">
                @if($logo)<img src="{{ url('storage/'.$logo) }}" alt="{{ $schoolName }}">@else <span style="font:600 22px/1 var(--font-display)">{{ strtoupper(substr($schoolName ?? 'S', 0, 1)) }}</span>@endif
            </span>
            <span>
                <span class="plus-brand-title">{{ $schoolName }}</span>
                <span class="plus-brand-sub">{{ $tagline }}</span>
            </span>
        </a>

        <nav class="plus-menu" aria-label="Main navigation">
            @foreach($primaryItems as $item)
                @php
                    $url = $itemUrl($item);
                    $children = $itemChildren($item);
                    $active = $isActive($url) || $children->contains(fn ($child) => $isActive($itemUrl($child)));
                @endphp
                @if($children->isNotEmpty())
                    <div class="plus-nav-dropdown">
                        <a class="plus-nav-trigger {{ $active ? 'is-active' : '' }}" href="{{ $url === '#' ? 'javascript:void(0)' : $url }}">
                            {{ $itemTitle($item) }} <span aria-hidden="true">⌄</span>
                        </a>
                        <div class="plus-nav-panel">
                            @foreach($children as $child)
                                @php $childUrl = $itemUrl($child); @endphp
                                <a class="{{ $isActive($childUrl) ? 'is-active' : '' }}" href="{{ $childUrl }}" target="{{ $itemTarget($child) }}">
                                    {{ $itemTitle($child) }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a class="{{ $active ? 'is-active' : '' }}" href="{{ $url }}" target="{{ $itemTarget($item) }}">
                        {{ $itemTitle($item) }}
                    </a>
                @endif
            @endforeach
            @foreach($essentialLinks as [$label, $href])
                <a class="{{ $isActive($href) ? 'is-active' : '' }}" href="{{ $href }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="plus-nav-actions">
            <a class="plus-btn-secondary plus-nav-login" href="{{ route('tenant.login') }}">Login</a>
            <a class="plus-apply" href="{{ $applyUrl }}">{{ $applyLabel }}</a>
            <button class="plus-mobile-toggle" type="button" data-plus-menu-toggle aria-label="Open menu" aria-expanded="false">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
    @if($secondaryItems->isNotEmpty())
        <nav class="plus-submenu-row" aria-label="More pages">
            @foreach($secondaryItems as $item)
                @php
                    $url = $itemUrl($item);
                    $children = $itemChildren($item);
                    $active = $isActive($url) || $children->contains(fn ($child) => $isActive($itemUrl($child)));
                @endphp
                @if($children->isNotEmpty())
                    <div class="plus-nav-dropdown">
                        <a class="plus-nav-trigger {{ $active ? 'is-active' : '' }}" href="{{ $url === '#' ? 'javascript:void(0)' : $url }}">
                            {{ $itemTitle($item) }} <span aria-hidden="true">⌄</span>
                        </a>
                        <div class="plus-nav-panel">
                            @foreach($children as $child)
                                @php $childUrl = $itemUrl($child); @endphp
                                <a class="{{ $isActive($childUrl) ? 'is-active' : '' }}" href="{{ $childUrl }}" target="{{ $itemTarget($child) }}">
                                    {{ $itemTitle($child) }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a class="{{ $active ? 'is-active' : '' }}" href="{{ $url }}" target="{{ $itemTarget($item) }}">
                        {{ $itemTitle($item) }}
                    </a>
                @endif
            @endforeach
        </nav>
    @endif
    <div class="plus-mobile-menu" data-plus-mobile-menu>
        @foreach($menuItems as $item)
            @php
                $url = $itemUrl($item);
                $children = $itemChildren($item);
            @endphp
            <a href="{{ $url }}" target="{{ $itemTarget($item) }}">{{ $itemTitle($item) }}</a>
            @foreach($children as $child)
                <a class="plus-mobile-child" href="{{ $itemUrl($child) }}" target="{{ $itemTarget($child) }}">{{ $itemTitle($child) }}</a>
            @endforeach
        @endforeach
        @foreach($essentialLinks as [$label, $href])
            <a href="{{ $href }}">{{ $label }}</a>
        @endforeach
        <a href="{{ route('tenant.login') }}">Login</a>
        <a href="{{ $applyUrl }}">{{ $applyLabel }}</a>
    </div>
</header>
