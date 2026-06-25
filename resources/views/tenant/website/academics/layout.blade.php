@php
    $isPlus = \App\Support\WebsiteTemplate::key() === 'template_2';
    $baseLayout = $isPlus
        ? 'tenant.website.templates.website2.layout'
        : 'tenant.website.templates.website.layouts.app';

    $primary = $settings['primary_color'] ?? $school['navy'] ?? '#071A2F';
    $secondary = $settings['secondary_color'] ?? '#C9A227';
    $accent = $settings['accent_color'] ?? $secondary;
    $surface = $settings['surface_color'] ?? '#F7F9FC';
    $text = $settings['text_color'] ?? $primary;
    $muted = $settings['text_secondary_color'] ?? '#526173';

    // Academics palette — dark for Template 2 (Aurora) so it matches the cinematic
    // dark site; light editorial palette for Template 1.
    $acNavy   = $isPlus ? '#0b1020' : $primary;
    $acNavy2  = $isPlus ? '#070a14' : "color-mix(in srgb, {$primary}, black 14%)";
    $acInk    = $isPlus ? '#e9e8ff' : $text;
    $acMaroon = $isPlus ? '#22d3ee' : "color-mix(in srgb, {$accent}, black 26%)";
    $acRed    = $isPlus ? '#22d3ee' : $accent;
    $acRed2   = $isPlus ? '#a855f7' : $secondary;
    $acWhite  = $isPlus ? '#0f1426' : '#fff';
    $acSnow   = $isPlus ? '#0b1020' : $surface;
    $acSoft   = $isPlus ? '#161d33' : "color-mix(in srgb, {$surface}, {$primary} 6%)";
    $acBorder = $isPlus ? 'rgba(233,232,255,.12)' : "color-mix(in srgb, {$primary}, transparent 84%)";
    $acMuted  = $isPlus ? 'rgba(233,232,255,.6)' : $muted;
    $acBg     = $isPlus ? '#0a0e1a' : '#fff';
@endphp

@extends($baseLayout)

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        .academics-page {
            --navy: {{ $acNavy }};
            --navy-2: {{ $acNavy2 }};
            --ink: {{ $acInk }};
            --maroon: {{ $acMaroon }};
            --red: {{ $acRed }};
            --red-2: {{ $acRed2 }};
            --white: {{ $acWhite }};
            --snow: {{ $acSnow }};
            --soft: {{ $acSoft }};
            --border: {{ $acBorder }};
            --muted: {{ $acMuted }};
            background: {{ $acBg }};
            color: var(--ink);
            font-family: var(--font-body, inherit);
            line-height: 1.6;
        }

        .academics-page *,
        .academics-page *::before,
        .academics-page *::after {
            box-sizing: border-box;
        }

        .academics-page a {
            color: inherit;
            text-decoration: none;
        }

        .academics-page img {
            max-width: 100%;
            display: block;
        }

        .academics-page .wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }

        .academics-page .eyebrow {
            color: var(--maroon);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .academics-page h1,
        .academics-page h2,
        .academics-page h3 {
            color: var(--ink);
            font-family: var(--font-display, inherit);
            letter-spacing: 0;
            line-height: 1.12;
        }

        .academics-page .sec {
            padding: 74px 0;
        }

        .academics-page .sec-snow {
            background: var(--snow);
        }

        .academics-page .sec-title {
            font-size: clamp(26px, 3.4vw, 38px);
            font-weight: 900;
            text-transform: uppercase;
        }

        .academics-page .sec-intro {
            color: var(--muted);
            font-size: 17px;
            max-width: 680px;
            margin-top: 12px;
        }

        .academics-page .center {
            text-align: center;
        }

        .academics-page .center .sec-intro {
            margin-left: auto;
            margin-right: auto;
        }

        .academics-page .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 48px;
            padding: 13px 26px;
            border: 1.5px solid transparent;
            border-radius: var(--button-radius, 11px);
            cursor: pointer;
            font-size: 15px;
            font-weight: 700;
            transition: transform .18s, background .18s, color .18s, border-color .18s;
        }

        .academics-page .btn-red {
            background: var(--red);
            color: #fff;
        }

        .academics-page .btn-red:hover {
            background: var(--maroon);
            transform: translateY(-2px);
        }

        .academics-page .btn-ghost {
            background: transparent;
            color: #fff;
            border-color: rgba(255, 255, 255, .5);
        }

        .academics-page .btn-ghost:hover {
            background: #fff;
            color: var(--navy);
        }

        .academics-page .btn-outline {
            background: transparent;
            color: var(--navy);
            border-color: var(--border);
        }

        .academics-page .btn-outline:hover {
            border-color: var(--maroon);
            color: var(--maroon);
        }

        .academics-page .ph {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 160px;
            padding: 18px;
            overflow: hidden;
            border-radius: var(--card-radius, 14px);
            background: linear-gradient(135deg, var(--navy), var(--maroon));
            color: rgba(255, 255, 255, .92);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .02em;
            text-align: center;
        }

        .academics-page .ph.alt {
            background: linear-gradient(135deg, var(--navy-2), color-mix(in srgb, var(--navy), white 16%));
        }

        .academics-page .ph i {
            position: absolute;
            top: 12px;
            left: 14px;
            opacity: .6;
            font-size: 16px;
        }

        .plus-page .academics-page .hero {
            padding-top: 170px;
        }

        .plus-page .academics-page .phero {
            padding-top: 150px;
        }

        @media (max-width: 600px) {
            .academics-page .wrap {
                padding: 0 18px;
            }

            .academics-page .sec {
                padding: 56px 0;
            }

            .academics-page .btn {
                width: 100%;
            }
        }

        @yield('page-style')
    </style>
@endpush

@section('content')
    <div class="academics-page">
        @yield('academics-content')
    </div>
@endsection
