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
    $footer = $sections['footer'] ?? null;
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
    <title>{{ $landingSettings['landing_meta_title'] ?? 'Shikshara — The Complete School Management Platform' }}</title>
    <meta name="description" content="{{ $landingSettings['landing_meta_description'] ?? "Shikshara is a structured, trustworthy school management SaaS for modern schools." }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
        {!! \App\Support\LandingTheme::cssVariables($landingTheme) !!};
    }

    html { scroll-behavior: smooth; }
    body { font-family: 'Inter', system-ui, sans-serif; font-size: 16px; line-height: 1.6; color: var(--text); background: var(--warm); -webkit-font-smoothing: antialiased; }

    /* ─── Utility Top Bar ─────────────────────── */
    .util-bar {
        background: var(--warm);
        border-bottom: 1px solid #DDDAD1;
        padding: 7px 0;
        font-size: 13px;
        color: #6D6B64;
    }
    .util-bar .container { display: flex; justify-content: space-between; align-items: center; }
    .util-bar a { color: var(--navy); text-decoration: none; font-weight: 600; transition: color .15s; }
    .util-bar a:hover { color: var(--navy); }
    .util-sep { margin: 0 10px; color: #D1C4B8; }

    /* ─── Navbar ──────────────────────────────── */
    .navbar {
        background: rgba(241,239,232,.96);
        border-bottom: 1px solid var(--border);
        position: sticky;
        top: 0;
        z-index: 999;
        transition: box-shadow .2s;
    }
    .navbar.stuck { box-shadow: 0 2px 20px rgba(0,0,0,.07); border-bottom-color: transparent; }
    .nav-wrap { max-width: 1200px; margin: 0 auto; padding: 0 24px; height: 64px; display: flex; align-items: center; justify-content: space-between; }
    .nav-logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
    .nav-logo-box { width: 38px; height: 38px; background: var(--navy); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 18px; position: relative; }
    .nav-logo-box::before { content: ''; width: 22px; height: 22px; border-radius: 999px; background:
        radial-gradient(circle at 50% 50%, #fff 0 5px, transparent 5px),
        radial-gradient(circle at 50% 6%, #fff 0 3px, transparent 3px),
        radial-gradient(circle at 86% 30%, #fff 0 3px, transparent 3px),
        radial-gradient(circle at 86% 70%, #fff 0 3px, transparent 3px),
        radial-gradient(circle at 50% 94%, #fff 0 3px, transparent 3px),
        radial-gradient(circle at 14% 70%, #fff 0 3px, transparent 3px),
        radial-gradient(circle at 14% 30%, #fff 0 3px, transparent 3px); border: 1.5px solid rgba(255,255,255,.95); }
    .nav-logo-box i { display: none; }
    .nav-logo-name { font-size: 21px; font-weight: 800; color: var(--navy); letter-spacing: -.03em; }
    .nav-logo-name em { color: var(--orange); font-style: normal; }
    .nav-links { display: flex; list-style: none; gap: 32px; }
    .nav-links a { font-size: 14px; font-weight: 600; color: #374151; text-decoration: none; transition: color .15s; }
    .nav-links a:hover { color: var(--navy); }
    .nav-btns { display: flex; gap: 8px; align-items: center; }
    .btn-ghost { font-size: 14px; font-weight: 600; color: var(--navy); text-decoration: none; padding: 8px 16px; border: 1.5px solid var(--border); border-radius: 8px; transition: all .15s; }
    .btn-ghost:hover { border-color: var(--navy); background: var(--orange-lt); }
    .btn-solid { font-size: 14px; font-weight: 600; color: #fff; background: var(--navy); text-decoration: none; padding: 8px 20px; border-radius: 8px; transition: all .15s; }
    .btn-solid:hover { background: var(--navy-dk); color: #fff; }
    .btn-solid:active, .btn-ghost:active { transform: scale(.97); }

    /* ─── Container ───────────────────────────── */
    .container { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
    .section { padding: 88px 0; }
    .section-alt { background: var(--light); }
    .landing-dynamic { background: var(--section-bg); color: var(--section-text); position: relative; overflow: hidden; }
    .landing-dynamic::before {
        content: '';
        position: absolute;
        inset: 0;
        pointer-events: none;
        z-index: 1;
        opacity: .38;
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
        content: '';
        position: absolute;
        inset: 0;
        pointer-events: none;
        z-index: 1;
        opacity: .26;
        background:
            radial-gradient(circle at 64% 30%, rgba(255,255,255,.62) 0 3px, transparent 3.8px),
            radial-gradient(circle at 75% 76%, color-mix(in srgb, var(--section-primary) 34%, transparent) 0 2.5px, transparent 3.4px),
            linear-gradient(45deg, color-mix(in srgb, var(--section-primary) 34%, transparent), color-mix(in srgb, var(--section-primary) 26%, transparent)) 14% 58% / 14px 14px no-repeat,
            linear-gradient(45deg, color-mix(in srgb, var(--section-accent) 28%, transparent), color-mix(in srgb, var(--section-primary) 22%, transparent)) 42% 24% / 16px 16px no-repeat,
            conic-gradient(from 45deg, transparent 0 33%, rgba(255,255,255,.44) 33% 66%, transparent 66%) 48% 84% / 22px 22px no-repeat,
            linear-gradient(45deg, transparent 0 48%, color-mix(in srgb, var(--section-accent) 40%, transparent) 48% 52%, transparent 52%) 88% 84% / 28px 28px no-repeat;
        animation: shapeDriftAlt 16s ease-in-out infinite;
    }
    .landing-dynamic > :not(.hero-bg-l):not(.hero-bg-r):not(.split-r-bg):not(.shape) { position: relative; z-index: 2; }
    @keyframes shapeDrift {
        0%, 100% { transform: translate3d(0,0,0); }
        50% { transform: translate3d(26px,-22px,0); }
    }
    @keyframes shapeDriftAlt {
        0%, 100% { transform: translate3d(0,0,0); }
        50% { transform: translate3d(-22px,24px,0); }
    }
    .landing-dynamic .sec-title,
    .landing-dynamic .sp-title,
    .landing-dynamic .fc-title,
    .landing-dynamic .feat-ttl,
    .landing-dynamic .step-ttl,
    .landing-dynamic .price-nm,
    .landing-dynamic .price-amt { color: var(--section-primary); }
    .landing-dynamic .sec-label,
    .landing-dynamic .sp-label,
    .landing-dynamic .hero-badge { color: var(--section-accent); }
    .landing-dynamic .sec-sub,
    .landing-dynamic .sp-sub,
    .landing-dynamic .feat-desc,
    .landing-dynamic .step-p,
    .landing-dynamic .price-desc,
    .landing-dynamic .fc-sub { color: var(--section-muted); }
    .landing-dynamic .feat-card,
    .landing-dynamic .step-box,
    .landing-dynamic .mod-tile,
    .landing-dynamic .price-card,
    .landing-dynamic .form-card,
    .landing-dynamic .testimonial,
    .landing-dynamic .info-box { background: var(--section-surface); }
    .landing-dynamic .btn-hero-p,
    .landing-dynamic .btn-solid,
    .landing-dynamic .btn-submit,
    .landing-dynamic .bp-fill,
    .landing-dynamic .step-n { background: var(--section-primary); }
    .landing-dynamic .btn-hero-s,
    .landing-dynamic .bp-outline { color: var(--section-primary); border-color: var(--section-primary); }
    .sec-label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; color: var(--orange); margin-bottom: 10px; }
    .sec-title { font-size: 40px; font-weight: 800; letter-spacing: -.025em; color: var(--navy); line-height: 1.12; margin-bottom: 14px; }
    .sec-sub { font-size: 17px; color: var(--muted); line-height: 1.7; max-width: 560px; }

    /* ─── Hero ────────────────────────────────── */
    .hero { position: relative; overflow: hidden; min-height: 620px; display: flex; align-items: center; }
    .hero-bg-l { position: absolute; inset: 0 45% 0 0; background: var(--warm); z-index: 0; }
    .hero-bg-r {
        position: absolute; top: 0; right: 0; width: 56%; height: 100%;
        background: linear-gradient(140deg, var(--navy) 0%, var(--blue) 64%, var(--navy-dk) 100%);
        clip-path: polygon(9% 0%, 100% 0%, 100% 100%, 0% 100%);
        z-index: 0;
    }

    /* Floating decorative shapes */
    .shape { position: absolute; z-index: 1; pointer-events: none; }
    .s1 { width: 22px; height: 22px; background: var(--orange); border-radius: 4px; transform: rotate(45deg); top: 72px; right: 200px; }
    .s2 { width: 34px; height: 34px; background: rgba(255,255,255,.18); border-radius: 6px; transform: rotate(45deg); top: 56px; right: 380px; }
    .s3 { width: 44px; height: 44px; border: 3px solid rgba(255,255,255,.22); border-radius: 50%; top: 210px; right: 90px; }
    .s4 { width: 9px; height: 9px; background: color-mix(in srgb, var(--orange) 80%, transparent); border-radius: 50%; top: 370px; right: 440px; }
    .s5 { width: 0; height: 0; border-left: 14px solid transparent; border-right: 14px solid transparent; border-bottom: 24px solid color-mix(in srgb, var(--orange) 24%, transparent); bottom: 90px; left: 36px; }
    .s6 { width: 9px; height: 9px; background: var(--orange); border-radius: 50%; top: 190px; left: 130px; }
    .s7 { width: 14px; height: 14px; background: rgba(255,255,255,.14); border-radius: 3px; transform: rotate(45deg); bottom: 130px; right: 340px; }
    .s8 { width: 6px; height: 6px; background: rgba(255,255,255,.5); border-radius: 50%; top: 320px; right: 260px; }

    .hero-wrap { position: relative; z-index: 2; max-width: 1200px; margin: 0 auto; padding: 80px 24px; display: grid; grid-template-columns: 1fr 1fr; gap: 56px; align-items: center; }

    /* Hero left */
    .hero-badge { display: inline-flex; align-items: center; gap: 6px; background: var(--orange-lt); color: var(--orange); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; padding: 6px 14px; border-radius: 100px; margin-bottom: 22px; }
    .hero-h1 { font-size: 54px; font-weight: 900; line-height: 1.07; letter-spacing: -.035em; color: var(--navy); margin-bottom: 20px; }
    .hero-h1 em { color: var(--orange); font-style: normal; }
    .hero-p { font-size: 17px; color: var(--muted); line-height: 1.75; margin-bottom: 32px; max-width: 420px; }
    .hero-ctas { display: flex; gap: 12px; margin-bottom: 28px; flex-wrap: wrap; }
    .btn-hero-p { display: inline-flex; align-items: center; gap: 8px; padding: 14px 28px; background: var(--navy); color: #fff; font-size: 15px; font-weight: 700; border-radius: 8px; text-decoration: none; transition: all .18s ease-out; }
    .btn-hero-p:hover { background: var(--navy-dk); color: #fff; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(27,60,110,.28); }
    .btn-hero-p:active { transform: scale(.97); }
    .btn-hero-s { display: inline-flex; align-items: center; gap: 8px; padding: 14px 28px; background: transparent; color: var(--navy); font-size: 15px; font-weight: 700; border-radius: 8px; border: 1.5px solid #CBD5E1; text-decoration: none; transition: all .18s ease-out; }
    .btn-hero-s:hover { border-color: var(--navy); background: var(--orange-lt); color: var(--navy); }
    .btn-hero-s:active { transform: scale(.97); }
    .trust-row { display: flex; gap: 20px; flex-wrap: wrap; max-width: 420px; }
    .trust-item { display: flex; align-items: center; gap: 6px; font-size: 13px; color: #6B7280; font-weight: 500; }
    .trust-item i { color: var(--green); font-size: 14px; }

    /* Hero right — CSS dashboard mockup */
    .hero-right { display: flex; justify-content: flex-end; align-items: center; position: relative; min-height: 410px; }
    .book-stage { position: absolute; inset: -42px -46px -34px -68px; pointer-events: none; z-index: 2; }
    .floating-book { position: absolute; width: 118px; height: 76px; perspective: 720px; animation: bookFloat 7.5s ease-in-out infinite; filter: drop-shadow(0 18px 24px rgba(5,19,48,.24)); }
    .book-small { width: 72px; height: 46px; opacity: .72; animation-duration: 9s; }
    .book-main { right: 54px; top: 8px; transform: rotate(-8deg); }
    .book-one { left: 28px; bottom: 54px; transform: rotate(12deg); animation-delay: -2.4s; }
    .book-two { right: 14px; bottom: 26px; transform: rotate(-18deg); animation-delay: -4.5s; }
    .book-spine { position: absolute; left: 50%; top: 8%; width: 8%; height: 84%; transform: translateX(-50%); border-radius: 999px; background: color-mix(in srgb, var(--section-primary) 74%, #fff 26%); z-index: 4; }
    .book-page { position: absolute; top: 0; width: 52%; height: 100%; background: linear-gradient(90deg, rgba(255,255,255,.88), rgba(255,255,255,.98)), repeating-linear-gradient(0deg, transparent 0 9px, color-mix(in srgb, var(--section-primary) 16%, transparent) 10px 11px); border: 1px solid rgba(255,255,255,.58); transform-style: preserve-3d; }
    .book-page.left { right: 50%; border-radius: 10px 3px 3px 10px; transform-origin: right center; animation: pageOpenLeft 4.8s ease-in-out infinite; }
    .book-page.right { left: 50%; border-radius: 3px 10px 10px 3px; transform-origin: left center; animation: pageOpenRight 4.8s ease-in-out infinite; }
    .book-cover { position: absolute; inset: -6px; border-radius: 12px; background: linear-gradient(135deg, var(--section-accent), var(--section-primary)); opacity: .8; transform: translateZ(-3px); }
    .book-spark { position: absolute; width: 7px; height: 7px; border-radius: 999px; background: rgba(255,255,255,.86); box-shadow: 0 0 18px rgba(255,255,255,.72); animation: sparkLift 5.6s ease-in-out infinite; }
    .spark-a { top: 36px; left: 120px; }
    .spark-b { right: 92px; bottom: 126px; animation-delay: -1.8s; }
    .spark-c { left: 78px; top: 142px; animation-delay: -3.1s; }
    .dash-mock { width: 440px; height: 320px; background: #fff; border-radius: 14px; box-shadow: 0 28px 72px rgba(0,0,0,.28), 0 4px 16px rgba(0,0,0,.1); overflow: hidden; display: flex; flex-shrink: 0; position: relative; z-index: 4; animation: dashboardFloat 8s ease-in-out infinite; }
    .dash-side { width: 144px; background: #0F2847; padding: 0; flex-shrink: 0; display: flex; flex-direction: column; }
    .dash-side-logo { padding: 14px 14px 12px; font-size: 12px; font-weight: 800; color: #fff; border-bottom: 1px solid rgba(255,255,255,.08); display: flex; align-items: center; gap: 6px; }
    .dash-menu { flex: 1; padding: 8px 0; }
    .dm { padding: 7px 12px; font-size: 11px; color: rgba(255,255,255,.55); display: flex; align-items: center; gap: 8px; cursor: default; }
    .dm.on { background: rgba(255,255,255,.11); color: #fff; border-left: 3px solid var(--green); padding-left: 9px; }
    .dm-dot { width: 5px; height: 5px; border-radius: 50%; background: rgba(255,255,255,.35); flex-shrink: 0; }
    .dm.on .dm-dot { background: var(--green); }
    .dash-body { flex: 1; background: #F5F7FA; padding: 14px; overflow: hidden; }
    .db-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 11px; }
    .db-ttl { font-size: 12px; font-weight: 700; color: #1F2937; }
    .db-addbtn { font-size: 10px; background: var(--navy); color: #fff; padding: 4px 10px; border-radius: 5px; }
    .db-cards { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; margin-bottom: 11px; }
    .db-card { background: #fff; border-radius: 8px; padding: 10px 8px; text-align: center; }
    .db-card-n { font-size: 19px; font-weight: 800; color: var(--navy); line-height: 1; margin-bottom: 3px; }
    .db-card-l { font-size: 9px; color: var(--muted); }
    .db-tbl { background: #fff; border-radius: 8px; overflow: hidden; }
    .db-tbl-hd { background: var(--orange-lt); padding: 5px 10px; font-size: 9px; font-weight: 700; color: var(--navy); display: grid; grid-template-columns: 2fr 1fr 1.1fr; }
    .db-row { padding: 5px 10px; font-size: 9px; color: #4B5563; display: grid; grid-template-columns: 2fr 1fr 1.1fr; border-top: 1px solid #F3F4F6; }
    .mk { display: inline-block; padding: 1px 6px; border-radius: 100px; font-size: 8px; font-weight: 600; }
    .mk-g { background: #DCFCE7; color: #166534; }
    .mk-y { background: #FEF9C3; color: #854D0E; }
    @keyframes dashboardFloat {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }
    @keyframes bookFloat {
        0%, 100% { translate: 0 0; }
        50% { translate: 0 -18px; }
    }
    @keyframes pageOpenLeft {
        0%, 100% { transform: rotateY(34deg); }
        50% { transform: rotateY(64deg); }
    }
    @keyframes pageOpenRight {
        0%, 100% { transform: rotateY(-34deg); }
        50% { transform: rotateY(-64deg); }
    }
    @keyframes sparkLift {
        0%, 100% { transform: translateY(0) scale(.86); opacity: .35; }
        50% { transform: translateY(-24px) scale(1.15); opacity: .9; }
    }

    /* ─── Stats Bar ───────────────────────────── */
    .stats-bar { background: var(--navy); padding: 36px 0; }
    .stats-grid { max-width: 1200px; margin: 0 auto; padding: 0 24px; display: grid; grid-template-columns: repeat(4, 1fr); }
    .stat-it { text-align: center; color: #fff; padding: 12px 0; }
    .stat-it + .stat-it { border-left: 1px solid rgba(255,255,255,.12); }
    .stat-n { font-size: 40px; font-weight: 900; letter-spacing: -.03em; line-height: 1; margin-bottom: 6px; }
    .stat-n em { color: var(--orange); font-style: normal; }
    .stat-l { font-size: 14px; color: rgba(255,255,255,.6); font-weight: 500; }

    /* ─── Feature Cards ───────────────────────── */
    .feat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 52px; }
    .feat-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 28px 24px; display: flex; gap: 18px; transition: all .2s ease-out; }
    .feat-card:hover { box-shadow: 0 6px 28px rgba(27,60,110,.1); transform: translateY(-2px); border-color: #BDD0F5; }
    .feat-ico { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 23px; flex-shrink: 0; }
    .ico-b { background: var(--orange-lt); color: var(--blue); }
    .ico-o { background: var(--orange-lt); color: var(--orange); }
    .ico-g { background: #ECFDF5; color: var(--green); }
    .feat-ttl { font-size: 16px; font-weight: 700; color: var(--navy); margin-bottom: 6px; }
    .feat-desc { font-size: 14px; color: var(--muted); line-height: 1.65; }

    /* ─── Steps ───────────────────────────────── */
    .steps-wrap { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-top: 52px; position: relative; }
    .steps-wrap::before { content: ''; position: absolute; top: 28px; left: calc(16.7% + 16px); right: calc(16.7% + 16px); height: 2px; background: repeating-linear-gradient(90deg, var(--border) 0, var(--border) 8px, transparent 8px, transparent 16px); }
    .step-box { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 36px 24px 28px; text-align: center; }
    .step-n { width: 56px; height: 56px; background: var(--navy); color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: 800; margin: 0 auto 18px; }
    .step-ttl { font-size: 18px; font-weight: 700; color: var(--navy); margin-bottom: 8px; }
    .step-p { font-size: 14px; color: var(--muted); line-height: 1.65; }

    /* ─── Modules ─────────────────────────────── */
    .mod-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-top: 52px; }
    .mod-tile { background: #fff; border: 1px solid var(--border); border-radius: 10px; padding: 18px 12px; text-align: center; transition: all .18s ease-out; cursor: default; }
    .mod-tile:hover { border-color: var(--blue); box-shadow: 0 2px 14px rgba(37,99,235,.1); transform: translateY(-2px); }
    .mod-em { font-size: 26px; margin-bottom: 8px; display: block; }
    .mod-nm { font-size: 12px; font-weight: 600; color: #374151; line-height: 1.4; }

    /* ─── Pricing ─────────────────────────────── */
    .price-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 52px; }
    .price-card { background: #fff; border: 1.5px solid var(--border); border-radius: 14px; padding: 34px 28px; position: relative; transition: all .2s; }
    .price-card.pop { border-color: var(--navy); box-shadow: 0 8px 40px rgba(27,60,110,.14); }
    .pop-tag { position: absolute; top: -13px; left: 50%; transform: translateX(-50%); background: var(--orange); color: #fff; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; padding: 4px 16px; border-radius: 100px; white-space: nowrap; }
    .price-nm { font-size: 18px; font-weight: 700; color: var(--navy); }
    .price-desc { font-size: 14px; color: var(--muted); margin: 6px 0 18px; line-height: 1.5; }
    .price-amt { font-size: 44px; font-weight: 900; letter-spacing: -.03em; color: var(--navy); line-height: 1; }
    .price-amt span { font-size: 16px; font-weight: 600; color: var(--muted); }
    .price-divider { border: none; border-top: 1px solid var(--border); margin: 20px 0; }
    .price-features { list-style: none; margin-bottom: 28px; }
    .price-features li { display: flex; align-items: center; gap: 8px; font-size: 14px; color: #374151; padding: 5px 0; }
    .price-features li i { color: var(--green); font-size: 13px; flex-shrink: 0; }
    .btn-price { display: block; text-align: center; padding: 12px; border-radius: 8px; font-size: 15px; font-weight: 600; text-decoration: none; transition: all .18s; }
    .bp-outline { border: 1.5px solid var(--navy); color: var(--navy); }
    .bp-outline:hover { background: var(--orange-lt); }
    .bp-fill { background: var(--navy); color: #fff; }
    .bp-fill:hover { background: var(--navy-dk); color: #fff; }
    .btn-price:active { transform: scale(.97); }

    /* ─── Split Sections (Demo + Register) ─────── */
    .split-sec { padding: 88px 0; position: relative; overflow: hidden; }
    .split-r-bg { position: absolute; top: 0; right: 0; width: 50%; height: 100%; background: linear-gradient(155deg, var(--orange-lt) 0%, var(--warm) 100%); clip-path: polygon(10% 0%, 100% 0%, 100% 100%, 0% 100%); z-index: 0; }
    .split-wrap { position: relative; z-index: 1; max-width: 1200px; margin: 0 auto; padding: 0 24px; display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: start; }

    /* Left side */
    .sp-label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; color: var(--orange); margin-bottom: 12px; }
    .sp-title { font-size: 38px; font-weight: 800; letter-spacing: -.025em; color: var(--navy); line-height: 1.15; margin-bottom: 16px; }
    .sp-sub { font-size: 16px; color: var(--muted); line-height: 1.75; margin-bottom: 28px; }
    .benefit-ul { list-style: none; margin-bottom: 32px; }
    .benefit-ul li { display: flex; align-items: flex-start; gap: 10px; font-size: 15px; color: #374151; font-weight: 500; padding: 7px 0; border-bottom: 1px solid #F3F4F6; }
    .benefit-ul li:last-child { border: none; }
    .benefit-ul li i { color: var(--green); margin-top: 3px; flex-shrink: 0; }
    .testimonial { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 22px; }
    .test-q { font-size: 36px; color: var(--orange); line-height: .8; margin-bottom: 8px; font-family: Georgia, serif; }
    .test-txt { font-size: 14px; color: #4B5563; line-height: 1.75; font-style: italic; margin-bottom: 14px; }
    .test-name { font-size: 14px; font-weight: 700; color: var(--navy); }
    .test-role { font-size: 12px; color: var(--muted); }

    /* Form card */
    .form-card { background: #fff; border: 1px solid var(--border); border-radius: 16px; padding: 36px 32px; box-shadow: 0 4px 36px rgba(0,0,0,.08); }
    .fc-title { font-size: 23px; font-weight: 800; color: var(--navy); margin-bottom: 4px; }
    .fc-sub { font-size: 14px; color: var(--muted); margin-bottom: 24px; }
    .f-label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 5px; }
    .f-label .req { color: #EF4444; }
    .f-ctrl { width: 100%; padding: 10px 14px; border: 1.5px solid var(--border); border-radius: 8px; font-size: 14px; font-family: inherit; color: var(--text); background: #fff; transition: border-color .15s; outline: none; appearance: none; }
    .f-ctrl:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(37,99,235,.07); }
    .f-ctrl.err { border-color: #EF4444; }
    .f-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
    .f-grp { margin-bottom: 14px; }
    .f-err { font-size: 12px; color: #EF4444; margin-top: 3px; }
    .pw-wrap { position: relative; }
    .pw-eye { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--muted); font-size: 16px; padding: 0; line-height: 1; }
    .sub-suf { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 12px; color: var(--muted); font-weight: 600; pointer-events: none; }
    .sec-divider { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; color: var(--muted); margin: 4px 0 12px; padding-bottom: 8px; border-bottom: 1px solid var(--border); }
    .plan-radios { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 6px; }
    .plan-r-in { display: none; }
    .plan-r-lbl { border: 1.5px solid var(--border); border-radius: 8px; padding: 10px 8px; text-align: center; cursor: pointer; transition: all .15s; display: block; }
    .plan-r-lbl:hover { border-color: var(--blue); background: var(--orange-lt); }
    .plan-r-in:checked + .plan-r-lbl { border-color: var(--navy); background: var(--orange-lt); }
    .plan-r-name { font-size: 13px; font-weight: 700; color: var(--navy); display: block; }
    .plan-r-price { font-size: 11px; color: var(--muted); }
    .btn-submit { width: 100%; padding: 14px; background: var(--navy); color: #fff; border: none; border-radius: 8px; font-size: 16px; font-weight: 700; cursor: pointer; font-family: inherit; transition: all .18s; margin-top: 6px; }
    .btn-submit:hover { background: var(--navy-dk); }
    .btn-submit:active { transform: scale(.98); }
    .f-note { font-size: 12px; color: var(--muted); text-align: center; margin-top: 12px; line-height: 1.6; }

    /* Alerts */
    .alert-ok { background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; font-size: 14px; font-weight: 500; display: flex; align-items: flex-start; gap: 10px; }
    .alert-err { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; font-size: 14px; }

    /* ─── Info Box ────────────────────────────── */
    .info-box { background: var(--orange-lt); border: 1px solid var(--border); border-radius: 10px; padding: 18px; }
    .info-box-title { font-size: 13px; font-weight: 700; color: #1E40AF; margin-bottom: 8px; }
    .info-box ol { font-size: 13px; color: #1D4ED8; padding-left: 18px; line-height: 1.9; }

    /* ─── Footer ──────────────────────────────── */
    .footer { background: var(--navy); padding: 64px 0 32px; color: rgba(255,255,255,.75); }
    .ft-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 40px; margin-bottom: 52px; }
    .ft-brand { font-size: 22px; font-weight: 800; color: #fff; letter-spacing: -.025em; margin-bottom: 10px; }
    .ft-brand em { color: var(--orange); font-style: normal; }
    .ft-tagline { font-size: 14px; color: rgba(255,255,255,.5); line-height: 1.65; margin-bottom: 20px; max-width: 270px; }
    .ft-socials { display: flex; gap: 8px; }
    .ft-soc { width: 36px; height: 36px; border-radius: 8px; background: rgba(255,255,255,.1); display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,.65); text-decoration: none; font-size: 15px; transition: background .15s; }
    .ft-soc:hover { background: rgba(255,255,255,.2); color: #fff; }
    .ft-col-ttl { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; color: rgba(255,255,255,.9); margin-bottom: 16px; }
    .ft-links { list-style: none; }
    .ft-links li { margin-bottom: 10px; }
    .ft-links a { font-size: 14px; color: rgba(255,255,255,.55); text-decoration: none; transition: color .15s; }
    .ft-links a:hover { color: #fff; }
    .ft-divider { border: none; border-top: 1px solid rgba(255,255,255,.1); margin-bottom: 24px; }
    .ft-bottom { display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: rgba(255,255,255,.35); }

    /* ─── Responsive ──────────────────────────── */
    @media (max-width: 1024px) {
        .hero-h1 { font-size: 42px; }
        .hero-wrap { grid-template-columns: 1fr; }
        .hero-bg-r { display: none; }
        .dash-mock { display: none; }
        .hero-right { min-height: 260px; justify-content: center; }
        .book-stage { inset: -18px 0; }
        .shape { display: none; }
        .feat-grid { grid-template-columns: 1fr 1fr; }
        .mod-grid { grid-template-columns: repeat(3, 1fr); }
        .price-grid { grid-template-columns: 1fr 1fr; }
        .split-wrap { grid-template-columns: 1fr; }
        .split-r-bg { display: none; }
        .ft-grid { grid-template-columns: 1fr 1fr; }
        .stats-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 640px) {
        .hero-h1 { font-size: 32px; }
        .sec-title, .sp-title { font-size: 28px; }
        .feat-grid, .steps-wrap, .price-grid { grid-template-columns: 1fr; }
        .steps-wrap::before { display: none; }
        .mod-grid { grid-template-columns: repeat(2, 1fr); }
        .f-row { grid-template-columns: 1fr; }
        .hero-ctas { flex-direction: column; }
        .floating-book { transform: scale(.72); }
        .book-main { right: 4px; top: 4px; }
        .book-one { left: 4px; bottom: 64px; }
        .book-two { display: none; }
        .ft-grid { grid-template-columns: 1fr; }
        .plan-radios { grid-template-columns: 1fr 1fr; }
        .form-card { padding: 24px 18px; }
        .ft-bottom { flex-direction: column; gap: 6px; text-align: center; }
    }
    @media (prefers-reduced-motion: reduce) {
        .landing-dynamic::before,
        .landing-dynamic::after,
        .floating-book,
        .book-page,
        .book-spark,
        .dash-mock { animation: none !important; }
    }
    </style>
</head>
<body>

{{-- ── Utility Top Bar ─────────────────────────────── --}}
<div class="util-bar">
    <div class="container">
        <span>{{ $landingSettings['landing_topbar_text'] ?? 'Shikshara — Where schools find their flow.' }}</span>
        <div>
            <a href="#demo">Request a Demo</a>
            <span class="util-sep">|</span>
            <a href="{{ $landingSettings['landing_sales_url'] ?? '#' }}">{{ $landingSettings['landing_sales_label'] ?? 'Contact Sales' }}</a>
            <span class="util-sep">|</span>
            <a href="{{ url('/superadmin/login') }}">Super Admin</a>
        </div>
    </div>
</div>

{{-- ── Main Navigation ─────────────────────────────── --}}
<nav class="navbar" id="mainNav">
    <div class="nav-wrap">
        <a href="#" class="nav-logo">
            <div class="nav-logo-box"><i class="bi bi-mortarboard-fill"></i></div>
            <span class="nav-logo-name">{{ str_replace($brandAccent, '', $brandName) }}<em>{{ $brandAccent }}</em></span>
        </a>
        <ul class="nav-links">
            <li><a href="{{ route('landing.features') }}">Features</a></li>
            <li><a href="{{ route('landing.modules') }}">Modules</a></li>
            <li><a href="{{ route('landing.plans') }}">Pricing</a></li>
            <li><a href="#how-it-works">How It Works</a></li>
            <li><a href="{{ route('landing.contact') }}">Contact</a></li>
        </ul>
        <div class="nav-btns">
            <a href="{{ url('/login') }}" class="btn-ghost">School Login</a>
            <a href="#register" class="btn-solid">Register Free</a>
        </div>
    </div>
</nav>

{{-- ── Hero ─────────────────────────────────────────── --}}
@if($hero)
<section class="hero landing-dynamic" style="{{ $sectionStyle($hero, ['background'=>$landingTheme['page_bg']]) }}">
    <div class="hero-bg-l"></div>
    <div class="hero-bg-r" style="background:linear-gradient(140deg,var(--section-primary) 0%,var(--section-accent) 64%,var(--section-primary) 100%)"></div>
    <div class="shape s1"></div><div class="shape s2"></div><div class="shape s3"></div>
    <div class="shape s4"></div><div class="shape s5"></div><div class="shape s6"></div>
    <div class="shape s7"></div><div class="shape s8"></div>

    <div class="hero-wrap">
        {{-- Left –– Text --}}
        <div>
            <div class="hero-badge">
                <i class="bi bi-patch-check-fill"></i>
                {{ $hero?->eyebrow ?? 'Trusted by Schools Across Nepal' }}
            </div>
            @php [$heroLine1, $heroLine2] = array_pad(explode('|', $hero?->title ?? 'Run Your School|The Smart Way', 2), 2, null); @endphp
            <h1 class="hero-h1">{{ $heroLine1 }}<br><em>{{ $heroLine2 }}</em></h1>
            <p class="hero-p">{{ $hero?->subtitle }}</p>
            <div class="hero-ctas">
                @foreach(collect($hero?->items ?? [])->take(2) as $item)
                    <a href="{{ $item['url'] ?? '#' }}" class="{{ ($item['style'] ?? 'primary') === 'primary' ? 'btn-hero-p' : 'btn-hero-s' }}">
                        @if(!empty($item['icon']))<i class="bi {{ $item['icon'] }}"></i>@endif {{ $item['label'] ?? '' }}
                    </a>
                @endforeach
            </div>
            <div class="trust-row">
                @foreach(collect($hero?->items ?? [])->slice(2) as $item)<div class="trust-item"><i class="bi bi-check-circle-fill"></i>{{ $item['label'] ?? '' }}</div>@endforeach
            </div>
        </div>

        {{-- Right — CSS Dashboard Mockup --}}
        <div class="hero-right">
            <div class="book-stage" aria-hidden="true">
                <div class="floating-book book-main">
                    <div class="book-cover"></div>
                    <div class="book-page left"></div>
                    <div class="book-page right"></div>
                    <div class="book-spine"></div>
                </div>
                <div class="floating-book book-small book-one">
                    <div class="book-cover"></div>
                    <div class="book-page left"></div>
                    <div class="book-page right"></div>
                    <div class="book-spine"></div>
                </div>
                <div class="floating-book book-small book-two">
                    <div class="book-cover"></div>
                    <div class="book-page left"></div>
                    <div class="book-page right"></div>
                    <div class="book-spine"></div>
                </div>
                <span class="book-spark spark-a"></span>
                <span class="book-spark spark-b"></span>
                <span class="book-spark spark-c"></span>
            </div>
            <div class="dash-mock">
                <div class="dash-side">
                    <div class="dash-side-logo">🎓 {{ $brandName }}</div>
                    <div class="dash-menu">
                        @foreach([['Dashboard',true],['Students',false],['Attendance',false],['Fee Management',false],['Examinations',false],['Transport',false],['Hostel',false]] as [$lbl,$on])
                        <div class="dm {{ $on ? 'on' : '' }}"><div class="dm-dot"></div>{{ $lbl }}</div>
                        @endforeach
                    </div>
                </div>
                <div class="dash-body">
                    <div class="db-top">
                        <span class="db-ttl">Dashboard Overview</span>
                        <span class="db-addbtn">+ Add Student</span>
                    </div>
                    <div class="db-cards">
                        <div class="db-card"><div class="db-card-n">482</div><div class="db-card-l">Students</div></div>
                        <div class="db-card"><div class="db-card-n">28</div><div class="db-card-l">Teachers</div></div>
                        <div class="db-card"><div class="db-card-n">94%</div><div class="db-card-l">Attendance</div></div>
                    </div>
                    <div class="db-tbl">
                        <div class="db-tbl-hd"><span>Student Name</span><span>Class</span><span>Fee Status</span></div>
                        @foreach([['Aarav Sharma','Grade 8','g'],['Priya Thapa','Grade 10','y'],['Bikash Rai','Grade 7','g'],['Sita Gurung','Grade 9','g']] as [$n,$c,$s])
                        <div class="db-row">
                            <span>{{ $n }}</span><span>{{ $c }}</span>
                            <span><span class="mk mk-{{ $s }}">{{ $s=='g'?'Paid':'Due' }}</span></span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ── Stats Bar ─────────────────────────────────────── --}}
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

{{-- ── Features ─────────────────────────────────────── --}}
@if($features)
<section class="section landing-dynamic" id="features" style="{{ $sectionStyle($features) }}">
    <div class="container">
        <div class="sec-label">{{ $features?->eyebrow }}</div>
        <h2 class="sec-title">{{ $features?->title }}</h2>
        <p class="sec-sub">{{ $features?->subtitle }}</p>

        <div class="feat-grid">
            @foreach($features?->items ?? [] as $item)
            @php $ico=$item['icon'] ?? 'bi-stars'; $cls=match($item['tone'] ?? 'blue'){ 'orange'=>'ico-o','green'=>'ico-g', default=>'ico-b' }; $ttl=$item['title'] ?? ''; $desc=$item['description'] ?? ''; @endphp
            <div class="feat-card">
                <div class="feat-ico {{ $cls }}"><i class="bi {{ $ico }}"></i></div>
                <div>
                    <div class="feat-ttl">{{ $ttl }}</div>
                    <div class="feat-desc">{{ $desc }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ── How It Works ─────────────────────────────────── --}}
@if($steps)
<section class="section section-alt landing-dynamic" id="how-it-works" style="{{ $sectionStyle($steps, ['background'=>$landingTheme['accent_soft']]) }}">
    <div class="container">
        <div class="sec-label">{{ $steps?->eyebrow }}</div>
        <h2 class="sec-title">{{ $steps?->title }}</h2>
        <p class="sec-sub">{{ $steps?->subtitle }}</p>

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

{{-- ── Modules Grid ─────────────────────────────────── --}}
@if($modules)
<section class="section landing-dynamic" id="modules" style="{{ $sectionStyle($modules) }}">
    <div class="container">
        <div class="sec-label">{{ $modules?->eyebrow }}</div>
        <h2 class="sec-title">{{ $modules?->title }}</h2>
        <p class="sec-sub">{{ $modules?->subtitle }}</p>

        <div class="mod-grid">
            @foreach($modules?->items ?? [] as $item)
            @php $em=$item['emoji'] ?? '•'; $nm=$item['title'] ?? ''; @endphp
            <div class="mod-tile">
                <span class="mod-em">{{ $em }}</span>
                <span class="mod-nm">{{ $nm }}</span>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ── Pricing ─────────────────────────────────────── --}}
@if($pricing)
<section class="section section-alt landing-dynamic" id="pricing" style="{{ $sectionStyle($pricing, ['background'=>$landingTheme['accent_soft']]) }}">
    <div class="container">
        <div class="sec-label">{{ $pricing?->eyebrow }}</div>
        <h2 class="sec-title">{{ $pricing?->title }}</h2>
        <p class="sec-sub">{{ $pricing?->subtitle }}</p>

        @php
            $selectedPlanIds = collect($pricing?->settings['plan_ids'] ?? [])->map(fn ($id) => (int) $id)->all();
            $pricingPlans = empty($selectedPlanIds)
                ? $plans
                : $plans->filter(fn ($plan) => in_array($plan->id, $selectedPlanIds, true))->values();
            $showPlanPrices = array_key_exists('show_prices', $pricing?->settings ?? [])
                ? (bool) $pricing?->settings['show_prices']
                : true;
            $recommendedId = $pricingPlans->firstWhere('is_recommended', true)?->id;
        @endphp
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
                    <div class="price-amt">{{ $currency }} {{ number_format((float) $plan->price) }}<span>{{ $interval }}</span></div>
                @else
                    <div class="price-amt" style="font-size:34px">Contact us</div>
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
    </div>
</section>
@endif

{{-- ── Demo Section ─────────────────────────────────── --}}
@if($demo)
<section class="split-sec landing-dynamic" id="demo" style="{{ $sectionStyle($demo) }}">
    <div class="split-r-bg" style="background:linear-gradient(155deg,var(--section-surface) 0%,var(--section-bg) 100%)"></div>
    <div class="split-wrap">

        {{-- Left --}}
        <div>
            @php [$demoLine1,$demoLine2]=array_pad(explode('|',$demo?->title ?? 'See Shikshara|in Action',2),2,null); @endphp
            <div class="sp-label">{{ $demo?->eyebrow }}</div>
            <h2 class="sp-title">{{ $demoLine1 }}<br>{{ $demoLine2 }}</h2>
            <p class="sp-sub">{{ $demo?->subtitle }}</p>

            <ul class="benefit-ul">
@foreach($demo?->items ?? [] as $item)<li><i class="bi bi-check-circle-fill"></i>{{ $item['label'] ?? '' }}</li>@endforeach
            </ul>

            <div class="testimonial">
                <div class="test-q">"</div>
                <div class="test-txt">{{ $demo?->settings['quote'] ?? '' }}</div>
                <div class="test-name">{{ $demo?->settings['quote_author'] ?? '' }}</div>
                <div class="test-role">{{ $demo?->settings['quote_role'] ?? '' }}</div>
            </div>
        </div>

        {{-- Right — Demo Form --}}
        <div>
            @if(session('demo_success'))
            <div class="alert-ok">
                <i class="bi bi-check-circle-fill" style="font-size:18px;flex-shrink:0;"></i>
                <span>{{ session('demo_success') }}</span>
            </div>
            @endif

            <div class="form-card">
                <div class="fc-title">Book a Free Demo</div>
                <div class="fc-sub">Fill in your details — we'll get back to you within 24 hours.</div>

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
                    <button type="submit" class="btn-submit">
                        <i class="bi bi-calendar-check me-2"></i>Request My Free Demo
                    </button>
                    <p class="f-note">We typically respond within a few hours on business days.</p>
                </form>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ── Register Section ─────────────────────────────── --}}
@if($register)
<section class="split-sec landing-dynamic" id="register" style="{{ $sectionStyle($register, ['background'=>$landingTheme['accent_soft']]) }}">
    <div class="split-wrap" style="align-items:start;">

        {{-- Left --}}
        <div style="padding-top:4px;">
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

        {{-- Right — Registration Form --}}
        <div>
            @if(session('reg_success'))
            <div class="alert-ok">
                <i class="bi bi-check-circle-fill" style="font-size:18px;flex-shrink:0;margin-top:2px;"></i>
                <span>{{ session('reg_success') }}</span>
            </div>
            @endif

            <div class="form-card">
                <div class="fc-title">School Registration</div>
                <div class="fc-sub">Fields marked <span style="color:#EF4444">*</span> are required.</div>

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
                                <span class="sub-suf">.yoursaas.test</span>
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
                        <div>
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

                    <button type="submit" class="btn-submit">
                        <i class="bi bi-send-fill me-2"></i>Submit Registration Request
                    </button>
                    <p class="f-note">By submitting you agree to our Terms &amp; Privacy Policy.<br>
                        We review applications and respond within 24 hours.</p>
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
    document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20);
}, { passive: true });

// ── Smooth scroll with 70px nav offset
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', function(e) {
        const t = document.querySelector(this.getAttribute('href'));
        if (t) { e.preventDefault(); window.scrollTo({ top: t.getBoundingClientRect().top + scrollY - 70, behavior: 'smooth' }); }
    });
});

// ── Scroll reveal
const io = new IntersectionObserver((entries) => {
    entries.forEach(en => {
        if (en.isIntersecting) {
            en.target.style.opacity = '1';
            en.target.style.transform = 'translateY(0)';
            io.unobserve(en.target);
        }
    });
}, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

document.querySelectorAll('.feat-card, .step-box, .mod-tile, .price-card').forEach((el, i) => {
    el.style.cssText += `opacity:0;transform:translateY(18px);transition:opacity 400ms ${i * 50}ms ease,transform 400ms ${i * 50}ms ease`;
    io.observe(el);
});
</script>

</body>
</html>
