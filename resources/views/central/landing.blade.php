<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
    $brandName = $landingSettings['landing_brand_name'] ?? 'Shikshara';
    $brandAccent = $landingSettings['landing_brand_accent'] ?? 'ra';
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings);
    $hero = $sections['hero'] ?? null;
    $stats = $sections['stats'] ?? null;
    $features = $sections['features'] ?? null;
    $steps = $sections['steps'] ?? null;
    $modules = $sections['modules'] ?? null;
    $pricing = $sections['pricing'] ?? null;
    $demo = $sections['demo'] ?? null;
    $register = $sections['register'] ?? null;
    $ai = $sections['ai'] ?? null;
    $footer = $sections['footer'] ?? null;
    $centralDomain = config('tenancy.central_domains')[0] ?? 'yoursaas.com';
    $sectionStyle = function ($section, array $fallback = []) use ($landingTheme) {
        $colors = array_merge([
            'background' => $fallback['background'] ?? $landingTheme['page_bg'],
            'surface' => $fallback['surface'] ?? $landingTheme['surface'],
            'text' => $fallback['text'] ?? $landingTheme['text'],
            'muted' => $fallback['muted'] ?? $landingTheme['muted'],
            'accent' => $fallback['accent'] ?? $landingTheme['accent'],
            'primary' => $fallback['primary'] ?? $landingTheme['primary'],
        ], $section?->settings['colors'] ?? []);

        return collect([
            '--section-bg:' . $colors['background'],
            '--section-surface:' . $colors['surface'],
            '--section-text:' . $colors['text'],
            '--section-muted:' . $colors['muted'],
            '--section-accent:' . $colors['accent'],
            '--section-primary:' . $colors['primary'],
        ])->implode(';');
    };
    @endphp
    @include('central.partials.landing-seo', [
        'seoTitle' => $landingSettings['landing_meta_title'] ?? 'Shikshara - AI School Management Software for Modern Schools',
        'seoDescription' => $landingSettings['landing_meta_description'] ?? 'Shikshara is an AI-assisted school management platform for attendance, fees, exams, notices, analytics, parent communication and school websites.',
        'seoUrl' => route('landing'),
    ])
    {{-- Fonts + icons loaded NON-render-blocking (media=print → onload swap).
         This removes them from the critical render path — the #1 fix for the
         Lighthouse Performance score. Inter trimmed to the 5 weights actually
         used (was 9 weights + every italic). System font paints instantly, then
         Inter swaps in. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" media="print" onload="this.media='all'"
          href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap">
    {{-- Bootstrap Icons self-hosted (was CDN — flagged for font-display + unused CSS). --}}
    <link rel="stylesheet" media="print" onload="this.media='all'"
          href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap">
        <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    </noscript>

    <style>
    /* ════════════════════════════════════════════════════════════════════
       THE SCHOOL COPYBOOK, Shikshara landing design system
       A page typeset like a crafted Nepali school exercise book:
       ruled paper, a red margin rule, ink serif headlines, marigold stamps.
       Display: Fraunces · Body/UI: Outfit (brand font, same as auth pages)
       ════════════════════════════════════════════════════════════════════ */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
        {!! \App\Support\LandingTheme::cssVariables($landingTheme) !!};
        --ink: var(--navy);
        --ink-dk: var(--navy-dk);
        --paper: var(--warm);
        --marigold: var(--orange);
        --marigold-lt: var(--orange-lt);
        --rule: color-mix(in srgb, var(--ink) 9%, transparent);
        --margin-red: #D26B5B;
        /* Same font as every other landing page, Inter (per brand decision) */
        --font-display: 'Inter', system-ui, sans-serif;
        --font-body: 'Inter', system-ui, sans-serif;
        --shadow-ink: 0 2px 0 var(--ink-dk);
        --lift: 0 24px 60px -28px color-mix(in srgb, var(--ink) 38%, transparent);
    }

    html { scroll-behavior: smooth; }
    body {
        font-family: var(--font-body);
        font-size: 16.5px;
        line-height: 1.65;
        color: var(--text);
        background: var(--paper);
        -webkit-font-smoothing: antialiased;
        overflow-x: hidden;
    }
    ::selection { background: var(--marigold); color: var(--ink-dk); }

    .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }
    .section { padding: clamp(72px, 10vw, 118px) 0; }

    /* ── Copybook paper: ruled lines + grain ──────────────────────────── */
    .paper-ruled {
        background-image:
            repeating-linear-gradient(to bottom, transparent 0 38px, var(--rule) 38px 39px);
        background-size: 100% 39px;
    }
    .grain { position: relative; }
    .grain::after {
        content: ''; position: absolute; inset: 0; z-index: 1; pointer-events: none; opacity: .35;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2'/%3E%3CfeColorMatrix values='0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.04 0'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)'/%3E%3C/svg%3E");
    }
    .grain > * { position: relative; z-index: 2; }

    /* per-section CMS color override hook (kept from the CMS contract) */
    .landing-dynamic { background: var(--section-bg); color: var(--section-text); position: relative; overflow: hidden; }

    /* ── Floating background particles (restored from the original design) ── */
    .landing-dynamic::before {
        content: ''; position: absolute; inset: 0; pointer-events: none; z-index: 1; opacity: .5;
        background:
            radial-gradient(circle at 11% 24%, color-mix(in srgb, var(--section-accent) 56%, transparent) 0 4px, transparent 4.8px),
            radial-gradient(circle at 82% 18%, color-mix(in srgb, var(--section-primary) 48%, transparent) 0 7px, transparent 7.8px),
            radial-gradient(circle at 56% 62%, color-mix(in srgb, var(--section-accent) 44%, transparent) 0 3px, transparent 3.8px),
            radial-gradient(circle at 27% 42%, color-mix(in srgb, var(--section-primary) 38%, transparent) 0 2.4px, transparent 3.2px),
            linear-gradient(45deg, transparent 0 48%, color-mix(in srgb, var(--section-accent) 48%, transparent) 48% 52%, transparent 52%) 22% 78% / 34px 34px no-repeat,
            linear-gradient(45deg, color-mix(in srgb, var(--section-primary) 36%, transparent), color-mix(in srgb, var(--section-accent) 28%, transparent)) 72% 68% / 18px 18px no-repeat,
            linear-gradient(45deg, color-mix(in srgb, var(--section-accent) 30%, transparent), color-mix(in srgb, var(--section-primary) 22%, transparent)) 8% 72% / 13px 13px no-repeat,
            conic-gradient(from 30deg, transparent 0 33%, color-mix(in srgb, var(--section-accent) 42%, transparent) 33% 66%, transparent 66%) 91% 50% / 32px 32px no-repeat,
            conic-gradient(from 180deg, transparent 0 33%, color-mix(in srgb, var(--section-primary) 38%, transparent) 33% 66%, transparent 66%) 34% 16% / 24px 24px no-repeat;
        animation: shapeDrift 12s ease-in-out infinite;
    }
    .landing-dynamic::after {
        content: ''; position: absolute; inset: 0; pointer-events: none; z-index: 1; opacity: .35;
        background:
            radial-gradient(circle at 64% 30%, rgba(255,255,255,.62) 0 3px, transparent 3.8px),
            radial-gradient(circle at 75% 76%, color-mix(in srgb, var(--section-primary) 34%, transparent) 0 2.5px, transparent 3.4px),
            linear-gradient(45deg, color-mix(in srgb, var(--section-primary) 34%, transparent), color-mix(in srgb, var(--section-primary) 26%, transparent)) 14% 58% / 14px 14px no-repeat,
            linear-gradient(45deg, color-mix(in srgb, var(--section-accent) 28%, transparent), color-mix(in srgb, var(--section-primary) 22%, transparent)) 42% 24% / 16px 16px no-repeat,
            conic-gradient(from 45deg, transparent 0 33%, rgba(255,255,255,.44) 33% 66%, transparent 66%) 48% 84% / 22px 22px no-repeat,
            linear-gradient(45deg, transparent 0 48%, color-mix(in srgb, var(--section-accent) 40%, transparent) 48% 52%, transparent 52%) 88% 84% / 28px 28px no-repeat;
        animation: shapeDriftAlt 16s ease-in-out infinite;
    }
    .landing-dynamic > * { position: relative; z-index: 2; }
    @keyframes shapeDrift    { 0%, 100% { transform: translate3d(0,0,0); } 50% { transform: translate3d(26px,-22px,0); } }
    @keyframes shapeDriftAlt { 0%, 100% { transform: translate3d(0,0,0); } 50% { transform: translate3d(-22px,24px,0); } }
    @media (prefers-reduced-motion: reduce) {
        .landing-dynamic::before, .landing-dynamic::after { animation: none; }
    }
    .landing-dynamic .sec-title, .landing-dynamic .sp-title,
    .landing-dynamic .fc-title { color: var(--section-primary); }
    .landing-dynamic .sec-label, .landing-dynamic .sp-label { color: color-mix(in srgb, var(--section-text) 64%, transparent); }

    /* ── Editorial section headers: index-line style ──────────────────── */
    .sec-head { display: grid; grid-template-columns: auto 1fr; gap: 18px 26px; align-items: baseline; margin-bottom: clamp(40px, 6vw, 64px); }
    .sec-label {
        font-family: var(--font-body); font-size: 12px; font-weight: 700;
        letter-spacing: .22em; text-transform: uppercase; white-space: nowrap;
        display: inline-flex; align-items: center; gap: 10px;
    }
    .sec-label::before { content: ''; width: 34px; height: 2px; background: var(--marigold); }
    .sec-title {
        font-family: var(--font-display); font-optical-sizing: auto;
        font-size: clamp(30px, 4.2vw, 46px); font-weight: 800; letter-spacing: -.025em;
        line-height: 1.04; grid-column: 1 / -1;
    }
    .sec-sub { grid-column: 1 / -1; max-width: 60ch; font-size: 17px; color: var(--section-muted, var(--muted)); margin-top: -16px; }

    /* ── Buttons: ink-stamped ──────────────────────────────────────────── */
    .btn-hero-p, .btn-submit {
        display: inline-flex; align-items: center; justify-content: center; gap: 10px;
        font-family: var(--font-body); font-weight: 700; font-size: 16px;
        background: var(--ink); color: var(--paper); border: none; cursor: pointer;
        padding: 16px 30px; border-radius: 4px;
        box-shadow: 4px 4px 0 color-mix(in srgb, var(--ink) 22%, transparent);
        transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
        text-decoration: none;
    }
    .btn-hero-p:hover, .btn-submit:hover { background: var(--ink-dk); transform: translate(-2px,-2px); box-shadow: 7px 7px 0 color-mix(in srgb, var(--ink) 22%, transparent); }
    .btn-hero-p:active, .btn-submit:active { transform: translate(2px,2px); box-shadow: 1px 1px 0 color-mix(in srgb, var(--ink) 22%, transparent); }
    .btn-hero-s {
        display: inline-flex; align-items: center; gap: 9px; padding: 16px 8px;
        font-weight: 700; font-size: 16px; color: var(--ink); text-decoration: none;
        background: linear-gradient(var(--marigold), var(--marigold)) 0 100% / 100% 3px no-repeat;
        transition: background-size .25s ease, color .2s;
    }
    .btn-hero-s:hover { background-size: 100% 38%; }

    /* ══════════════════════════════════════════════════════════════════
       HERO, a giant exercise-book page
       ══════════════════════════════════════════════════════════════════ */
    .hero {
        position: relative; overflow: hidden;
        padding: clamp(64px, 8vw, 108px) 0 clamp(78px, 9vw, 124px);
    }
    /* Diagonal split: right gradient panel behind the dashboard (like the
       original two-section hero), left stays cream paper */
    .hero-bg-r {
        position: absolute; top: 0; right: 0; bottom: 0; width: 54%;
        z-index: 1; pointer-events: none;
        background: linear-gradient(140deg, var(--section-primary, var(--ink)) 0%, var(--section-accent, var(--marigold)) 64%, var(--section-primary, var(--ink)) 100%);
        clip-path: polygon(24% 0, 100% 0, 100% 100%, 0 100%);
    }
    /* soft glow orbs drifting inside the gradient panel (transform-only) */
    .hero-bg-r::before, .hero-bg-r::after {
        content: ''; position: absolute; border-radius: 50%;
    }
    .hero-bg-r::before {
        width: 48%; aspect-ratio: 1; right: -10%; top: -14%;
        background: radial-gradient(circle, rgba(255,255,255,.20), transparent 66%);
    }
    .hero-bg-r::after {
        width: 42%; aspect-ratio: 1; left: 8%; bottom: -12%;
        background: radial-gradient(circle, color-mix(in srgb, var(--marigold) 60%, transparent), transparent 68%);
        mix-blend-mode: soft-light;
    }
    .js-motion .hero-bg-r::before { animation: shapeDrift 11s ease-in-out infinite; }
    .js-motion .hero-bg-r::after  { animation: shapeDriftAlt 13s ease-in-out infinite; }
    /* Devanagari brand watermark, centred in the left white space; slowly
       travels from the top of the hero all the way to its bottom edge and
       floats back up (transform-only + container units, GPU-friendly) */
    .hero-watermark {
        position: absolute; left: 0; top: 0; bottom: 0; width: 55%;
        z-index: 1; pointer-events: none; text-align: center;
        container-type: size; user-select: none;
    }
    .hero-watermark span {
        display: inline-block;
        font-family: var(--font-display); font-weight: 900;
        font-size: clamp(92px, 12vw, 185px); line-height: 1;
        color: color-mix(in srgb, var(--ink) 7%, transparent);
    }
    .js-motion .hero-watermark span { animation: wmTravel 14s ease-in-out infinite; }
    @keyframes wmTravel {
        0%, 100% { transform: translateY(0); }
        50%      { transform: translateY(calc(100cqh - 100%)); }
    }
    /* older browsers without container units: keep the gentle bob instead */
    @supports not (height: 100cqh) {
        .js-motion .hero-watermark span { animation: wmBob 6.5s ease-in-out infinite; }
    }
    @keyframes wmBob {
        0%, 100% { transform: translateY(0); }
        45%      { transform: translateY(-26px); }
        62%      { transform: translateY(-19px); }
    }
    /* hand-drawn doodles floating in the left whitespace */
    .hero-doodles { position: absolute; inset: 0; z-index: 1; pointer-events: none; }
    .doodle { position: absolute; opacity: .55; }
    .d-star { left: 5%; bottom: 15%; font-size: 30px; color: var(--marigold); }
    .d-ring { left: 39%; top: 11%; width: 16px; height: 16px; border: 2.5px solid var(--marigold); border-radius: 50%; }
    .d-dot  { left: 3.5%; top: 47%; width: 9px; height: 9px; background: color-mix(in srgb, var(--ink) 32%, transparent); border-radius: 50%; }
    .js-motion .d-star { animation: shapeDrift 9s ease-in-out infinite; }
    .js-motion .d-ring { animation: shapeDriftAlt 12s ease-in-out infinite; }
    .js-motion .d-dot  { animation: shapeDrift 14s 1s ease-in-out infinite; }
    /* chalk accents on the gradient panel, faint, hand-drawn, no boxes */
    .d-chalk-star { right: 5%; top: 14%; font-size: 26px; color: rgba(255,255,255,.55); }
    .d-chalk-ring { right: 10%; bottom: 14%; width: 24px; height: 24px; border: 2.5px dashed rgba(255,255,255,.5); border-radius: 50%; }
    .d-chalk-plus { right: 3.5%; top: 48%; font-size: 22px; font-weight: 700; color: rgba(255,255,255,.45); }
    .js-motion .d-chalk-star { animation: shapeDriftAlt 11s ease-in-out infinite; }
    .js-motion .d-chalk-ring { animation: shapeDrift 13s 1.5s ease-in-out infinite; }
    .js-motion .d-chalk-plus { animation: shapeDriftAlt 15s .8s ease-in-out infinite; }
    /* chalk only where the gradient has real empty space, wide screens */
    @media (max-width: 1380px) { .d-chalk { display: none; } }
    @media (max-width: 880px) { .hero-doodles { display: none; } }
    .hero-wrap {
        position: relative; z-index: 4;
        max-width: 1180px; margin: 0 auto; padding: 0 24px 0 clamp(48px, 9vw, 124px);
        display: grid; grid-template-columns: 1.04fr .96fr; gap: clamp(32px, 5vw, 72px);
        align-items: center;
    }
    .hero-badge {
        display: inline-flex; align-items: center; gap: 9px;
        font-size: 12px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase;
        color: var(--ink); padding: 9px 16px;
        border: 1.5px dashed color-mix(in srgb, var(--ink) 38%, transparent);
        border-radius: 3px; transform: rotate(-1.2deg); background: var(--white);
    }
    .hero-badge i { color: var(--marigold); }
    .hero-h1 {
        font-family: var(--font-display); font-optical-sizing: auto;
        font-size: clamp(40px, 5.4vw, 68px); font-weight: 900;
        line-height: 1.04; letter-spacing: -.02em; color: var(--ink);
        margin: 26px 0 22px;
    }
    .hero-h1 em {
        font-style: italic; font-weight: 700; color: var(--ink);
        /* inline-block so the absolutely-positioned ring SVG gets a reliable
           containing block (plain inline boxes mis-anchor abs children) */
        display: inline-block; position: relative; white-space: nowrap;
    }
    /* hand-drawn marigold circle around the second line */
    .hero-h1 em svg.ring {
        position: absolute; inset: -12% -5% -22% -4%; width: 109%; height: 138%;
        overflow: visible; pointer-events: none;
    }
    .hero-h1 em svg.ring path {
        fill: none; stroke: var(--marigold); stroke-width: 5; stroke-linecap: round;
        stroke-dasharray: 1500; stroke-dashoffset: 1500;
    }
    .js-motion .hero-h1.vs-in em svg.ring path { animation: drawRing 1.2s .55s cubic-bezier(.6,0,.3,1) forwards; }
    html:not(.js-motion) .hero-h1 em svg.ring path { stroke-dashoffset: 0; }
    @keyframes drawRing { to { stroke-dashoffset: 0; } }

    /* ── Scroll-drawn curvy thread (weaves down the whole page) ──────────
       A centred marigold S-curve spanning the full document: its drawn
       length tracks scroll progress, so it writes downward as you scroll
       down and retracts as you scroll up. It lives in the BACKGROUND:
       multiply-blended and faint, so it never obscures content, present,
       but barely there. Soft nodes light up at each bend. */
    .scroll-thread {
        position: absolute; top: 0; left: 0; width: 100%;
        z-index: 40; pointer-events: none; overflow: visible;
        mix-blend-mode: multiply; opacity: .65;
    }
    .scroll-thread .thread-halo {
        fill: none; stroke: var(--marigold); stroke-width: 7;
        opacity: .14; stroke-linecap: round; stroke-linejoin: round;
    }
    .scroll-thread .thread-core {
        fill: none; stroke: var(--marigold); stroke-width: 2.2;
        opacity: .58; stroke-linecap: round; stroke-linejoin: round;
    }
    .scroll-thread .thread-node {
        fill: #fff; stroke: var(--marigold); stroke-width: 1.6;
        filter: drop-shadow(0 0 3px var(--marigold));
        transition: opacity .3s ease;
    }
    /* keep it off cramped layouts where it would cross the single column */
    @media (max-width: 880px) { .scroll-thread { display: none; } }
    .hero-p { font-size: clamp(16px, 1.5vw, 19px); line-height: 1.75; color: var(--muted); max-width: 54ch; }
    .hero-ctas { display: flex; flex-wrap: wrap; gap: 14px 26px; align-items: center; margin: 32px 0 26px; }
    .trust-row { display: flex; flex-wrap: wrap; gap: 10px 26px; }
    .trust-item { display: inline-flex; align-items: center; gap: 8px; font-size: 14.5px; font-weight: 600; color: var(--muted); }
    .trust-item i { color: var(--ink); font-size: 15px; }

    /* ── Hero right: the app, pinned to the page with washi tape ─────── */
    .hero-right { position: relative; }
    .pinboard { position: relative; transform: rotate(1.4deg); z-index: 3; }
    .dash-mock {
        position: relative; background: var(--white); border: 1.5px solid color-mix(in srgb, var(--ink) 16%, transparent);
        border-radius: 10px; box-shadow: var(--lift);
        display: grid; grid-template-columns: 158px 1fr; overflow: hidden;
        min-height: 372px;
    }
    .tape {
        position: absolute; width: 112px; height: 30px; z-index: 6;
        background: color-mix(in srgb, var(--marigold) 42%, #fff 22%);
        opacity: .85; box-shadow: 0 2px 6px rgba(0,0,0,.08);
    }
    .tape-l { top: -14px; left: 8%; transform: rotate(-7deg); }
    .tape-r { bottom: -13px; right: 6%; transform: rotate(5deg); }
    .dash-side { background: var(--ink-dk); color: #fff; padding: 18px 14px; }
    .dash-side-logo { font-family: var(--font-display); font-weight: 700; font-size: 15px; margin-bottom: 18px; letter-spacing: .01em; }
    .dm { display: flex; align-items: center; gap: 9px; font-size: 12px; font-weight: 600; color: rgba(255,255,255,.62); padding: 8px 9px; border-radius: 6px; margin-bottom: 2px; }
    .dm-dot { width: 5px; height: 5px; border-radius: 50%; background: currentColor; opacity: .6; }
    .dm.on { background: rgba(255,255,255,.12); color: #fff; }
    .dm.on .dm-dot { background: var(--marigold); opacity: 1; }
    .dash-body { padding: 18px; background: #FDFBF6; }
    .db-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; }
    .db-ttl { font-weight: 700; font-size: 13.5px; color: var(--ink); }
    .db-date {
        font-size: 10.5px; font-weight: 700; color: var(--ink); background: var(--marigold-lt);
        padding: 4px 9px; border-radius: 3px; border: 1px solid color-mix(in srgb, var(--ink) 14%, transparent);
    }
    .db-cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 9px; margin-bottom: 14px; }
    .db-card { background: #fff; border: 1px solid var(--rule); border-radius: 7px; padding: 10px 11px; }
    .db-card-n { font-family: var(--font-display); font-weight: 700; font-size: 21px; color: var(--ink); line-height: 1.1; }
    .db-card-l { font-size: 10px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; color: var(--muted); }
    .db-tbl { background: #fff; border: 1px solid var(--rule); border-radius: 7px; overflow: hidden; }
    .db-tbl-hd, .db-row { display: grid; grid-template-columns: 1.5fr 1fr .8fr; gap: 8px; padding: 8px 12px; font-size: 11.5px; }
    .db-tbl-hd { background: var(--paper); font-weight: 800; letter-spacing: .04em; text-transform: uppercase; font-size: 9.5px; color: var(--muted); border-bottom: 1px solid var(--rule); }
    .db-row { border-bottom: 1px dashed var(--rule); color: var(--text); }
    .db-row:last-child { border-bottom: none; }
    .mk {
        font-size: 9px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase;
        padding: 2px 7px; border-radius: 2px; border: 1.4px solid currentColor;
        transform: rotate(-3deg); display: inline-block;
    }
    .mk-g { color: var(--ink); } .mk-y { color: var(--margin-red); }
    /* floating sticky notes */
    .float-note {
        position: absolute; z-index: 7; background: #fff; border: 1.5px solid color-mix(in srgb, var(--ink) 16%, transparent);
        border-radius: 8px; padding: 11px 14px; box-shadow: 0 14px 34px -16px color-mix(in srgb, var(--ink) 45%, transparent);
        display: flex; align-items: center; gap: 10px; font-size: 12.5px; font-weight: 600;
    }
    .float-note .fn-ic { width: 30px; height: 30px; border-radius: 7px; display: grid; place-items: center; font-size: 15px; flex-shrink: 0; }
    .note-a { top: -26px; right: -14px; transform: rotate(2.6deg); }
    .note-a .fn-ic { background: var(--marigold-lt); color: var(--ink); }
    .note-b { bottom: -24px; left: -20px; transform: rotate(-2.2deg); }
    .note-b .fn-ic { background: color-mix(in srgb, var(--ink) 12%, transparent); color: var(--ink); }
    .js-motion .note-a { animation: bob 7s ease-in-out infinite; }
    .js-motion .note-b { animation: bob 8s 1.2s ease-in-out infinite; }
    @keyframes bob { 50% { transform: translateY(-8px) rotate(2.6deg); } }

    /* the mobile app, a phone peeking in front of the dashboard */
    .phone-mock {
        position: absolute; right: -30px; bottom: -46px; z-index: 8;
        width: 152px; border-radius: 24px; background: var(--ink-dk);
        border: 5px solid var(--ink-dk);
        box-shadow: 0 26px 52px -18px rgba(0,0,0,.5);
        transform: rotate(3.5deg); overflow: hidden;
    }
    .js-motion .phone-mock { animation: phoneBob 7.5s .9s ease-in-out infinite; }
    @keyframes phoneBob { 50% { transform: translateY(-10px) rotate(3.5deg); } }
    .phone-screen { background: #FDFBF6; border-radius: 19px; overflow: hidden; }
    .ph-head { background: var(--ink-dk); color: #fff; padding: 15px 10px 10px; text-align: center; position: relative; }
    .ph-notch { position: absolute; top: 5px; left: 50%; transform: translateX(-50%); width: 46px; height: 5px; border-radius: 99px; background: rgba(255,255,255,.28); }
    .ph-ttl { font-family: var(--font-display); font-weight: 700; font-size: 11px; letter-spacing: .01em; }
    .ph-sub { font-size: 8px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; color: var(--marigold); margin-top: 1px; }
    .ph-body { padding: 9px 8px; display: grid; gap: 7px; }
    .ph-card { background: #fff; border: 1px solid var(--rule); border-radius: 8px; padding: 7px 8px; display: flex; gap: 8px; align-items: center; }
    .ph-ic { width: 23px; height: 23px; border-radius: 6px; background: var(--marigold-lt); display: grid; place-items: center; font-size: 11px; color: var(--ink); flex: 0 0 auto; }
    .ph-card b { display: block; font-size: 8.5px; color: var(--ink); line-height: 1.3; }
    .ph-card span.s { display: block; font-size: 7.5px; color: var(--muted); }
    .ph-bar { display: flex; justify-content: space-around; padding: 7px 4px 8px; border-top: 1px solid var(--rule); background: #fff; font-size: 11px; color: var(--muted); }
    .ph-bar i.on { color: var(--ink); }
    /* little "Mobile App" flag pinned to the phone */
    .phone-tag {
        position: absolute; right: 8px; bottom: 116px; z-index: 9;
        font-size: 10px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase;
        background: var(--ink); color: var(--paper); padding: 5px 11px; border-radius: 999px;
        transform: rotate(-4deg); box-shadow: 0 8px 20px -8px rgba(0,0,0,.4);
    }

    /* school stickers, stuck to the pinned app like stickers on a notebook
       cover: white sticker rim, dashed inner ring, a slow peel-wobble */
    .sticker {
        position: absolute; z-index: 9; width: 52px; height: 52px; border-radius: 50%;
        display: grid; place-items: center; font-size: 21px;
        background: var(--marigold); color: var(--ink);
        border: 3px solid var(--white);
        box-shadow: 0 10px 22px -10px color-mix(in srgb, var(--ink) 55%, transparent);
        transform: rotate(var(--r, 0deg));
    }
    .sticker::before {
        content: ''; position: absolute; inset: 3px; border-radius: 50%;
        border: 1.5px dashed color-mix(in srgb, var(--ink) 32%, transparent);
    }
    .stk-cap    { top: -26px; left: -18px; --r: -12deg; }
    .stk-book   { left: -26px; bottom: 27%; --r: 9deg; background: var(--white); }
    .stk-pencil { bottom: -24px; left: 40%; --r: -7deg; background: var(--ink-dk); color: var(--paper); }
    .stk-pencil::before { border-color: rgba(255,255,255,.35); }
    .js-motion .sticker    { animation: stkPeel 6.5s ease-in-out infinite; }
    .js-motion .stk-book   { animation-delay: -2.1s; animation-duration: 7.5s; }
    .js-motion .stk-pencil { animation-delay: -4.2s; animation-duration: 8s; }
    @keyframes stkPeel {
        0%, 100% { transform: rotate(var(--r, 0deg)) translateY(0); }
        50%      { transform: rotate(calc(var(--r, 0deg) + 5deg)) translateY(-6px); }
    }

    /* ══════════════════════════════════════════════════════════════════
       STATS, deep ink band, giant ledger numerals
       ══════════════════════════════════════════════════════════════════ */
    .stats-bar { background: var(--ink-dk); color: var(--paper); padding: clamp(48px, 6vw, 72px) 0; position: relative; overflow: hidden; }
    .stats-bar::before {
        content: ''; position: absolute; inset: 0; opacity: .07; pointer-events: none;
        background-image: repeating-linear-gradient(to bottom, transparent 0 30px, #fff 30px 31px);
    }
    .stats-grid { position: relative; z-index: 2; max-width: 1180px; margin: 0 auto; padding: 0 24px; display: grid; grid-template-columns: repeat(4, 1fr); }
    .stat-it { padding: 6px 28px; border-left: 1px solid rgba(255,255,255,.14); }
    .stat-it:first-child { border-left: none; padding-left: 0; }
    .stat-n { font-family: var(--font-display); font-weight: 700; font-size: clamp(40px, 4.6vw, 60px); line-height: 1.05; letter-spacing: -.02em; }
    .stat-n em { font-style: normal; color: var(--marigold); }
    .stat-l { font-size: 12.5px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: rgba(255,255,255,.55); margin-top: 4px; }

    /* ══════════════════════════════════════════════════════════════════
       FEATURES, the index of everything, ledger entries 01–NN
       ══════════════════════════════════════════════════════════════════ */
    .feat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 clamp(36px, 5vw, 72px); }
    .feat-card {
        display: grid; grid-template-columns: auto 1fr; gap: 18px;
        padding: 26px 6px 26px 12px; border-top: 1px solid color-mix(in srgb, var(--section-text, var(--ink)) 14%, transparent);
        position: relative; transition: background .25s ease;
    }
    .feat-card::before {
        content: ''; position: absolute; left: 0; top: -1px; height: calc(100% + 1px); width: 3px;
        background: var(--marigold); transform: scaleY(0); transform-origin: top;
        transition: transform .3s cubic-bezier(.6,0,.3,1);
    }
    .feat-card:hover::before { transform: scaleY(1); }
    .feat-card:hover { background: color-mix(in srgb, var(--marigold) 6%, transparent); }
    .feat-no {
        font-family: var(--font-display); font-style: italic; font-weight: 600;
        font-size: 15px; color: var(--marigold); padding-top: 3px; min-width: 34px;
    }
    .feat-ico {
        position: absolute; right: 8px; top: 26px; width: 38px; height: 38px;
        display: grid; place-items: center; font-size: 17px; color: var(--section-primary, var(--ink));
        border: 1.5px solid color-mix(in srgb, var(--section-text, var(--ink)) 18%, transparent);
        border-radius: 4px; transform: rotate(-4deg); background: var(--section-surface, var(--white));
        transition: transform .3s ease, background .3s, color .3s;
    }
    .feat-card:hover .feat-ico { transform: rotate(3deg) scale(1.06); background: var(--ink); color: var(--paper); }
    .feat-ttl { font-family: var(--font-body); font-weight: 700; font-size: 18.5px; letter-spacing: -.01em; margin-bottom: 6px; padding-right: 54px; }
    .feat-desc { font-size: 15px; line-height: 1.65; color: var(--section-muted, var(--muted)); padding-right: 54px; }

    /* ── Full feature catalogue, tabbed tiles ─────────────────────────── */
    .fcat-head { text-align: center; margin-top: clamp(44px, 5vw, 64px); }
    .fcat-ttl { font-family: var(--font-display); font-weight: 800; font-size: clamp(21px, 2.2vw, 27px); color: var(--ink); letter-spacing: -.01em; }
    .fcat-sub { font-size: 14.5px; color: var(--muted); margin-top: 6px; }
    .ftab-bar { display: flex; flex-wrap: wrap; justify-content: center; gap: 9px; margin: 20px 0 26px; }
    .ftab {
        font-family: var(--font-body); font-weight: 700; font-size: 13.5px; color: var(--ink);
        background: var(--white); border: 1.5px solid color-mix(in srgb, var(--ink) 22%, transparent);
        border-radius: 999px; padding: 8px 16px; cursor: pointer;
        transition: background .15s ease, box-shadow .15s ease, transform .15s ease, border-color .15s ease;
    }
    .js-motion .ftab:hover { transform: translateY(-1px); border-color: var(--ink); }
    .ftab.on { background: var(--marigold-lt); border-color: var(--ink); box-shadow: 3px 3px 0 var(--marigold); }
    .ftab:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }
    .ftab-count { font-size: 11px; font-weight: 800; color: var(--muted); margin-left: 3px; }
    .ftab-panel[hidden] { display: none; }
    .ftile-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
    .ftile {
        position: relative; display: flex; gap: 12px; align-items: flex-start;
        background: var(--white);
        border: 1.5px dashed color-mix(in srgb, var(--ink) 20%, transparent);
        border-radius: 10px; padding: 14px 15px;
        transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease, background .16s ease;
    }
    .js-motion .ftile:hover {
        transform: translateY(-3px); border-style: solid; border-color: var(--ink);
        box-shadow: 4px 4px 0 var(--marigold); background: color-mix(in srgb, var(--marigold) 5%, var(--white));
    }
    .ftile-ico {
        width: 34px; height: 34px; border-radius: 8px; flex: 0 0 auto;
        display: grid; place-items: center; font-size: 15px;
        background: var(--marigold-lt); color: var(--ink);
    }
    .ftile-nm { font-weight: 700; font-size: 14px; color: var(--ink); line-height: 1.3; padding-right: 44px; }
    .ftile-ds { font-size: 12.5px; line-height: 1.55; color: var(--muted); margin-top: 2px; }
    .ftile-tag {
        position: absolute; top: 9px; right: 10px;
        font-size: 9.5px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase;
        color: var(--ink); background: var(--marigold-lt);
        border: 1px solid color-mix(in srgb, var(--ink) 22%, transparent);
        border-radius: 999px; padding: 2px 7px;
    }
    @media (max-width: 1023px) { .ftile-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 620px)  { .ftile-grid { grid-template-columns: 1fr; } }

    /* ══════════════════════════════════════════════════════════════════
       AI, night ink. Chalkboard after dark.
       ══════════════════════════════════════════════════════════════════ */
    .ai-sec {
        position: relative; overflow: hidden; color: #fff; padding: clamp(80px, 10vw, 120px) 0;
        background:
            radial-gradient(1100px 540px at 84% -10%, color-mix(in srgb, var(--marigold) 20%, transparent), transparent 62%),
            linear-gradient(168deg, var(--ink-dk) 0%, color-mix(in srgb, var(--ink) 78%, #0d1f16 22%) 58%, #122b1f 100%);
    }
    .ai-sec::before {
        content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .12; z-index: 1;
        background-image: repeating-linear-gradient(to bottom, transparent 0 34px, rgba(255,255,255,.5) 34px 34.8px);
    }
    .ai-sec .container { position: relative; z-index: 2; }
    .ai-eyebrow {
        display: inline-flex; align-items: center; gap: 9px; font-size: 12px; font-weight: 700;
        letter-spacing: .2em; text-transform: uppercase; color: var(--marigold-lt);
        border: 1.5px dashed rgba(255,255,255,.28); padding: 8px 16px; border-radius: 3px;
        transform: rotate(-1deg); background: rgba(255,255,255,.04);
    }
    .ai-eyebrow .dot { width: 8px; height: 8px; border-radius: 50%; background: #34d399; box-shadow: 0 0 0 0 rgba(52,211,153,.7); animation: aiPulse 2.4s ease-out infinite; }
    @keyframes aiPulse { 70% { box-shadow: 0 0 0 9px rgba(52,211,153,0); } 100% { box-shadow: 0 0 0 0 rgba(52,211,153,0); } }
    .ai-h2 {
        font-family: var(--font-display); font-size: clamp(30px, 4.2vw, 48px); font-weight: 900;
        letter-spacing: -.015em; line-height: 1.04; margin: 26px 0 16px; max-width: 17ch;
    }
    .ai-h2 em { font-style: italic; color: var(--marigold); font-weight: 700; }
    .ai-sub { font-size: 17px; line-height: 1.75; color: rgba(255,255,255,.66); max-width: 60ch; }
    .ai-top { display: grid; grid-template-columns: 1.02fr .98fr; gap: 48px; align-items: center; margin-top: 52px; }
    .ai-chat {
        position: relative; border-radius: 14px; padding: 22px;
        background: linear-gradient(180deg, rgba(255,255,255,.10), rgba(255,255,255,.035));
        border: 1px solid rgba(255,255,255,.16);
        box-shadow: 0 34px 90px -34px rgba(0,0,0,.65), inset 0 1px 0 rgba(255,255,255,.16);
    }
    .ai-chat-hd { display: flex; align-items: center; gap: 11px; padding-bottom: 14px; border-bottom: 1px dashed rgba(255,255,255,.18); margin-bottom: 16px; }
    .ai-ava { width: 38px; height: 38px; border-radius: 9px; background: var(--marigold); display: grid; place-items: center; font-size: 17px; color: var(--ink-dk); transform: rotate(-4deg); }
    .ai-chat-hd b { font-size: 14.5px; font-family: var(--font-body); }
    .ai-chat-hd small { font-size: 12px; color: #34d399; }
    .ai-bubble { max-width: 88%; padding: 12px 15px; border-radius: 12px; font-size: 14px; line-height: 1.55; margin-bottom: 12px; opacity: 0; transform: translateY(12px); }
    .ai-chat.vs-in .ai-bubble { animation: aiBubble .6s cubic-bezier(.16,1,.3,1) forwards; }
    html:not(.js-motion) .ai-bubble { opacity: 1; transform: none; }
    .ai-bubble.user { margin-left: auto; background: var(--marigold); color: #221603; font-weight: 600; border-bottom-right-radius: 4px; }
    .ai-bubble.bot { background: rgba(255,255,255,.10); border: 1px solid rgba(255,255,255,.10); border-bottom-left-radius: 4px; }
    .ai-chat.vs-in .b1 { animation-delay: .15s; } .ai-chat.vs-in .b2 { animation-delay: .75s; } .ai-chat.vs-in .b3 { animation-delay: 1.45s; }
    @keyframes aiBubble { to { opacity: 1; transform: none; } }
    .ai-risk { display: flex; align-items: center; gap: 10px; padding: 9px 11px; border-radius: 8px; background: rgba(255,255,255,.06); margin-top: 9px; font-size: 12.5px; }
    .ai-risk .pill { margin-left: auto; font-size: 10px; font-weight: 800; padding: 3px 9px; border-radius: 2px; border: 1.3px solid currentColor; transform: rotate(-2deg); }
    .pill.hi { color: #fca5a5; } .pill.md { color: #fcd34d; }
    .ai-cur { display: inline-block; width: 2px; height: 1em; background: #fff; margin-left: 3px; vertical-align: -2px; animation: aiBlink 1s steps(2) infinite; }
    @keyframes aiBlink { 50% { opacity: 0; } }
    .ai-right-ttl { font-family: var(--font-display); font-size: 26px; font-weight: 600; letter-spacing: -.01em; margin-bottom: 14px; }
    .ai-right-txt { color: rgba(255,255,255,.66); line-height: 1.8; }
    .ai-pts { list-style: none; display: grid; gap: 13px; margin-top: 20px; }
    .ai-pts li { display: flex; gap: 11px; align-items: flex-start; color: rgba(255,255,255,.82); font-size: 15px; line-height: 1.5; }
    .ai-pts i { color: var(--marigold); margin-top: 3px; }
    .ai-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-top: 60px; }
    .ai-card {
        position: relative; border-radius: 4px; padding: 24px 20px;
        background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.12);
        transition: transform .45s cubic-bezier(.16,1,.3,1), background .3s, border-color .3s;
    }
    .ai-card::before { content: ''; position: absolute; top: 0; left: 16px; right: 16px; height: 3px; background: var(--marigold); opacity: 0; transition: opacity .3s; }
    .js-motion .ai-card:hover { transform: translateY(-7px); background: rgba(255,255,255,.085); border-color: rgba(255,255,255,.24); }
    .ai-card:hover::before { opacity: 1; }
    .ai-card .ic { width: 40px; height: 40px; border-radius: 6px; display: grid; place-items: center; font-size: 18px; margin-bottom: 14px; border: 1.5px dashed rgba(255,255,255,.3); color: var(--marigold-lt); transform: rotate(-3deg); }
    .ai-card h4 { font-size: 15px; font-weight: 700; margin-bottom: 6px; }
    .ai-card p { font-size: 12.8px; line-height: 1.65; color: rgba(255,255,255,.6); }

    /* ══════════════════════════════════════════════════════════════════
       STEPS, dotted路 path with circled copybook numbers
       ══════════════════════════════════════════════════════════════════ */
    .steps-wrap { display: grid; grid-template-columns: repeat(3, 1fr); gap: clamp(28px, 4vw, 56px); position: relative; }
    .steps-wrap::before {
        content: ''; position: absolute; left: 4%; right: 4%; top: 31px; height: 0;
        border-top: 2.5px dashed color-mix(in srgb, var(--section-text, var(--ink)) 22%, transparent); z-index: 1;
    }
    .step-box { position: relative; z-index: 2; }
    .step-n {
        width: 64px; height: 64px; border-radius: 50%;
        display: grid; place-items: center;
        font-family: var(--font-display); font-style: italic; font-weight: 700; font-size: 26px;
        color: var(--ink); background: var(--section-surface, var(--white));
        border: 2px solid var(--ink); box-shadow: 4px 4px 0 var(--marigold);
        margin-bottom: 22px; transform: rotate(-3deg);
        transition: transform .3s ease, box-shadow .3s ease;
    }
    .step-box:hover .step-n { transform: rotate(2deg) scale(1.05); box-shadow: 6px 6px 0 var(--marigold); }
    .step-ttl { font-weight: 700; font-size: 19px; letter-spacing: -.01em; margin-bottom: 8px; color: var(--section-primary, var(--ink)); }
    .step-p { font-size: 15px; line-height: 1.7; color: var(--section-muted, var(--muted)); max-width: 34ch; }

    /* ══════════════════════════════════════════════════════════════════
       MODULES, twin ticket marquee
       ══════════════════════════════════════════════════════════════════ */
    /* contained to the same width as other sections, with edge fades */
    .mod-marquee { overflow: hidden; max-width: 1180px; margin: 8px auto 0; padding: 0 12px; -webkit-mask: linear-gradient(90deg, transparent, #000 7%, #000 93%, transparent); mask: linear-gradient(90deg, transparent, #000 7%, #000 93%, transparent); }
    .mod-track { display: flex; gap: 14px; width: max-content; padding: 10px 0; }
    .js-motion .mod-track.t1 { animation: marq 38s linear infinite; }
    .js-motion .mod-track.t2 { animation: marq 46s linear infinite reverse; }
    .mod-marquee:hover .mod-track { animation-play-state: paused; }
    @keyframes marq { to { transform: translateX(-50%); } }
    .mod-tile {
        display: inline-flex; align-items: center; gap: 11px; white-space: nowrap;
        padding: 13px 22px 13px 16px; background: var(--section-surface, var(--white));
        border: 1.5px solid color-mix(in srgb, var(--section-text, var(--ink)) 16%, transparent);
        border-radius: 4px; position: relative;
        font-weight: 700; font-size: 15px; color: var(--section-text, var(--text));
        transition: transform .25s ease, border-color .25s, box-shadow .25s;
    }
    .mod-tile::before {
        content: ''; width: 9px; height: 9px; border-radius: 50%;
        background: var(--section-bg, var(--paper));
        border: 1.5px solid color-mix(in srgb, var(--section-text, var(--ink)) 16%, transparent);
        position: absolute; left: -6px; top: 50%; transform: translateY(-50%);
    }
    .mod-tile:hover { transform: translateY(-3px) rotate(-.6deg); border-color: var(--marigold); box-shadow: 3px 3px 0 var(--marigold); }
    .mod-em { font-size: 18px; }

    /* ══════════════════════════════════════════════════════════════════
       PRICING, admission tickets with punched edges
       ══════════════════════════════════════════════════════════════════ */
    .price-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(248px, 1fr)); gap: clamp(16px, 2vw, 24px); max-width: 1180px; margin: clamp(36px, 5vw, 56px) auto 0; padding: 0 24px; }
    .price-card {
        position: relative; background: var(--section-surface, var(--white));
        border: 1.5px solid color-mix(in srgb, var(--ink) 18%, transparent);
        border-radius: 8px; padding: 32px 28px 28px;
        transition: transform .35s cubic-bezier(.16,1,.3,1), box-shadow .35s;
    }
    /* punched ticket holes on the left edge */
    .price-card::before {
        content: ''; position: absolute; left: -7px; top: 0; bottom: 0; width: 14px;
        background-image: radial-gradient(circle at 7px 10px, var(--section-bg, var(--paper)) 0 5.5px, transparent 6.5px);
        background-size: 14px 26px; background-repeat: repeat-y;
    }
    .js-motion .price-card:hover { transform: translateY(-8px); box-shadow: var(--lift); }
    .price-card.pop { border: 2px solid var(--ink); box-shadow: 8px 8px 0 var(--marigold); }
    .js-motion .price-card.pop:hover { box-shadow: 11px 11px 0 var(--marigold); }
    .pop-tag {
        position: absolute; top: -15px; right: 18px;
        font-size: 10.5px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase;
        background: var(--ink); color: var(--paper); padding: 6px 13px; border-radius: 2px;
        transform: rotate(2deg); box-shadow: 2px 2px 0 var(--marigold);
    }
    .price-nm { font-family: var(--font-display); font-weight: 700; font-size: 24px; letter-spacing: -.01em; color: var(--ink); }
    .price-desc { font-size: 13.5px; color: var(--muted); margin: 4px 0 18px; }
    .price-amt { font-family: var(--font-display); font-weight: 700; font-size: clamp(34px, 3vw, 44px); letter-spacing: -.02em; color: var(--ink); line-height: 1; }
    .price-amt span { font-family: var(--font-body); font-size: 14px; font-weight: 600; color: var(--muted); letter-spacing: 0; }
    /* the amount itself keeps the big display styling (only the suffix is small) */
    .price-amt span[data-amt] { font: inherit; color: inherit; letter-spacing: inherit; }
    /* longer totals (quarter/year) shrink a touch so they never wrap */
    .price-amt.cycle-total { font-size: clamp(29px, 2.5vw, 38px); }
    .price-divider { border: none; border-top: 1.5px dashed color-mix(in srgb, var(--ink) 22%, transparent); margin: 20px 0 16px; }
    .price-features { list-style: none; display: grid; gap: 9px; margin-bottom: 24px; }
    .price-features li { display: flex; gap: 9px; font-size: 14px; color: var(--text); align-items: flex-start; }
    .price-features i { color: var(--marigold); margin-top: 2px; }
    /* Billing-cycle switcher, segmented pill track with a raised white
       bubble on the active option (the bubble pops slightly out of the track) */
    .cycle-toggle-wrap { display: flex; justify-content: center; margin-top: 30px; }
    .cycle-toggle {
        display: inline-flex; align-items: center;
        background: color-mix(in srgb, #fff 68%, transparent);
        border: 1.5px solid color-mix(in srgb, var(--ink) 11%, transparent);
        border-radius: 999px; padding: 7px;
        box-shadow: 0 22px 44px -20px rgba(31, 42, 26, .22);
    }
    .cycle-btn {
        font-family: var(--font-body); font-weight: 700; font-size: 14.5px;
        color: var(--muted); background: transparent; border: 0; border-radius: 999px;
        padding: 12px 28px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
        transition: color .18s ease, background .2s ease, box-shadow .25s ease,
                    transform .28s cubic-bezier(.34, 1.45, .64, 1);
    }
    .cycle-btn:hover { color: var(--ink); }
    .cycle-btn.on {
        background: #fff; color: var(--ink); transform: scale(1.12);
        box-shadow: 0 14px 30px rgba(31, 42, 26, .16), 0 3px 9px rgba(31, 42, 26, .10);
    }
    .cycle-btn:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }
    .cycle-save { font-size: 11px; font-weight: 800; background: var(--marigold); color: var(--ink); border-radius: 999px; padding: 2px 8px; letter-spacing: .02em; }
    .price-billed { font-size: 12.5px; font-weight: 600; color: var(--muted); margin-top: 8px; min-height: 17px; }
    @media (max-width: 560px) {
        .cycle-btn { padding: 10px 16px; font-size: 13px; }
        .cycle-btn.on { transform: scale(1.06); }
    }
    .btn-price {
        display: block; text-align: center; padding: 13px; border-radius: 4px;
        font-weight: 700; font-size: 15px; text-decoration: none; transition: all .2s;
    }
    .bp-fill { background: var(--ink); color: var(--paper); box-shadow: 3px 3px 0 color-mix(in srgb, var(--ink) 24%, transparent); }
    .bp-fill:hover { background: var(--ink-dk); transform: translate(-1px,-1px); box-shadow: 5px 5px 0 color-mix(in srgb, var(--ink) 24%, transparent); }
    .bp-outline { border: 1.5px solid var(--ink); color: var(--ink); }
    .bp-outline:hover { background: var(--marigold-lt); }

    /* ══════════════════════════════════════════════════════════════════
       SPLIT SECTIONS (demo / register) + copybook forms
       ══════════════════════════════════════════════════════════════════ */
    .split-sec { padding: clamp(72px, 10vw, 118px) 0; position: relative; overflow: hidden; }
    .split-wrap { max-width: 1180px; margin: 0 auto; padding: 0 24px; display: grid; grid-template-columns: .92fr 1.08fr; gap: clamp(34px, 5vw, 70px); align-items: center; }
    .sp-label { font-size: 12px; font-weight: 700; letter-spacing: .22em; text-transform: uppercase; display: inline-flex; align-items: center; gap: 10px; }
    .sp-label::before { content: ''; width: 34px; height: 2px; background: var(--marigold); }
    .sp-title { font-family: var(--font-display); font-size: clamp(28px, 3.6vw, 42px); font-weight: 800; letter-spacing: -.015em; line-height: 1.06; margin: 14px 0 14px; }
    .sp-sub { font-size: 16.5px; line-height: 1.75; color: var(--section-muted, var(--muted)); max-width: 52ch; }
    .benefit-ul { list-style: none; display: grid; gap: 12px; margin: 24px 0; }
    .benefit-ul li { display: flex; gap: 11px; align-items: flex-start; font-size: 15.5px; font-weight: 600; }
    .benefit-ul i { color: var(--marigold); font-size: 16px; margin-top: 2px; }
    .testimonial {
        position: relative; margin-top: 30px; padding: 6px 0 6px 26px;
        border-left: 3px solid var(--marigold);
    }
    .test-q { position: absolute; left: 12px; top: -28px; font-family: var(--font-display); font-style: italic; font-size: 64px; color: var(--marigold); line-height: 1; }
    .test-txt { font-family: var(--font-display); font-style: italic; font-size: 18px; line-height: 1.6; color: var(--section-text, var(--text)); }
    .test-name { font-weight: 700; font-size: 14px; margin-top: 10px; }
    .test-role { font-size: 13px; color: var(--section-muted, var(--muted)); }
    .info-box {
        margin-top: 28px; border: 1.5px dashed color-mix(in srgb, var(--ink) 30%, transparent);
        border-radius: 6px; padding: 18px 20px; background: color-mix(in srgb, var(--marigold) 7%, transparent);
    }
    .info-box-title { font-weight: 700; font-size: 14.5px; margin-bottom: 8px; color: var(--ink); }
    .info-box ol { margin-left: 18px; font-size: 14px; display: grid; gap: 5px; color: var(--section-muted, var(--muted)); }

    /* the form, a page torn from the copybook */
    .form-card {
        position: relative; background: var(--white);
        border: 1.5px solid color-mix(in srgb, var(--ink) 18%, transparent);
        border-radius: 10px; padding: clamp(24px, 3vw, 38px);
        box-shadow: var(--lift);
        background-image: repeating-linear-gradient(to bottom, transparent 0 37px, color-mix(in srgb, var(--ink) 4.5%, transparent) 37px 38px);
    }
    .form-card::before {
        content: ''; position: absolute; top: -1.5px; left: 24px; right: 24px; height: 5px;
        background: var(--marigold); border-radius: 0 0 4px 4px;
    }
    .fc-title { font-family: var(--font-display); font-weight: 700; font-size: 26px; letter-spacing: -.01em; }
    .fc-sub { font-size: 14px; color: var(--muted); margin: 4px 0 20px; }
    .f-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
    .f-grp { margin-bottom: 14px; }
    .f-label { display: block; font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); margin-bottom: 6px; }
    .req { color: var(--margin-red); }
    .f-ctrl {
        width: 100%; font: inherit; font-size: 15px; color: var(--text);
        background: #fff; border: 1.5px solid color-mix(in srgb, var(--ink) 20%, transparent);
        border-radius: 4px; padding: 12px 13px; outline: none;
        transition: border-color .2s, box-shadow .2s;
    }
    .f-ctrl:focus { border-color: var(--ink); box-shadow: 3px 3px 0 var(--marigold-lt); }
    .f-ctrl.err { border-color: var(--margin-red); }
    .f-err { color: var(--margin-red); font-size: 12.5px; font-weight: 600; margin-top: 5px; }
    .f-note { font-size: 13px; color: var(--muted); margin-top: 12px; text-align: center; }
    .sec-divider {
        display: flex; align-items: center; gap: 12px;
        font-family: var(--font-display); font-style: italic; font-weight: 600; font-size: 15px;
        color: var(--ink); margin: 22px 0 14px;
    }
    .sec-divider::after { content: ''; flex: 1; border-top: 1.5px dashed color-mix(in srgb, var(--ink) 24%, transparent); }
    .pw-wrap { position: relative; }
    .pw-eye { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--muted); font-size: 16px; padding: 4px; }
    .sub-suf { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 13px; font-weight: 700; color: var(--muted); pointer-events: none; }
    .plan-radios { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px; }
    .plan-r-in { position: absolute; opacity: 0; pointer-events: none; }
    .plan-r-lbl {
        display: flex; flex-direction: column; gap: 3px; cursor: pointer;
        border: 1.5px solid color-mix(in srgb, var(--ink) 20%, transparent); border-radius: 4px;
        padding: 11px 13px; transition: all .2s; background: #fff;
    }
    .plan-r-in:checked + .plan-r-lbl { border-color: var(--ink); background: var(--marigold-lt); box-shadow: 3px 3px 0 var(--marigold); }
    .plan-r-in:focus-visible + .plan-r-lbl { outline: 2px solid var(--ink); outline-offset: 2px; }
    .plan-r-name { font-weight: 700; font-size: 14px; color: var(--ink); }
    .plan-r-price { font-size: 12px; font-weight: 600; color: var(--muted); }
    .alert-ok { display: flex; gap: 10px; align-items: flex-start; background: color-mix(in srgb, var(--ink) 8%, #fff); border: 1.5px solid var(--ink); color: var(--ink-dk); border-radius: 6px; padding: 14px 16px; margin-bottom: 18px; font-weight: 600; font-size: 14.5px; }
    .alert-err { background: #FDF1EF; border: 1.5px solid var(--margin-red); color: #8C3528; border-radius: 6px; padding: 14px 16px; margin-bottom: 18px; font-size: 14px; }

    /* ── Himalayan ridge divider ───────────────────────────────────────── */
    .ridge { display: block; width: 100%; height: 54px; margin-bottom: -1px; }

    /* ══════════════════════════════════════════════════════════════════
       MOTION, reveal engine hooks (same [data-rv] / .vs-in contract)
       ══════════════════════════════════════════════════════════════════ */
    .js-motion [data-rv] { opacity: 0; transform: translateY(26px); }
    .js-motion [data-rv="left"] { transform: translateX(-34px); }
    .js-motion [data-rv="right"] { transform: translateX(34px); }
    .js-motion [data-rv="scale"] { transform: translateY(18px) scale(.96); }
    .js-motion [data-rv].vs-in {
        opacity: 1; transform: none;
        transition: opacity .7s cubic-bezier(.16,1,.3,1), transform .7s cubic-bezier(.16,1,.3,1);
        transition-delay: calc(var(--rv-i, 0) * 90ms);
    }
    @media (prefers-reduced-motion: reduce) {
        .js-motion * { animation: none !important; transition: none !important; }
        .js-motion [data-rv] { opacity: 1 !important; transform: none !important; }
    }

    /* ══════════════════════════════════════════════════════════════════
       RESPONSIVE
       ══════════════════════════════════════════════════════════════════ */
    @media (max-width: 1024px) {
        .hero-wrap { grid-template-columns: 1fr; gap: 64px; }
        /* stacked layout: gradient panel becomes a bottom band behind the app mock */
        .hero-bg-r { width: 100%; top: auto; height: 46%; clip-path: polygon(0 18%, 100% 0, 100% 100%, 0 100%); }
        /* stacked layout: confine the travelling watermark to the top white half */
        .hero-watermark { width: 100%; bottom: 50%; }
        .hero-right { max-width: 620px; }
        .ai-top { grid-template-columns: 1fr; gap: 36px; }
        .ai-grid { grid-template-columns: 1fr 1fr; }
        .split-wrap { grid-template-columns: 1fr; gap: 44px; }
        .stats-grid { grid-template-columns: 1fr 1fr; gap: 28px 0; }
        .stat-it:nth-child(odd) { border-left: none; padding-left: 0; }
    }
    @media (max-width: 760px) {
        .feat-grid { grid-template-columns: 1fr; }
        .steps-wrap { grid-template-columns: 1fr; gap: 36px; padding-left: 30px; }
        .steps-wrap::before { left: 30px; right: auto; top: 4%; bottom: 10%; height: auto; width: 0; border-top: none; border-left: 2.5px dashed color-mix(in srgb, var(--section-text, var(--ink)) 22%, transparent); }
        .step-n { margin-left: -62px; }
        .step-box { padding-left: 14px; }
        .hero-wrap { padding-left: 38px; }
    }
    @media (max-width: 620px) {
        .f-row { grid-template-columns: 1fr; }
        .ai-grid { grid-template-columns: 1fr; }
        .float-note, .phone-mock, .phone-tag, .sticker { display: none; }
        .pinboard { transform: rotate(.6deg); }
        .dash-mock { grid-template-columns: 1fr; min-height: 0; }
        .dash-side { display: flex; gap: 4px; overflow-x: auto; padding: 12px; align-items: center; }
        .dash-side-logo { margin: 0 10px 0 0; white-space: nowrap; }
        .dm { white-space: nowrap; margin: 0; }
        .stats-grid { grid-template-columns: 1fr 1fr; }
        .stat-n { font-size: 36px; }
        .hero-ctas .btn-hero-p { width: 100%; }
    }

    /* ══════════════════════════════════════════════════════════════════
       MOBILE REFINEMENT, trim + tighten (phones only, desktop untouched)
       ══════════════════════════════════════════════════════════════════ */
    @media (max-width: 640px) {
        /* Vertical rhythm: sections were 72–118px tall, halve the whitespace */
        .section, .ai-sec, .split-sec { padding: 44px 0 !important; }
        .container { padding: 0 18px; }
        .sec-head { margin-bottom: 22px !important; }

        /* Calmer, phone-sized type scale */
        .hero-h1 { font-size: 33px !important; line-height: 1.16 !important; }
        .sec-title, .ai-h2 { font-size: 25px !important; line-height: 1.22 !important; }
        .sec-sub, .ai-sub, .hero-p, .ai-right-txt { font-size: 15px !important; line-height: 1.6 !important; }
        .sec-label, .ai-eyebrow { font-size: 11px !important; letter-spacing: .12em !important; }

        /* Trim the AI section: drop the decorative chat demo, keep the message */
        .ai-chat { display: none !important; }
        .ai-top { gap: 0 !important; }
        .ai-right-ttl { font-size: 20px !important; }
        .ai-pts li { font-size: 14px !important; margin-bottom: 8px !important; }

        /* Calmer capability cards */
        .ai-grid { gap: 12px !important; }
        .ai-card { padding: 16px !important; }
        .ai-card h4 { font-size: 15px !important; }
        .ai-card p { font-size: 13.5px !important; line-height: 1.55 !important; }

        /* Steps + split blocks breathe a little less */
        .steps-wrap { gap: 22px !important; }
        .step-ttl { font-size: 16px !important; }
        .step-p { font-size: 14px !important; }
        .split-wrap { gap: 28px !important; }

        /* Hero, stats & pricing, tighten the airy bits */
        .hero-badge { font-size: 11px !important; padding: 6px 12px !important; }
        .hero-p { max-width: 100% !important; }
        .stats-grid { padding: 0 18px !important; }
        .stat-n { font-size: 32px !important; }
        .price-grid { margin-top: 22px !important; padding: 0 18px !important; gap: 12px !important; }
    }
    @media (max-width: 400px) {
        .hero-h1 { font-size: 29px !important; }
        .sec-title, .ai-h2 { font-size: 22px !important; }
    }
    </style>

    <script>document.documentElement.classList.add('js-motion');</script>
    <noscript><style>[data-rv]{opacity:1 !important;transform:none !important}</style></noscript>
</head>
<body>

{{-- Scroll-drawn curvy background thread, weaves down the page, draws on scroll, retracts up --}}
<svg id="scrollThread" class="scroll-thread" preserveAspectRatio="none" aria-hidden="true">
    <path id="scrollThreadHalo" class="thread-halo" d="M0 0" />
    <path id="scrollThreadPath" class="thread-core" d="M0 0" />
    <g id="scrollThreadNodes"></g>
</svg>

@include('central.partials.landing-nav', ['navActive' => 'home'])

{{-- ══ HERO, the exercise-book page ═══════════════════════════════════ --}}
@if($hero)
<section class="hero paper-ruled grain landing-dynamic" style="{{ $sectionStyle($hero, ['background'=>$landingTheme['page_bg']]) }}">
    <div class="hero-bg-r" aria-hidden="true"></div>
    <div class="hero-watermark" aria-hidden="true"><span>शिक्षारा</span></div>
    <div class="hero-doodles" aria-hidden="true">
        <span class="doodle d-star">&#10035;</span>
        <span class="doodle d-ring"></span>
        <span class="doodle d-dot"></span>
        <span class="doodle d-chalk d-chalk-star">&#10035;</span>
        <span class="doodle d-chalk d-chalk-ring"></span>
        <span class="doodle d-chalk d-chalk-plus">+</span>
    </div>

    <div class="hero-wrap">
        {{-- Left, the headline written on the page --}}
        <div>
            <div class="hero-badge" data-rv>
                <i class="bi bi-patch-check-fill"></i>
                {{ $hero?->eyebrow ?? 'Trusted by Schools Across Nepal' }}
            </div>
            @php [$heroLine1, $heroLine2] = array_pad(explode('|', $hero?->title ?? 'Run Your School|The Smart Way', 2), 2, null); @endphp
            <h1 class="hero-h1" data-rv style="--rv-i:1">
                {{ $heroLine1 }}<br>
                <em>
                    {{ $heroLine2 }}
                    <svg class="ring" viewBox="0 0 320 90" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M14,48 C30,14 290,2 308,34 C322,62 240,86 130,84 C60,83 8,72 16,50" />
                    </svg>
                </em>
            </h1>
            <p class="hero-p" data-rv style="--rv-i:2">{{ $hero?->subtitle }}</p>
            <div class="hero-ctas" data-rv style="--rv-i:3">
                @foreach(collect($hero?->items ?? [])->take(2) as $item)
                    <a href="{{ $item['url'] ?? '#' }}" class="{{ ($item['style'] ?? 'primary') === 'primary' ? 'btn-hero-p' : 'btn-hero-s' }}">
                        @if(!empty($item['icon']))<i class="bi {{ $item['icon'] }}"></i>@endif {{ $item['label'] ?? '' }}
                        @if(($item['style'] ?? 'primary') !== 'primary')<i class="bi bi-arrow-right"></i>@endif
                    </a>
                @endforeach
            </div>
            <div class="trust-row" data-rv style="--rv-i:4">
                @foreach(collect($hero?->items ?? [])->slice(2) as $item)<div class="trust-item"><i class="bi bi-check-circle-fill"></i>{{ $item['label'] ?? '' }}</div>@endforeach
            </div>
        </div>

        {{-- Right, the app, taped to the page like a photograph --}}
        <div class="hero-right" data-rv="right" style="--rv-i:2">
            <div class="pinboard">
                <span class="tape tape-l" aria-hidden="true"></span>
                <span class="tape tape-r" aria-hidden="true"></span>

                {{-- school stickers stuck on the pinned app --}}
                <span class="sticker stk-cap" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></span>
                <span class="sticker stk-book" aria-hidden="true"><i class="bi bi-book-half"></i></span>
                <span class="sticker stk-pencil" aria-hidden="true"><i class="bi bi-pencil-fill"></i></span>

                <div class="dash-mock" aria-hidden="true">
                    <div class="dash-side">
                        <div class="dash-side-logo">✦ {{ $brandName }}</div>
                        <div class="dash-menu">
                            @foreach([['Dashboard',true],['Students',false],['Attendance',false],['Fees',false],['Exams',false],['Transport',false],['Hostel',false]] as [$lbl,$on])
                            <div class="dm {{ $on ? 'on' : '' }}"><div class="dm-dot"></div>{{ $lbl }}</div>
                            @endforeach
                        </div>
                    </div>
                    <div class="dash-body">
                        <div class="db-top">
                            <span class="db-ttl">Dashboard Overview</span>
                            <span class="db-date">आषाढ २७, २०८३</span>
                        </div>
                        <div class="db-cards">
                            <div class="db-card"><div class="db-card-n">482</div><div class="db-card-l">Students</div></div>
                            <div class="db-card"><div class="db-card-n">28</div><div class="db-card-l">Teachers</div></div>
                            <div class="db-card"><div class="db-card-n">94%</div><div class="db-card-l">Attendance</div></div>
                        </div>
                        <div class="db-tbl">
                            <div class="db-tbl-hd"><span>Student</span><span>Class</span><span>Fees</span></div>
                            @foreach([['Aarav Sharma','Grade 8','g'],['Priya Thapa','Grade 10','y'],['Bikash Rai','Grade 7','g'],['Sita Gurung','Grade 9','g']] as [$n,$c,$s])
                            <div class="db-row">
                                <span>{{ $n }}</span><span>{{ $c }}</span>
                                <span><span class="mk mk-{{ $s }}">{{ $s=='g'?'Paid':'Due' }}</span></span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="float-note note-a" aria-hidden="true">
                    <span class="fn-ic"><i class="bi bi-qr-code-scan"></i></span>
                    <span>QR attendance<br><b style="color:var(--ink)">marked in 2s</b></span>
                </div>
                <div class="float-note note-b" aria-hidden="true">
                    <span class="fn-ic"><i class="bi bi-chat-dots-fill"></i></span>
                    <span>Fee reminder SMS<br><b style="color:var(--ink)">sent to 38 parents</b></span>
                </div>

                {{-- The mobile app, website + app, side by side --}}
                <div class="phone-mock" aria-hidden="true">
                    <div class="phone-screen">
                        <div class="ph-head">
                            <div class="ph-notch"></div>
                            <div class="ph-ttl">✦ {{ $brandName }}</div>
                            <div class="ph-sub">Mobile App</div>
                        </div>
                        <div class="ph-body">
                            <div class="ph-card"><span class="ph-ic"><i class="bi bi-calendar2-check-fill"></i></span><div><b>Aarav, Present</b><span class="s">Attendance · today</span></div></div>
                            <div class="ph-card"><span class="ph-ic"><i class="bi bi-cash-coin"></i></span><div><b>Fees due · NPR 4,500</b><span class="s">Pay with Khalti</span></div></div>
                            <div class="ph-card"><span class="ph-ic"><i class="bi bi-megaphone-fill"></i></span><div><b>Sports Day notice</b><span class="s">2 min ago</span></div></div>
                        </div>
                        <div class="ph-bar"><i class="bi bi-house-door-fill on"></i><i class="bi bi-bell"></i><i class="bi bi-chat-dots"></i><i class="bi bi-person"></i></div>
                    </div>
                </div>
                <span class="phone-tag" aria-hidden="true">Web + App</span>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ══ STATS, the ink band ════════════════════════════════════════════ --}}
@if($stats)
<div class="stats-bar landing-dynamic" style="{{ $sectionStyle($stats, ['background'=>$landingTheme['primary_dark'],'text'=>'#FFFFFF','muted'=>'#C8D4CB','primary'=>'#FFFFFF']) }}">
    <div class="stats-grid">
        @foreach($stats?->items ?? [] as $item)
        @php $value = str_replace('{school_count}', (string) $schoolCount, $item['value'] ?? ''); @endphp
        <div class="stat-it"><div class="stat-n">{!! preg_replace('/(\+|\.9%|\/7)$/', '<em>$1</em>', e($value)) !!}</div><div class="stat-l">{{ $item['label'] ?? '' }}</div></div>
        @endforeach
    </div>
</div>
@endif

{{-- ══ FEATURES, the index of everything ══════════════════════════════ --}}
@if($features)
<section class="section landing-dynamic grain" id="features" style="{{ $sectionStyle($features) }}">
    <div class="container">
        <div class="sec-head">
            <div class="sec-label">{{ $features?->eyebrow }}</div>
            <h2 class="sec-title">{{ $features?->title }}</h2>
            <p class="sec-sub">{{ $features?->subtitle }}</p>
        </div>

        <div class="feat-grid">
            @foreach($features?->items ?? [] as $item)
            @php $ico = $item['icon'] ?? 'bi-stars'; @endphp
            <div class="feat-card">
                <div class="feat-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}.</div>
                <div>
                    <div class="feat-ttl">{{ $item['title'] ?? '' }}</div>
                    <div class="feat-desc">{{ $item['description'] ?? '' }}</div>
                </div>
                <div class="feat-ico"><i class="bi {{ $ico }}"></i></div>
            </div>
            @endforeach
        </div>

        @php
            // ── Every feature, grouped, tiles: [icon, name, one-liner, tag?] ──
            $catalogue = [
                ['label' => 'AI & Automation', 'items' => [
                    ['bi-robot', 'AI Copilot', 'Ask questions in plain language over live school data', 'Max'],
                    ['bi-megaphone-fill', 'AI Notices', 'Polished notices drafted in your school\'s tone'],
                    ['bi-chat-left-text-fill', 'AI SMS & Messages', 'Fee reminders and parent updates drafted in seconds'],
                    ['bi-pencil-square', 'AI Homework', 'Assignment drafts from topic and class level'],
                    ['bi-card-checklist', 'AI Report Remarks', 'Per-student remarks written from real performance'],
                    ['bi-globe2', 'AI Website Content', 'Draft pages and posts for your public site'],
                    ['bi-file-earmark-text', 'AI Leave Applications', 'Staff leave requests drafted and summarised'],
                    ['bi-activity', 'Attendance, Fee & Exam Insights', 'Daily AI analysis that spots patterns early'],
                    ['bi-shield-exclamation', 'AI Risk Analysis', 'Flags students who need attention before it grows', 'Max'],
                    ['bi-journal-bookmark-fill', 'AI Knowledge Base', 'Your school handbook, answerable by semantic search', 'Max'],
                    ['bi-lightning-charge-fill', 'Smart Triggers + AI Inbox', 'Birthday, exam & absence messages, approved by you'],
                    ['bi-cloud-arrow-up-fill', 'AI Import Hub', 'Bring old data in from any CSV, mapped by AI'],
                ]],
                ['label' => 'Academics & Exams', 'items' => [
                    ['bi-people-fill', 'Student Management', 'Complete records, categories, services & promotion'],
                    ['bi-qr-code-scan', 'Attendance + QR', 'Daily, group and QR check-in with full reports'],
                    ['bi-award-fill', 'Examinations & Report Cards', 'Schedules, marks, grade scales & marksheets'],
                    ['bi-clipboard2-check-fill', 'Homework & Assignments', 'Assign, collect and review submissions'],
                    ['bi-book-half', 'Course & Lesson Planning', 'Units, lesson plans and approval workflow'],
                    ['bi-camera-video-fill', 'Live Classes', 'Online classes linked to your timetable'],
                    ['bi-mortarboard-fill', 'Higher Education', 'Programs, semesters, batches, GPA & promotion'],
                    ['bi-patch-check-fill', 'Certificates', 'Generate and issue certificates in bulk'],
                    ['bi-person-badge-fill', 'ID Cards', 'Design and print student & staff cards'],
                    ['bi-calendar3', 'Academic Calendar (B.S.)', 'Bikram Sambat dates across the whole system'],
                ]],
                ['label' => 'Finance', 'items' => [
                    ['bi-cash-coin', 'Student Fees & Invoicing', 'Fee structure matrix → invoices → receipts'],
                    ['bi-wallet2', 'Online Payments', 'Khalti & Stripe with automatic reconciliation'],
                    ['bi-percent', 'Discounts & Scholarships', 'Sibling, staff-ward and custom concessions'],
                    ['bi-bank', 'Office Accounting', 'Vouchers, general ledger, cash & bank position'],
                    ['bi-bar-chart-line-fill', 'Financial Reports', 'Day book, outstanding, statements and more'],
                    ['bi-cash-stack', 'Staff Payroll', 'Runs, payslips and one-click ledger posting'],
                    ['bi-graph-up-arrow', 'Fee Defaulter Prediction', 'AI flags likely late payers early'],
                ]],
                ['label' => 'Staff & Timetable', 'items' => [
                    ['bi-person-vcard', 'HR & Staff Records', 'Departments, designations, documents & access roles'],
                    ['bi-calendar2-week', 'Smart Timetable', 'Period templates, rooms and fast day building'],
                    ['bi-exclamation-diamond-fill', 'Conflict Detection', 'Teacher & room clashes blocked before saving'],
                    ['bi-arrow-left-right', 'Substitutions & Exchanges', 'Find genuinely free teachers instantly'],
                    ['bi-speedometer2', 'Workload Balancing', 'See and even out every teacher\'s load'],
                    ['bi-briefcase-fill', 'Staff Contracts', 'Contract terms tied into scheduling & pay'],
                    ['bi-calendar-minus', 'Staff Leave', 'Categories, applications and approvals'],
                ]],
                ['label' => 'Modules', 'items' => [
                    ['bi-trophy-fill', 'Quiz Competitions', 'Practice, contests, leaderboards & anti-cheat', 'Add-on'],
                    ['bi-book-fill', 'Library', 'Catalogue, issue/return, renewals & fines'],
                    ['bi-bus-front-fill', 'Transport', 'Buses, routes, stops, allotment & bus fees'],
                    ['bi-house-fill', 'Hostel', 'Rooms, allotment, gate passes & violations', 'Add-on'],
                    ['bi-heart-pulse-fill', 'Health & Clinic', 'Visits, health records & vaccinations', 'Add-on'],
                    ['bi-box-seam', 'Inventory', 'Stores, purchases, issues, sales & stock', 'Add-on'],
                    ['bi-person-workspace', 'Reception', 'Enquiries, visitors, calls, postal & complaints'],
                ]],
                ['label' => 'Communication & Platform', 'items' => [
                    ['bi-pin-angle-fill', 'Notice Board', 'Targeted notices for staff, students & parents'],
                    ['bi-send-fill', 'Bulk SMS & Email', 'Campaigns to a class or the whole school', 'Max'],
                    ['bi-chat-dots-fill', 'Chat & Messages', 'Built-in messaging for staff and families'],
                    ['bi-whatsapp', 'WhatsApp Bot', 'Answer parents right inside WhatsApp', 'Max'],
                    ['bi-bell-fill', 'Notifications Center', 'App, push, email & SMS, each user chooses'],
                    ['bi-phone-fill', 'Parent & Student Portal', 'Self-service portals with mobile-ready APIs'],
                    ['bi-window-sidebar', 'School Website (CMS)', 'Public site with pages, news, events & galleries'],
                    ['bi-link-45deg', 'Custom Domain', 'Run Shikshara on your own domain', 'Max'],
                    ['bi-clipboard-data', 'Reports Center', 'Operational reports across every module'],
                ]],
            ];
            $catCount = collect($catalogue)->sum(fn ($t) => count($t['items']));
        @endphp

        {{-- Full catalogue, every feature, browsable by area --}}
        <div class="fcat-head">
            <div class="fcat-ttl">Everything inside {{ $brandName }}</div>
            <div class="fcat-sub">{{ $catCount }}+ features across {{ count($catalogue) }} areas. Pick a category to explore.</div>
        </div>
        <div class="ftab-bar" role="tablist" aria-label="Feature categories">
            @foreach($catalogue as $ci => $cat)
            <button type="button" class="ftab {{ $ci === 0 ? 'on' : '' }}" data-ftab="{{ $ci }}"
                    role="tab" aria-selected="{{ $ci === 0 ? 'true' : 'false' }}">
                {{ $cat['label'] }} <span class="ftab-count">{{ count($cat['items']) }}</span>
            </button>
            @endforeach
        </div>
        @foreach($catalogue as $ci => $cat)
        <div class="ftab-panel" data-fpanel="{{ $ci }}" role="tabpanel" @if($ci !== 0) hidden @endif>
            <div class="ftile-grid">
                @foreach($cat['items'] as $tile)
                <div class="ftile">
                    @if(!empty($tile[3]))<span class="ftile-tag">{{ $tile[3] }}</span>@endif
                    <div class="ftile-ico"><i class="bi {{ $tile[0] }}"></i></div>
                    <div>
                        <div class="ftile-nm">{{ $tile[1] }}</div>
                        <div class="ftile-ds">{{ $tile[2] }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endforeach

        <div style="text-align:center;margin-top:clamp(28px,3.4vw,40px)">
            <a href="{{ route('landing.features') }}"
               style="display:inline-flex;align-items:center;gap:9px;font-weight:800;font-size:15px;color:var(--paper);background:var(--ink);border-radius:999px;padding:13px 26px;text-decoration:none">
                Explore every feature in detail <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</section>
@endif

{{-- ══ AI, night ink ══════════════════════════════════════════════════ --}}
@if($ai)
@php
    $aiTitle = $ai?->title ?: 'AI in |every corner| of your school.';
    $aiParts = explode('|', $aiTitle);
    $aiSet = $ai?->settings ?? [];
    $aiPoints = $aiSet['points'] ?? ['Trained on your own policies & documents','Answers in seconds, in Nepali or English','Drafts notices, SMS and report remarks for you'];
    $aiCards = $ai?->items ?: [];
@endphp
<section class="ai-sec" id="ai">
    <div class="container">
        <span class="ai-eyebrow" data-rv><span class="dot"></span>{{ $ai?->eyebrow ?: 'Built-in AI · Your unfair advantage' }}</span>
        <h2 class="ai-h2" data-rv style="--rv-i:1">@if(count($aiParts) >= 3){{ $aiParts[0] }}<em>{{ $aiParts[1] }}</em>{{ $aiParts[2] }}@else{{ $aiTitle }}@endif</h2>
        <p class="ai-sub" data-rv style="--rv-i:2">{{ $ai?->subtitle ?: 'Most school software just stores your data. '.$brandName.' works with it, drafting messages, writing report remarks, spotting risks, and answering questions across the entire platform.' }}</p>

        <div class="ai-top">
            <div class="ai-chat" data-rv="left">
                <div class="ai-chat-hd">
                    <div class="ai-ava"><i class="bi bi-stars"></i></div>
                    <div><b>{{ $brandName }} Copilot</b><br><small>● online</small></div>
                </div>
                <div class="ai-bubble user b1">{{ $aiSet['chat_question'] ?? 'Which students are at risk of dropping out this term?' }}</div>
                <div class="ai-bubble bot b2">Three students are showing warning signs this month:
                    <div class="ai-risk"><i class="bi bi-person-fill"></i> Aarav Sharma, attendance 61%, fees overdue <span class="pill hi">High</span></div>
                    <div class="ai-risk"><i class="bi bi-person-fill"></i> Sneha Karki, marks down 23% this exam <span class="pill md">Watch</span></div>
                </div>
                <div class="ai-bubble bot b3">Want me to draft a counsellor note to their parents?<span class="ai-cur"></span></div>
            </div>

            <div data-rv="right">
                <h3 class="ai-right-ttl">{{ $aiSet['right_title'] ?? 'Ask in plain language. Act in one click.' }}</h3>
                <p class="ai-right-txt">{{ $aiSet['right_text'] ?? "The Copilot understands your school's data across attendance, fees, exams and staff, and turns a question into an answer plus a ready-to-send action. No reports to dig through." }}</p>
                <ul class="ai-pts">
                    @foreach($aiPoints as $pt)<li><i class="bi bi-check-circle-fill"></i> {{ $pt }}</li>@endforeach
                </ul>
            </div>
        </div>

        <div class="ai-grid">
            @forelse($aiCards as $i => $card)
                <div class="ai-card" data-rv="scale" style="--rv-i:{{ $i % 4 }}">
                    <div class="ic"><i class="bi {{ $card['icon'] ?? 'bi-stars' }}"></i></div>
                    <h4>{!! $card['title'] ?? '' !!}</h4>
                    <p>{{ $card['description'] ?? '' }}</p>
                </div>
            @empty
                <p style="color:rgba(255,255,255,.5)">Add AI capability cards in the CMS (Items).</p>
            @endforelse
        </div>
    </div>
</section>
@endif

{{-- ══ HOW IT WORKS, the dotted path ══════════════════════════════════ --}}
@if($steps)
<section class="section landing-dynamic paper-ruled grain" id="how-it-works" style="{{ $sectionStyle($steps, ['background'=>$landingTheme['page_bg']]) }}">
    <div class="container">
        <div class="sec-head">
            <div class="sec-label">{{ $steps?->eyebrow }}</div>
            <h2 class="sec-title">{{ $steps?->title }}</h2>
            <p class="sec-sub">{{ $steps?->subtitle }}</p>
        </div>

        <div class="steps-wrap">
            @foreach($steps?->items ?? [] as $item)
            @php $n=$item['number'] ?? $loop->iteration; $t=$item['title'] ?? ''; $d=$item['description'] ?? ''; @endphp
            <div class="step-box">
                <div class="step-n">{{ $n }}</div>
                <div class="step-ttl">{{ $t }}</div>
                <div class="step-p">{{ $d }}</div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ══ MODULES, twin ticket marquee ═══════════════════════════════════ --}}
@if($modules)
@php
    $moduleItems = collect($modules?->items ?? []);
    $modRowA = $moduleItems->values()->filter(fn ($m, $i) => $i % 2 === 0)->values();
    $modRowB = $moduleItems->values()->filter(fn ($m, $i) => $i % 2 === 1)->values();
    if ($modRowB->isEmpty()) { $modRowB = $modRowA; }
@endphp
<section class="section landing-dynamic" id="modules" style="{{ $sectionStyle($modules) }}">
    <div class="container">
        <div class="sec-head">
            <div class="sec-label">{{ $modules?->eyebrow }}</div>
            <h2 class="sec-title">{{ $modules?->title }}</h2>
            <p class="sec-sub">{{ $modules?->subtitle }}</p>
        </div>
    </div>
    <div class="mod-marquee">
        <div class="mod-track t1">
            @foreach([0,1] as $dup)
                @foreach($modRowA as $item)
                <div class="mod-tile" @if($dup) aria-hidden="true" @endif><span class="mod-em">{{ $item['emoji'] ?? '•' }}</span><span class="mod-nm">{{ $item['title'] ?? '' }}</span></div>
                @endforeach
            @endforeach
        </div>
    </div>
    <div class="mod-marquee">
        <div class="mod-track t2">
            @foreach([0,1] as $dup)
                @foreach($modRowB as $item)
                <div class="mod-tile" @if($dup) aria-hidden="true" @endif><span class="mod-em">{{ $item['emoji'] ?? '•' }}</span><span class="mod-nm">{{ $item['title'] ?? '' }}</span></div>
                @endforeach
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ══ PRICING, admission tickets ═════════════════════════════════════ --}}
@if($pricing)
@php
    $selectedPlanIds = collect($pricing?->settings['plan_ids'] ?? [])->map(fn ($id) => (int) $id)->all();
    $pricingPlans = empty($selectedPlanIds)
        ? $plans
        : $plans->filter(fn ($plan) => in_array($plan->id, $selectedPlanIds, true))->values();
    if ($pricingPlans->isEmpty()) { $pricingPlans = $plans; }
    $showPlanPrices = array_key_exists('show_prices', $pricing?->settings ?? [])
        ? (bool) $pricing?->settings['show_prices']
        : true;
    $recommendedId = $pricingPlans->firstWhere('is_recommended', true)?->id;

    // Billing cycles (Monthly / Quarterly / Yearly), BillingCycles::enabled()
    // is the single source of truth shared with /plans and subscription billing.
    $billingCycles = \App\Support\BillingCycles::enabled();
    $showCycleToggle = $showPlanPrices && count($billingCycles) > 1;
@endphp
<section class="section landing-dynamic paper-ruled grain" id="pricing" style="{{ $sectionStyle($pricing, ['background'=>$landingTheme['page_bg']]) }}">
    <div class="container">
        <div class="sec-head">
            <div class="sec-label">{{ $pricing?->eyebrow }}</div>
            <h2 class="sec-title">{{ $pricing?->title }}</h2>
            <p class="sec-sub">{{ $pricing?->subtitle }}</p>
        </div>

        @if($showCycleToggle)
        <div class="cycle-toggle-wrap">
            <div class="cycle-toggle" role="group" aria-label="Billing period">
                @foreach($billingCycles as $cKey => $cycle)
                <button type="button" class="cycle-btn {{ $loop->first ? 'on' : '' }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        data-cycle="{{ $cKey }}" data-months="{{ $cycle['months'] }}" data-discount="{{ $cycle['discount'] }}">
                    {{ $cycle['label'] }}@if($cycle['discount'] > 0) <span class="cycle-save">Save {{ rtrim(rtrim(number_format($cycle['discount'], 1), '0'), '.') }}%</span>@endif
                </button>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    <div class="price-grid">
        @foreach($pricingPlans as $i => $plan)
        @php
            $pop = $recommendedId ? $plan->id === $recommendedId : $i === 1;
            $currency = $plan->currency ?: 'NPR';
            $interval = $plan->interval ? '/' . ($plan->interval === 'month' ? 'mo' : $plan->interval) : '';
        @endphp
        <div class="price-card {{ $pop ? 'pop' : '' }}">
            @if($pop)<div class="pop-tag">Most Popular</div>@endif
            <div class="price-nm">{{ $plan->name }}</div>
            <div class="price-desc">{{ $plan->description ?? 'Perfect for growing schools' }}</div>
            @if($showPlanPrices)
                @if($showCycleToggle)
                    <div class="price-amt js-cycle-price" data-base="{{ (float) $plan->price }}" data-currency="{{ $currency }}">{{ $currency }} <span data-amt>{{ number_format((float) $plan->price) }}</span><span data-suffix>/mo</span></div>
                    <div class="price-billed" data-billed>&nbsp;</div>
                @else
                    <div class="price-amt">{{ $currency }} {{ number_format((float) $plan->price) }}<span>{{ $interval }}</span></div>
                @endif
            @else
                <div class="price-amt" style="font-size:30px">Contact us</div>
            @endif
            <hr class="price-divider">
            <ul class="price-features">
                @foreach(array_slice($plan->features ?? [], 0, 8) as $feat)
                <li><i class="bi bi-check-circle-fill"></i>{{ ucwords(str_replace(['_','-'],' ', $feat)) }}</li>
                @endforeach
            </ul>
            <a href="{{ $showPlanPrices ? '#register' : '#demo' }}" class="btn-price {{ $pop ? 'bp-fill' : 'bp-outline' }}">
                {{ $showPlanPrices ? 'Get Started' : 'Request Pricing' }}
            </a>
        </div>
        @endforeach
    </div>
    <div class="container" style="text-align:center;margin-top:26px">
        <a href="{{ route('landing.plans') }}" class="js-compare-plans" style="font-weight:800;font-size:14.5px;color:var(--ink);text-decoration:underline;text-underline-offset:4px">
            Compare every plan feature in detail <i class="bi bi-arrow-right"></i>
        </a>
    </div>
</section>
@endif

{{-- ══ DEMO ════════════════════════════════════════════════════════════ --}}
@if($demo)
<section class="split-sec landing-dynamic grain" id="demo" style="{{ $sectionStyle($demo) }}">
    <div class="split-wrap">

        {{-- Left --}}
        <div data-rv="left">
            @php [$demoLine1,$demoLine2]=array_pad(explode('|',$demo?->title ?? 'See Shikshara|in Action',2),2,null); @endphp
            <div class="sp-label">{{ $demo?->eyebrow }}</div>
            <h2 class="sp-title">{{ $demoLine1 }}<br>{{ $demoLine2 }}</h2>
            <p class="sp-sub">{{ $demo?->subtitle }}</p>

            <ul class="benefit-ul">
@foreach($demo?->items ?? [] as $item)<li><i class="bi bi-check-circle-fill"></i>{{ $item['label'] ?? '' }}</li>@endforeach
            </ul>

            @if(!empty($demo?->settings['quote']))
            <div class="testimonial">
                <div class="test-q">“</div>
                <div class="test-txt">{{ $demo?->settings['quote'] ?? '' }}</div>
                <div class="test-name">{{ $demo?->settings['quote_author'] ?? '' }}</div>
                <div class="test-role">{{ $demo?->settings['quote_role'] ?? '' }}</div>
            </div>
            @endif
        </div>

        {{-- Right, Demo Form --}}
        <div data-rv="right">
            @if(session('demo_success'))
            <div class="alert-ok">
                <i class="bi bi-check-circle-fill" style="font-size:18px;flex-shrink:0;"></i>
                <span>{{ session('demo_success') }}</span>
            </div>
            @endif

            <div class="form-card">
                <div class="fc-title">Book a Free Demo</div>
                <div class="fc-sub">Fill in your details, we'll get back to you within 24 hours.</div>

                @if($errors->any() && old('_form') === 'demo')
                <div class="alert-err">
                    <strong>Please fix:</strong>
                    <ul style="margin:5px 0 0 16px;font-size:13px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
                @endif

                <form action="{{ route('central.demo.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="_form" value="demo">
                    <div class="f-row">
                        <div>
                            <label class="f-label">Full Name <span class="req">*</span></label>
                            <input type="text" name="name" class="f-ctrl" value="{{ old('name') }}" placeholder="Your full name" required>
                        </div>
                        <div>
                            <label class="f-label">Email <span class="req">*</span></label>
                            <input type="email" name="email" class="f-ctrl" value="{{ old('email') }}" placeholder="your@email.com" required>
                        </div>
                    </div>
                    <div class="f-row">
                        <div>
                            <label class="f-label">School Name <span class="req">*</span></label>
                            <input type="text" name="school_name" class="f-ctrl" value="{{ old('school_name') }}" placeholder="Your school" required>
                        </div>
                        <div>
                            <label class="f-label">Phone Number <span class="req">*</span></label>
                            <input type="text" name="phone" class="f-ctrl" value="{{ old('phone') }}" placeholder="+977 98XXXXXXXX" required>
                        </div>
                    </div>
                    <div class="f-grp">
                        <label class="f-label">Your Role at School</label>
                        <select name="role" class="f-ctrl">
                            <option value="">Select your position</option>
                            <option {{ old('role')=='Principal / Head Teacher'?'selected':'' }}>Principal / Head Teacher</option>
                            <option {{ old('role')=='School Owner / Management'?'selected':'' }}>School Owner / Management</option>
                            <option {{ old('role')=='IT Administrator'?'selected':'' }}>IT Administrator</option>
                            <option {{ old('role')=='Accountant'?'selected':'' }}>Accountant</option>
                            <option {{ old('role')=='Other'?'selected':'' }}>Other</option>
                        </select>
                    </div>
                    <div class="f-grp">
                        <label class="f-label">Message (optional)</label>
                        <textarea name="message" class="f-ctrl" rows="3" placeholder="Tell us about your school and what you'd like to see...">{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="btn-submit" style="width:100%">
                        <i class="bi bi-calendar-check"></i> Request My Free Demo
                    </button>
                    <p class="f-note">We typically respond within a few hours on business days.</p>
                </form>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ══ REGISTER ════════════════════════════════════════════════════════ --}}
@if($register)
<section class="split-sec landing-dynamic paper-ruled grain" id="register" style="{{ $sectionStyle($register, ['background'=>$landingTheme['page_bg']]) }}">
    <div class="split-wrap" style="align-items:start;">

        {{-- Left --}}
        <div style="padding-top:4px;" data-rv="left">
            @php [$regLine1,$regLine2]=array_pad(explode('|',$register?->title ?? 'Register Your|School Today',2),2,null); @endphp
            <div class="sp-label">{{ $register?->eyebrow }}</div>
            <h2 class="sp-title">{{ $regLine1 }}<br>{{ $regLine2 }}</h2>
            <p class="sp-sub">{{ $register?->subtitle }}</p>

            <ul class="benefit-ul">
@foreach($register?->items ?? [] as $item)<li><i class="bi bi-check-circle-fill"></i><div>{{ $item['label'] ?? '' }}</div></li>@endforeach
            </ul>

            <div class="info-box">
                <div class="info-box-title"><i class="bi bi-info-circle-fill me-1"></i>What happens after you register?</div>
                <ol>
@foreach($register?->settings['next_steps'] ?? [] as $step)<li>{{ $step }}</li>@endforeach
                </ol>
            </div>
        </div>

        {{-- Right, Registration Form --}}
        <div data-rv="right">
            @if(session('reg_success'))
            <div class="alert-ok">
                <i class="bi bi-check-circle-fill" style="font-size:18px;flex-shrink:0;margin-top:2px;"></i>
                <span>{{ session('reg_success') }}</span>
            </div>
            @endif

            <div class="form-card">
                <div class="fc-title">School Registration</div>
                <div class="fc-sub">Fields marked <span class="req">*</span> are required.</div>

                @if($errors->any() && old('_form') !== 'demo')
                <div class="alert-err">
                    <strong>Please fix the following:</strong>
                    <ul style="margin:5px 0 0 16px;font-size:13px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
                @endif

                <form action="{{ route('central.register.store') }}" method="POST" novalidate>
                    @csrf
                    <input type="hidden" name="_form" value="register">

                    {{-- School Info --}}
                    <div class="sec-divider">School Information</div>
                    <div class="f-row">
                        <div>
                            <label class="f-label">School Name <span class="req">*</span></label>
                            <input type="text" name="school_name" id="schoolName"
                                class="f-ctrl {{ $errors->has('school_name') ? 'err' : '' }}"
                                value="{{ old('school_name') }}" placeholder="e.g. Shree Secondary School"
                                required oninput="slugify(this.value)">
                            @error('school_name')<div class="f-err">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="f-label">Requested Subdomain <span class="req">*</span></label>
                            <div class="pw-wrap">
                                <input type="text" name="subdomain" id="subDomain"
                                    class="f-ctrl {{ $errors->has('subdomain') ? 'err' : '' }}"
                                    value="{{ old('subdomain') }}" placeholder="yourschool"
                                    style="padding-right:115px;" required
                                    oninput="this.value=this.value.toLowerCase().replace(/[^a-z0-9-]/g,'');this.dataset.manual=1">
                                <span class="sub-suf">.{{ $centralDomain }}</span>
                            </div>
                            @error('subdomain')<div class="f-err">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="f-row">
                        <div>
                            <label class="f-label">School Type <span class="req">*</span></label>
                            <select name="school_type" class="f-ctrl" required>
                                <option value="">Select type</option>
                                @foreach(['primary'=>'Primary School','secondary'=>'Secondary School','higher_secondary'=>'Higher Secondary / +2','university'=>'University / College','other'=>'Other'] as $v=>$l)
                                <option value="{{ $v }}" {{ old('school_type')===$v ? 'selected':'' }}>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="f-label">Estimated Students</label>
                            <select name="student_count_range" class="f-ctrl">
                                <option value="">Select range</option>
                                @foreach(['1-100'=>'1 – 100','101-300'=>'101 – 300','301-600'=>'301 – 600','601-1000'=>'601 – 1,000','1000+'=>'1,000+'] as $v=>$l)
                                <option value="{{ $v }}" {{ old('student_count_range')===$v ? 'selected':'' }}>{{ $l }} students</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="f-grp">
                        <label class="f-label">School Address</label>
                        <input type="text" name="address" class="f-ctrl" value="{{ old('address') }}" placeholder="District, Municipality, Province">
                    </div>

                    {{-- Admin Info --}}
                    <div class="sec-divider" style="margin-top:6px;">Administrator Account</div>
                    <div class="f-row">
                        <div>
                            <label class="f-label">Admin Full Name <span class="req">*</span></label>
                            <input type="text" name="admin_name" class="f-ctrl {{ $errors->has('admin_name') ? 'err':'' }}"
                                value="{{ old('admin_name') }}" placeholder="Your full name" required>
                            @error('admin_name')<div class="f-err">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="f-label">Admin Email <span class="req">*</span></label>
                            <input type="email" name="admin_email" class="f-ctrl {{ $errors->has('admin_email') ? 'err':'' }}"
                                value="{{ old('admin_email') }}" placeholder="admin@school.edu.np" required>
                            @error('admin_email')<div class="f-err">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="f-grp">
                        <label class="f-label">Phone Number <span class="req">*</span></label>
                        <input type="text" name="admin_phone" class="f-ctrl {{ $errors->has('admin_phone') ? 'err':'' }}"
                            value="{{ old('admin_phone') }}" placeholder="+977 98XXXXXXXX" required>
                        @error('admin_phone')<div class="f-err">{{ $message }}</div>@enderror
                    </div>

                    {{-- Plan --}}
                    <div class="sec-divider" style="margin-top:6px;">Choose Your Plan</div>
                    @if($plans->count())
                    <div class="plan-radios" style="margin-bottom:12px;">
                        @foreach($plans as $idx => $plan)
                        <div style="position:relative;">
                            <input type="radio" name="plan_slug" value="{{ $plan->slug }}"
                                id="pl_{{ $plan->slug }}" class="plan-r-in"
                                {{ old('plan_slug', $idx===0 ? $plan->slug : '') === $plan->slug ? 'checked':'' }} required>
                            <label for="pl_{{ $plan->slug }}" class="plan-r-lbl">
                                <span class="plan-r-name">{{ $plan->name }}</span>
                                <span class="plan-r-price">NPR {{ number_format($plan->price) }}/mo</span>
                            </label>
                        </div>
                        @endforeach
                    </div>
                    @error('plan_slug')<div class="f-err" style="margin-bottom:10px;">{{ $message }}</div>@enderror
                    @endif
                    {{-- Preferred billing period, synced from the pricing section's cycle switcher --}}
                    <input type="hidden" name="billing_cycle" value="{{ old('billing_cycle', 'monthly') }}" id="regBillingCycle">

                    {{-- Password --}}
                    <div class="sec-divider" style="margin-top:6px;">Set Your Password</div>
                    <div class="f-row">
                        <div>
                            <label class="f-label">Password <span class="req">*</span></label>
                            <div class="pw-wrap">
                                <input type="password" name="password" id="pw1"
                                    class="f-ctrl {{ $errors->has('password') ? 'err':'' }}"
                                    placeholder="Minimum 8 characters" required style="padding-right:40px;">
                                <button type="button" class="pw-eye" onclick="togglePw('pw1','eye1')">
                                    <i class="bi bi-eye" id="eye1"></i>
                                </button>
                            </div>
                            @error('password')<div class="f-err">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="f-label">Confirm Password <span class="req">*</span></label>
                            <div class="pw-wrap">
                                <input type="password" name="password_confirmation" id="pw2"
                                    class="f-ctrl" placeholder="Repeat password" required style="padding-right:40px;">
                                <button type="button" class="pw-eye" onclick="togglePw('pw2','eye2')">
                                    <i class="bi bi-eye" id="eye2"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="f-grp">
                        <label class="f-label">Additional Notes (optional)</label>
                        <textarea name="notes" class="f-ctrl" rows="2" placeholder="Any special requirements or questions...">{{ old('notes') }}</textarea>
                    </div>

                    <div class="f-grp" style="display:flex;align-items:flex-start;gap:10px;">
                        <input type="checkbox" name="agree_terms" id="agree_terms" value="1"
                               {{ old('agree_terms') ? 'checked' : '' }} required
                               style="margin-top:4px;width:16px;height:16px;flex-shrink:0;accent-color:var(--ink);">
                        <label for="agree_terms" style="font-size:13px;line-height:1.5;cursor:pointer;">
                            I have read and agree to the
                            <a href="{{ route('landing.terms') }}" target="_blank" style="color:var(--ink);font-weight:700;">Terms of Service</a> and
                            <a href="{{ route('landing.privacy') }}" target="_blank" style="color:var(--ink);font-weight:700;">Privacy Policy</a>,
                            and I am authorised to register this school. <span class="req">*</span>
                        </label>
                    </div>
                    @error('agree_terms')<div class="f-err">{{ $message }}</div>@enderror

                    <button type="submit" class="btn-submit" style="width:100%;margin-top:14px;">
                        <i class="bi bi-send-fill"></i> Submit Registration Request
                    </button>
                    <p class="f-note">We review applications and respond within 24 hours.</p>
                </form>
            </div>
        </div>
    </div>
</section>
@endif

@include('central.partials.landing-footer')

<script>
// ── Password toggle
function togglePw(id, eyeId) {
    const f = document.getElementById(id), e = document.getElementById(eyeId);
    f.type = f.type === 'password' ? 'text' : 'password';
    e.className = f.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}

// ── Auto-slugify subdomain from school name
function slugify(v) {
    const el = document.getElementById('subDomain');
    if (el && !el.dataset.manual) {
        el.value = v.toLowerCase().replace(/[^a-z0-9\s-]/g,'').trim().replace(/\s+/g,'-').replace(/-+/g,'-').substring(0, 63);
    }
}

// ── Nav scroll shadow
window.addEventListener('scroll', () => {
    const nav = document.getElementById('mainNav');
    if (nav) nav.classList.toggle('stuck', window.scrollY > 20);
}, { passive: true });

// ── Smooth scroll with 70px nav offset
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', function(e) {
        const t = document.querySelector(this.getAttribute('href'));
        if (t) { e.preventDefault(); window.scrollTo({ top: t.getBoundingClientRect().top + scrollY - 70, behavior: 'smooth' }); }
    });
});

// ════════════════════════════════════════════════════════════
// MOTION ENGINE, reveals + count-up.
// IntersectionObserver only; transform/opacity only.
// Deferred to idle time so the observer setup doesn't add to Total Blocking Time.
// ════════════════════════════════════════════════════════════
function __vsMotion() {
    if (!document.documentElement.classList.contains('js-motion')) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    // 1 ── Tag reveal targets with grouped stagger
    document.querySelectorAll('.sec-label, .sec-title, .sec-sub').forEach((el, i) => {
        el.setAttribute('data-rv', '');
        el.style.setProperty('--rv-i', i % 3);
    });
    [['.feat-card', ''], ['.spot-card', ''], ['.ftile', ''], ['.step-box', ''], ['.price-card', 'scale']]
        .forEach(([sel, variant]) => {
            let prevParent = null, idx = 0;
            document.querySelectorAll(sel).forEach(card => {
                if (card.parentNode !== prevParent) { idx = 0; prevParent = card.parentNode; }
                card.setAttribute('data-rv', variant);
                card.style.setProperty('--rv-i', idx++);
            });
        });

    // 2 ── Reveal observer
    const rio = new IntersectionObserver((ents) => {
        ents.forEach(e => { if (e.isIntersecting) { e.target.classList.add('vs-in'); rio.unobserve(e.target); } });
    }, { threshold: 0.12, rootMargin: '0px 0px -42px 0px' });
    document.querySelectorAll('[data-rv]').forEach(el => rio.observe(el));

    // 3 ── Stat reveal + count-up
    const sio = new IntersectionObserver((ents) => {
        ents.forEach(e => {
            if (!e.isIntersecting) return;
            const el = e.target; sio.unobserve(el);
            el.style.setProperty('--rv-i', [].indexOf.call(el.parentNode.children, el));
            el.classList.add('vs-in');
            const numEl = el.querySelector('.stat-n'); if (!numEl) return;
            const original = numEl.innerHTML;
            const m = numEl.textContent.trim().match(/^(\d[\d,]*)(.*)$/);
            if (!m) return;
            const target = parseInt(m[1].replace(/,/g, ''), 10);
            if (!isFinite(target) || target === 0) return;
            const suffix = m[2] || '', dur = 1500, t0 = performance.now();
            const ease = t => 1 - Math.pow(1 - t, 3);
            const fmt = n => Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            (function tick(now) {
                const p = Math.min(1, (now - t0) / dur);
                if (p < 1) { numEl.textContent = fmt(target * ease(p)) + suffix; requestAnimationFrame(tick); }
                else { numEl.innerHTML = original; }
            })(t0);
        });
    }, { threshold: 0.5 });
    document.querySelectorAll('.stat-it').forEach(el => { el.setAttribute('data-rv', ''); sio.observe(el); });

    // 4 ── Magnetic primary CTA (fine-pointer devices only)
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        document.querySelectorAll('.btn-hero-p').forEach(btn => {
            const S = 10;
            btn.addEventListener('pointermove', e => {
                const r = btn.getBoundingClientRect();
                const x = (e.clientX - r.left - r.width / 2) / (r.width / 2);
                const y = (e.clientY - r.top - r.height / 2) / (r.height / 2);
                btn.style.translate = `${x * S}px ${y * S}px`;
            }, { passive: true });
            btn.addEventListener('pointerleave', () => { btn.style.translate = ''; });
        });
    }
}
if ('requestIdleCallback' in window) requestIdleCallback(__vsMotion, { timeout: 1200 });
else setTimeout(__vsMotion, 150);

// ════════════════════════════════════════════════════════════
// FEATURES, catalogue tab switcher
// ════════════════════════════════════════════════════════════
(function () {
    const tabs = Array.from(document.querySelectorAll('.ftab'));
    if (!tabs.length) return;
    tabs.forEach(tab => tab.addEventListener('click', () => {
        tabs.forEach(b => {
            const on = b === tab;
            b.classList.toggle('on', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        document.querySelectorAll('.ftab-panel').forEach(p => {
            p.hidden = p.dataset.fpanel !== tab.dataset.ftab;
        });
    }));
})();

// ════════════════════════════════════════════════════════════
// PRICING, billing-cycle switcher (Monthly / Quarterly / Yearly)
// Recomputes each card's per-month price from its base monthly price
// and the selected cycle's discount; shows the total billed per period.
// ════════════════════════════════════════════════════════════
(function () {
    const sec = document.getElementById('pricing');
    if (!sec) return;
    const btns = Array.from(sec.querySelectorAll('.cycle-btn'));
    if (!btns.length) return;
    const fmt = n => Math.round(n).toLocaleString('en-US');

    function apply(btn) {
        const months = parseInt(btn.dataset.months, 10) || 1;
        const disc = parseFloat(btn.dataset.discount) || 0;
        btns.forEach(b => {
            b.classList.toggle('on', b === btn);
            b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        // carry the chosen period into the registration form
        const reg = document.getElementById('regBillingCycle');
        if (reg) reg.value = btn.dataset.cycle || 'monthly';
        // …and into the "compare plans" link so /plans opens on the same cycle
        const cmp = sec.querySelector('.js-compare-plans');
        if (cmp) {
            const cycle = btn.dataset.cycle || 'monthly';
            const base = cmp.href.split('?')[0];
            cmp.href = base + (cycle === 'monthly' ? '' : '?billing=' + cycle);
        }
        sec.querySelectorAll('.price-card').forEach(card => {
            const amtEl = card.querySelector('.js-cycle-price');
            if (!amtEl) return;
            const base = parseFloat(amtEl.dataset.base) || 0;
            const cur = amtEl.dataset.currency || 'NPR';
            const perMo = Math.round(base * (1 - disc / 100));
            const total = perMo * months;
            // Big number = what you actually pay per period; small line = per-month equivalent
            const amt = amtEl.querySelector('[data-amt]');
            const suf = amtEl.querySelector('[data-suffix]');
            if (amt) amt.textContent = fmt(months === 1 ? base : total);
            if (suf) suf.textContent = months === 1 ? '/mo' : (months === 12 ? '/year' : '/quarter');
            amtEl.classList.toggle('cycle-total', months > 1);
            const billed = card.querySelector('[data-billed]');
            if (billed) {
                billed.innerHTML = (base <= 0 || months === 1)
                    ? '&nbsp;'
                    : cur + ' ' + fmt(perMo) + ' per month';
            }
        });
    }

    btns.forEach(b => b.addEventListener('click', () => apply(b)));

    // Arriving from /plans with a chosen period (?billing=quarterly|yearly):
    // preselect the same cycle so both pages stay in sync.
    const wanted = new URLSearchParams(location.search).get('billing');
    if (wanted) {
        const match = btns.find(b => b.dataset.cycle === wanted);
        if (match && !match.classList.contains('on')) apply(match);
    }
})();

// ════════════════════════════════════════════════════════════
// SCROLL-DRAWN CURVY BACKGROUND THREAD
// A smooth S-curve that weaves down the centre of the whole page; its
// drawn length follows scroll progress (writes on scroll down, retracts
// up). Soft nodes light up at each bend as the line reaches them.
// ════════════════════════════════════════════════════════════
(function () {
    const svg   = document.getElementById('scrollThread');
    const halo  = document.getElementById('scrollThreadHalo');
    const core  = document.getElementById('scrollThreadPath');
    const nodesG = document.getElementById('scrollThreadNodes');
    if (!svg || !core) return;

    const NS = 'http://www.w3.org/2000/svg';
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let len = 0, nodeEls = [], nodeLens = [];

    // Build a centred curvy thread spanning the full document (1 unit = 1px).
    function build() {
        const w = document.documentElement.clientWidth;
        const docH = document.documentElement.scrollHeight;
        const vh = window.innerHeight;
        const leftX = w * 0.30, rightX = w * 0.70;
        const startY = 150, endY = docH - 140;
        const seg = Math.max(240, Math.min(440, vh * 0.5));

        // vertices of the zigzag
        const verts = [];
        let y = startY, left = true;
        verts.push([left ? leftX : rightX, y]);
        while (y < endY) {
            y = Math.min(endY, y + seg);
            left = !left;
            verts.push([left ? leftX : rightX, y]);
        }

        // Smooth S-curves between bends (vertical tangents at each vertex)
        // instead of straight zigzag segments.
        let d = `M ${verts[0][0].toFixed(1)} ${verts[0][1].toFixed(0)}`;
        for (let i = 1; i < verts.length; i++) {
            const [x0, y0] = verts[i - 1], [x1, y1] = verts[i];
            const t = (y1 - y0) * 0.55;
            d += ` C ${x0.toFixed(1)} ${(y0 + t).toFixed(0)}, ${x1.toFixed(1)} ${(y1 - t).toFixed(0)}, ${x1.toFixed(1)} ${y1.toFixed(0)}`;
        }

        svg.setAttribute('width', w);
        svg.setAttribute('height', docH);
        svg.setAttribute('viewBox', `0 0 ${w} ${docH}`);
        halo.setAttribute('d', d);
        core.setAttribute('d', d);

        len = core.getTotalLength();
        halo.style.strokeDasharray = core.style.strokeDasharray = len;

        // node at each bend + its distance along the (curved) path.
        // y is strictly increasing along the thread, so binary-search the
        // path length whose point sits at each vertex's y.
        nodesG.replaceChildren();
        nodeEls = [];
        nodeLens = verts.map(([, vy], i) => {
            if (i === 0) return 0;
            let lo = 0, hi = len;
            // 14 iterations = sub-pixel precision on any real page height, at
            // ~⅓ fewer getPointAtLength() calls (each forces layout) than 22.
            for (let k = 0; k < 14; k++) {
                const mid = (lo + hi) / 2;
                if (core.getPointAtLength(mid).y < vy) lo = mid; else hi = mid;
            }
            return lo;
        });
        verts.forEach(([vx, vy], i) => {
            const c = document.createElementNS(NS, 'circle');
            c.setAttribute('cx', vx.toFixed(1));
            c.setAttribute('cy', vy.toFixed(0));
            c.setAttribute('r', i === 0 ? 0 : 3);
            c.setAttribute('class', 'thread-node');
            c.style.opacity = '0';
            nodesG.appendChild(c);
            nodeEls.push(c);
        });

        update();
    }

    function progress() {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        return max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
    }

    function update() {
        if (reduce) {                        // static, fully drawn
            halo.style.strokeDashoffset = core.style.strokeDashoffset = 0;
            nodeEls.forEach(c => c.style.opacity = '1');
            return;
        }
        const drawn = len * progress();
        halo.style.strokeDashoffset = core.style.strokeDashoffset = len - drawn;
        for (let i = 0; i < nodeEls.length; i++) {
            nodeEls[i].style.opacity = nodeLens[i] <= drawn + 2 ? '1' : '0';
        }
    }

    let ticking = false;
    function onScroll() {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => { update(); ticking = false; });
    }

    // Defer the first build off the critical path — getTotalLength() +
    // getPointAtLength() are heavy and this thread is purely decorative, so
    // running it when the main thread is idle keeps Total Blocking Time low.
    const kickBuild = () => ('requestIdleCallback' in window)
        ? requestIdleCallback(build, { timeout: 1800 })
        : setTimeout(build, 250);
    kickBuild();
    window.addEventListener('scroll', onScroll, { passive: true });
    let rt; window.addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(build, 150); }, { passive: true });
    window.addEventListener('load', kickBuild);   // re-measure once images/fonts settle the height
})();
</script>

{{-- ══ POPUP BANNER, offer / notice managed in Super Admin ═══════════ --}}
@if(!empty($landingPopup))
    @include('central.partials.landing-popup')
@endif

</body>
</html>
