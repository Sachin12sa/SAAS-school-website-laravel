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
    <meta property="og:title" content="@yield('title', $settings['school_name'] ?? '')">
    <meta property="og:description" content="@yield('meta_description', $settings['meta_description'] ?? '')">
    <meta property="og:image" content="@yield('og_image', url($settings['meta_image'] ?? ''))">
    <meta property="og:type" content="website">

    {{-- Favicon --}}
    @if (!empty($settings['favicon']))
        <link rel="icon" href="{{ url('storage/' . $settings['favicon']) }}">
    @endif

    {{-- Fonts: preconnect + display=swap avoids FOIT --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap"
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
                    fontFamily: {
                        display: ['"Playfair Display"', 'serif'],
                        sans: ['"DM Sans"', 'sans-serif'],
                    },
                }
            }
        }
    </script>

    <style>
        /* ── Design tokens ───────────────────────────────── */
        :root {
            --ease-out: cubic-bezier(0.23, 1, 0.32, 1);
            --ease-in-out: cubic-bezier(0.77, 0, 0.175, 1);
            --ease-drawer: cubic-bezier(0.32, 0.72, 0, 1);
            --c-navy: #0d2545;
            --c-gold: #c8922a;
        }

        /* ── Base ────────────────────────────────────────── */
        html { scroll-behavior: smooth; }
        body { font-family: 'DM Sans', sans-serif; }
        h1, h2, h3, h4 { font-family: 'Playfair Display', serif; }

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

<body class="bg-white text-gray-900 antialiased">

    {{-- ANNOUNCEMENT BAR --}}
    @include('tenant.website.partials.announcement-bar')

    {{-- NAVIGATION --}}
    @include('tenant.website.partials.nav')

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
    @include('tenant.website.partials.footer')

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
</body>

</html>
