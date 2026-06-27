@php
    $currentUrl   = url()->current();
    $pathOf       = fn ($u) => rtrim(parse_url((string) $u, PHP_URL_PATH) ?: '', '/');
    $curPath      = $pathOf($currentUrl);
    $navLinkClass = "px-4 py-2 rounded-lg text-sm font-medium transition-colors duration-150";
    $navActive    = "bg-gold text-navy";
    $navInactive  = "hover:bg-gold-pale";
    $navStyle     = $settings['nav_style'] ?? 'two-tier';
    // Which of the 3 navbar designs to render (chosen in Site Settings).
    $navVariant = in_array($settings['nav_variant'] ?? 'classic', ['classic', 'centered', 'modern'], true)
        ? ($settings['nav_variant'] ?? 'classic') : 'classic';

    // ── Build the menu ONCE; every variant renders from the same buckets ──────────
    $rootMenuItems = ($mainMenu && $mainMenu->items) ? $mainMenu->items : collect();
    $homeUrls = array_map(fn ($u) => rtrim((string) $u, '/'), ['#', '/', url('/'), route('tenant.home')]);
    $seenTitles = [];
    $rootMenuItems = $rootMenuItems->reject(function ($item) use ($homeUrls, &$seenTitles) {
        $title = strtolower(trim($item->title));
        // Home has its own link, "School App" → Login button, "Calendar" → the Calendar dropdown.
        if (in_array($title, ['home', 'calendar'], true) || str_contains($title, 'school app')
            || in_array(rtrim((string) $item->url, '/'), $homeUrls, true)) {
            return true;
        }
        if (isset($seenTitles[$title])) {
            return true; // collapse duplicate labels (e.g. two "Life at School")
        }
        $seenTitles[$title] = true;
        return false;
    })->values();

    // Paths already in the menu — so the auto "essential" links never duplicate them
    // (catches e.g. a "Contact Us" item vs the built-in "Contact" link — same /contact path).
    $seenPaths = [];
    foreach ($rootMenuItems as $mi) {
        $seenPaths[$pathOf($mi->url)] = true;
        foreach ($mi->children as $mc) { $seenPaths[$pathOf($mc->url)] = true; }
    }

    // Essential public links — added only when neither the label nor the path is already present.
    $essentialObjs = collect([
        ['Gallery', route('gallery.index')],
        ['News',    route('news.index')],
        ['Events',  route('events.index')],
        ['Contact', route('contact')],
    ])->reject(fn ($l) => isset($seenTitles[strtolower($l[0])]) || isset($seenPaths[$pathOf($l[1])]))
      ->map(fn ($l) => (object) ['title' => $l[0], 'url' => $l[1], 'target' => '_self', 'children' => collect()])
      ->values();

    // One ordered list (Home first), then a single split: first 7 = primary, rest = utility.
    // The split is by menu order (sort_order) so the school controls what's prominent.
    $homeLink   = (object) ['title' => 'Home', 'url' => route('tenant.home'), 'target' => '_self', 'children' => collect()];
    $fullNav    = collect([$homeLink])->merge($rootMenuItems)->merge($essentialObjs)->values();
    $primaryNav = $fullNav->take(7)->values();   // main bar / centered row / modern pills
    $utilityNav = $fullNav->slice(7)->values();  // sub-bar / top strip / "More"

    $navCaptions = [
        'home' => 'Welcome', 'about' => 'Who we are', 'programs' => 'Academics', 'academics' => 'Academics',
        'insights' => 'Updates', 'boarding' => 'Residential care', 'life at school' => 'Student life',
        'campus life' => 'Student life', 'transportation' => 'Getting here', 'admissions' => 'Apply now',
        'gallery' => 'Moments', 'news' => 'Updates', 'events' => "What's on", 'contact' => 'Get in touch',
        'teachers' => 'Our faculty', 'testimonials' => 'Reviews', 'faq' => 'Questions', 'faqs' => 'Questions',
    ];

    // Student portal — shown only for the sections the school keeps enabled (same gate the pages enforce).
    $portalLinks = collect([
        ['Admit Card',   route('admit-card'),   'show_admit_card',   'bi-card-heading'],
        ['Exam Results', route('exam-results'), 'show_exam_results', 'bi-clipboard2-check'],
        ['Certificates', route('certificates'), 'show_certificates', 'bi-award'],
    ])->reject(fn ($l) => ($settings[$l[2]] ?? 'enabled') === 'disabled')->values();

    $admissionsOpen = !empty($settings['admission_open']) && $settings['admission_open'] === 'true';
@endphp

<nav class="sticky top-0 z-50 border-b-[3px] border-gold {{ $navStyle === 'glass' ? 'backdrop-blur-xl bg-white/85' : '' }}" role="navigation" aria-label="Main navigation">
    @if($navVariant === 'centered')
        @include('tenant.website.templates.website.partials.nav-centered')
    @elseif($navVariant === 'modern')
        @include('tenant.website.templates.website.partials.nav-modern')
    @else
        @include('tenant.website.templates.website.partials.nav-classic')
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
            @foreach ($fullNav as $item)
                <a href="{{ $item->url }}" target="{{ $item->target }}"
                   class="flex items-center gap-2 py-3 text-sm font-medium border-b last:border-0 transition-colors"
                   style="border-color:color-mix(in srgb,var(--c-nav-text),transparent 88%);color:{{ $curPath === $pathOf($item->url) ? 'var(--c-gold)' : 'var(--c-nav-text)' }}">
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

            @if ($portalLinks->isNotEmpty())
                <p class="pt-4 pb-1 text-[11px] font-bold uppercase tracking-wider" style="color:color-mix(in srgb,var(--c-nav-text),transparent 45%)">Student Portal</p>
                @foreach ($portalLinks as [$label, $href, $key, $icon])
                    <a href="{{ $href }}" class="flex items-center gap-2.5 py-3 text-sm font-medium border-b last:border-0 transition-colors" style="border-color:color-mix(in srgb,var(--c-nav-text),transparent 88%);color:var(--c-nav-text)"><i class="bi {{ $icon }} text-gold"></i>{{ $label }}</a>
                @endforeach
            @endif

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
