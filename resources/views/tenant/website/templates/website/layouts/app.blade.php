<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Dynamic SEO meta --}}
    <title>@yield('title', $settings['school_name'] ?? config('app.name')) — {{ $settings['school_tagline'] ?? '' }}</title>
    <meta name="description" content="@yield('meta_description', $settings['meta_description'] ?? '')">
    <meta name="keywords" content="@yield('meta_keywords', '')">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $settings['school_name'] ?? config('app.name') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', $settings['school_name'] ?? '')">
    <meta property="og:description" content="@yield('meta_description', $settings['meta_description'] ?? '')">
    <meta property="og:image" content="@yield('og_image', url($settings['meta_image'] ?? ''))">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', $settings['school_name'] ?? '')">
    <meta name="twitter:description" content="@yield('meta_description', $settings['meta_description'] ?? '')">
    <meta name="twitter:image" content="@yield('og_image', url($settings['meta_image'] ?? ''))">

    {{-- Structured data — identifies the site as a school to search engines.
         Empty settings are stripped so no blank fields reach schema.org. --}}
    @php
        $schoolSchema = array_filter([
            '@context'    => 'https://schema.org',
            '@type'       => 'School',
            'name'        => $settings['school_name'] ?? null,
            'description' => $settings['meta_description'] ?? ($settings['school_tagline'] ?? null),
            'url'         => url('/'),
            'logo'        => !empty($settings['logo']) ? url('storage/' . $settings['logo']) : null,
            'telephone'   => $settings['phone'] ?? ($settings['mobile_no'] ?? null),
            'email'       => $settings['school_email'] ?? ($settings['email'] ?? null),
            'address'     => !empty($settings['address']) ? array_filter([
                '@type'          => 'PostalAddress',
                'streetAddress'  => $settings['address'],
                'addressCountry' => 'NP',
            ]) : null,
            'sameAs'      => array_values(array_filter([
                $settings['facebook_url']  ?? ($settings['facebook']  ?? null),
                $settings['instagram_url'] ?? ($settings['instagram'] ?? null),
                $settings['youtube_url']   ?? ($settings['youtube']   ?? null),
                $settings['linkedin_url']  ?? ($settings['linkedin']  ?? null),
                $settings['twitter_url']   ?? null,
            ])) ?: null,
        ], fn ($v) => $v !== null && $v !== '');
    @endphp
    <script type="application/ld+json">
{!! json_encode($schoolSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
    </script>

    {{-- Favicon --}}
    @if (!empty($settings['favicon']))
        <link rel="icon" href="{{ url('storage/' . $settings['favicon']) }}">
    @endif

    {{-- Fonts: preconnect + display=swap avoids FOIT --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&family=Inter:wght@400;500;600;700&family=Lora:wght@400;600;700&family=Merriweather:wght@400;700&family=Outfit:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    {{-- Tailwind CDN --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            DEFAULT: '#0d2545',
                            mid: '#173566',
                            light: '#1e4080'
                        },
                        gold: {
                            DEFAULT: '#c8922a',
                            light: '#e0a93a',
                            pale: '#fdf3e0'
                        },
                        cream: '#faf8f4',
                    },
                    fontFamily: { display: ['var(--font-display)', 'serif'], sans: ['var(--font-body)', 'sans-serif'] },
                }
            }
        }
    </script>

    @php
        $fontMap = [
            'display' => ['cormorant' => "'Cormorant Garamond'", 'playfair' => "'Playfair Display'", 'lora' => "'Lora'", 'merriweather' => "'Merriweather'"],
            'body' => ['jakarta' => "'Plus Jakarta Sans'", 'dm-sans' => "'DM Sans'", 'inter' => "'Inter'", 'outfit' => "'Outfit'"],
        ];
        $displayFont = $fontMap['display'][$settings['display_font'] ?? 'cormorant'] ?? $fontMap['display']['cormorant'];
        $bodyFont = $fontMap['body'][$settings['body_font'] ?? 'jakarta'] ?? $fontMap['body']['jakarta'];
        $templateClass = 'tpl-' . (tenant('website_template') ?? ($settings['website_template'] ?? 'template_1'));
        $animationClass = 'anim-' . ($settings['animation_style'] ?? 'elegant');
        $cardClass = 'cards-' . ($settings['card_style'] ?? 'lift');
        $shapeClass = 'shape-' . ($settings['section_shape'] ?? 'clean');
    @endphp

    <style>
        /* ── Design tokens ───────────────────────────────── */
        :root {
            --ease-out: cubic-bezier(0.23, 1, 0.32, 1);
            --ease-in-out: cubic-bezier(0.77, 0, 0.175, 1);
            --ease-drawer: cubic-bezier(0.32, 0.72, 0, 1);
            --font-display: {!! $displayFont !!}, serif;
            --font-body: {!! $bodyFont !!}, sans-serif;
            --c-navy: {{ $settings['primary_color'] ?? '#0D1B2E' }};
            --c-gold: {{ $settings['secondary_color'] ?? '#C9A227' }};
            --c-accent: {{ $settings['accent_color'] ?? '#E2B93B' }};
            --c-surface: {{ $settings['surface_color'] ?? '#FAF7F2' }};
            --c-text: {{ $settings['text_color'] ?? '#0D1B2E' }};
            --c-muted: {{ $settings['text_secondary_color'] ?? '#6B7A8D' }};
            --c-nav-bg: {{ $settings['nav_bg_color'] ?? '#ffffff' }};
            --c-nav-text: {{ $settings['nav_text_color'] ?? '#0D1B2E' }};
            --c-hero-bg: {{ $settings['hero_bg_color'] ?? '#060e1c' }};
            --c-hero-text: {{ $settings['hero_text_color'] ?? '#ffffff' }};
            --c-footer-bg: {{ $settings['footer_bg_color'] ?? '#07172e' }};
            --c-footer-text: {{ $settings['footer_text_color'] ?? '#d8d8d8' }};
            --button-radius: {{ (int)($settings['button_radius'] ?? 10) }}px;
            --card-radius: {{ (int)($settings['card_radius'] ?? 14) }}px;
            --section-spacing: {{ (int)($settings['section_spacing'] ?? 96) }}px;
        }

        /* ── Base ────────────────────────────────────────── */
        html { scroll-behavior: smooth; }
        body { font-family: var(--font-body); color: var(--c-text); }
        h1, h2, h3, h4, .font-display { font-family: var(--font-display); }
        .text-navy { color: var(--c-navy) !important; }
        .bg-navy { background-color: var(--c-navy) !important; }
        .bg-navy-mid { background-color: color-mix(in srgb, var(--c-navy), white 10%) !important; }
        .bg-gold { background-color: var(--c-gold) !important; }
        .hover\:bg-gold-light:hover { background-color: var(--c-accent) !important; }
        .text-gold { color: var(--c-gold) !important; }
        .border-gold { border-color: var(--c-gold) !important; }
        .bg-gold-pale { background-color: color-mix(in srgb, var(--c-gold), white 86%) !important; }
        .rounded-lg, .rounded-xl, .rounded-2xl { border-radius: var(--card-radius) !important; }
        .btn-primary, button[type="submit"], .website-action { border-radius: var(--button-radius) !important; }
        .tpl-template_1 section.py-20,
        .tpl-template_1 section.py-24,
        .tpl-template_1 section.py-28 { padding-top: var(--section-spacing) !important; padding-bottom: var(--section-spacing) !important; }
        .cards-flat .shadow, .cards-flat .shadow-lg, .cards-flat .shadow-xl { box-shadow: none !important; }
        .cards-glass .bg-white { background: rgba(255,255,255,.72) !important; backdrop-filter: blur(16px); }
        .cards-bordered .bg-white { border: 1px solid rgba(13,27,46,.12); box-shadow: none !important; }

        /* ── Section tag decoration ──────────────────────── */
        .section-tag::before {
            content: '';
            display: inline-block;
            width: 24px;
            height: 2px;
            background: currentColor;
            margin-right: 8px;
            vertical-align: middle;
        }

        /* ── Scroll-reveal ───────────────────────────────── */
        [data-animate] {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 650ms var(--ease-out), transform 650ms var(--ease-out);
        }
        [data-animate].is-visible {
            opacity: 1;
            transform: translateY(0);
        }
        [data-animate-delay="100"] { transition-delay: 100ms; }
        [data-animate-delay="150"] { transition-delay: 150ms; }
        [data-animate-delay="200"] { transition-delay: 200ms; }
        [data-animate-delay="250"] { transition-delay: 250ms; }
        [data-animate-delay="300"] { transition-delay: 300ms; }
        [data-animate-delay="350"] { transition-delay: 350ms; }
        [data-animate-delay="400"] { transition-delay: 400ms; }
        [data-animate-delay="450"] { transition-delay: 450ms; }
        [data-animate-delay="500"] { transition-delay: 500ms; }

        /* ── Scroll-to-top ───────────────────────────────── */
        #scroll-top {
            position: fixed;
            bottom: 28px;
            right: 28px;
            z-index: 50;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--c-navy);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transform: translateY(12px);
            transition: opacity 220ms var(--ease-out),
                        transform 220ms var(--ease-out),
                        background 160ms ease;
            pointer-events: none;
            border: none;
            box-shadow: 0 4px 18px rgba(13,37,69,.30);
        }
        #scroll-top.visible { opacity: 1; transform: translateY(0); pointer-events: auto; }
        #scroll-top:hover   { background: #173566; transform: translateY(-2px); }
        #scroll-top:active  { transform: scale(0.95); }

        /* ── Mobile nav slide ────────────────────────────── */
        #mobile-menu {
            overflow: hidden;
            max-height: 0;
            transition: max-height 320ms var(--ease-drawer);
        }
        #mobile-menu.open { max-height: 640px; }

        /* ── Dropdown scale-from-top ─────────────────────── */
        .nav-dropdown-panel {
            transform-origin: top center;
            transform: scale(0.95) translateY(-6px);
            opacity: 0;
            pointer-events: none;
            transition: transform 180ms var(--ease-out), opacity 180ms var(--ease-out);
        }
        .nav-dropdown:hover .nav-dropdown-panel,
        .nav-dropdown:focus-within .nav-dropdown-panel {
            transform: scale(1) translateY(0);
            opacity: 1;
            pointer-events: auto;
        }

        /* ── Page banner gradient overlay ────────────────── */
        .page-banner-overlay {
            background: linear-gradient(135deg, rgba(13,37,69,.95) 0%, rgba(23,53,102,.85) 100%);
        }

        /* ── Reduced motion ──────────────────────────────── */
        @media (prefers-reduced-motion: reduce) {
            [data-animate] { opacity: 1; transform: none; transition: none; }
            #scroll-top, #mobile-menu, .nav-dropdown-panel { transition: none; }
            html { scroll-behavior: auto; }
        }
    </style>

    @stack('styles')

    {{-- Google Analytics --}}
    @if (!empty($settings['google_analytics']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $settings['google_analytics'] }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag() { dataLayer.push(arguments); }
            gtag('js', new Date());
            gtag('config', '{{ $settings['google_analytics'] }}');
        </script>
    @endif
</head>

<body class="bg-white text-gray-900 antialiased {{ $templateClass }} {{ $animationClass }} {{ $cardClass }} {{ $shapeClass }}">

    {{-- ANNOUNCEMENT BAR --}}
    @include('tenant.website.templates.website.partials.announcement-bar')

    {{-- NAVIGATION --}}
    @include('tenant.website.templates.website.partials.nav')

    {{-- Flash messages --}}
    @if (session('success'))
        <div class="bg-green-50 border-l-4 border-green-500 text-green-800 px-6 py-3.5 text-sm font-medium flex items-center gap-2.5">
            <svg class="w-4 h-4 flex-shrink-0 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 px-6 py-3.5 text-sm font-medium flex items-center gap-2.5">
            <svg class="w-4 h-4 flex-shrink-0 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    {{-- PAGE CONTENT --}}
    <main>
        @yield('content')
    </main>

    {{-- FOOTER --}}
    @include('tenant.website.templates.website.partials.footer')

    {{-- POPUP BANNER --}}
    @include('tenant.website.partials.popup-banner')

    {{-- SCROLL TO TOP --}}
    <button id="scroll-top" aria-label="Scroll to top">
        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5"
             stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
            <polyline points="18 15 12 9 6 15"/>
        </svg>
    </button>

    {{-- ── Global JS ────────────────────────────────────────── --}}
    <script>
    (function () {
        // Scroll-to-top
        const btn = document.getElementById('scroll-top');
        if (btn) {
            window.addEventListener('scroll', function () {
                btn.classList.toggle('visible', window.scrollY > 400);
            }, { passive: true });
            btn.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        // Intersection Observer — scroll reveal
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.10, rootMargin: '0px 0px -40px 0px' });

            document.querySelectorAll('[data-animate]').forEach(function (el) {
                observer.observe(el);
            });
        } else {
            document.querySelectorAll('[data-animate]').forEach(function (el) {
                el.classList.add('is-visible');
            });
        }

        // Mobile menu toggle
        var mBtn = document.getElementById('mobile-menu-btn');
        var mMenu = document.getElementById('mobile-menu');
        var mIcon = document.getElementById('mobile-menu-icon');
        if (mBtn && mMenu) {
            mBtn.addEventListener('click', function () {
                var isOpen = mMenu.classList.toggle('open');
                mBtn.setAttribute('aria-expanded', isOpen);
                if (mIcon) {
                    mIcon.innerHTML = isOpen
                        ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>'
                        : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>';
                }
            });
        }
    })();
    </script>

    @stack('scripts')
    @include('tenant.website.partials.cookie-banner')
</body>

</html>
