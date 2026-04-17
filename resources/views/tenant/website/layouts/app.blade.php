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
    <meta property="og:image" content="@yield('og_image', asset($settings['meta_image'] ?? ''))">

    {{-- Favicon --}}
    @if (!empty($settings['favicon']))
        <link rel="icon" href="{{ asset($settings['favicon']) }}">
    @endif

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap"
        rel="stylesheet">

    {{-- Tailwind CDN (replace with npm install for production) --}}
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

    {{-- Global styles --}}
    <style>
        body {
            font-family: 'DM Sans', sans-serif;
        }

        h1,
        h2,
        h3,
        h4 {
            font-family: 'Playfair Display', serif;
        }

        .section-tag::before {
            content: '';
            display: inline-block;
            width: 24px;
            height: 2px;
            background: currentColor;
            margin-right: 8px;
            vertical-align: middle;
        }
    </style>

    @stack('styles')

    {{-- Google Analytics --}}
    @if (!empty($settings['google_analytics']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $settings['google_analytics'] }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];

            function gtag() {
                dataLayer.push(arguments);
            }
            gtag('js', new Date());
            gtag('config', '{{ $settings['google_analytics'] }}');
        </script>
    @endif
</head>

<body class="bg-white text-gray-900 antialiased">

    {{-- NAVIGATION --}}
    @include('tenant.website.partials.nav')

    {{-- Flash messages --}}
    @if (session('success'))
        <div class="bg-green-50 border-l-4 border-green-500 text-green-800 px-6 py-4 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- PAGE CONTENT --}}
    <main>
        @yield('content')
    </main>

    {{-- FOOTER --}}
    @include('tenant.website.partials.footer')

    @stack('scripts')
</body>

</html>
