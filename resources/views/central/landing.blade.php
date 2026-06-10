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

    /* Navbar + top-bar styles now live in central/partials/landing-nav.blade.php */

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
        opacity: .52;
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
        opacity: .36;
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
    .btn-hero-p:hover { background: var(--navy-dk); color: #fff; transform: translateY(-1px); box-shadow: 0 6px 20px color-mix(in srgb, var(--navy) 30%, transparent); }
    .btn-hero-p:active { transform: scale(.97); }
    .btn-hero-s { display: inline-flex; align-items: center; gap: 8px; padding: 14px 28px; background: transparent; color: var(--navy); font-size: 15px; font-weight: 700; border-radius: 8px; border: 1.5px solid var(--border); text-decoration: none; transition: all .18s ease-out; }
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
    .feat-card:hover { box-shadow: 0 6px 28px color-mix(in srgb, var(--navy) 16%, transparent); transform: translateY(-2px); border-color: color-mix(in srgb, var(--navy) 38%, var(--border)); }
    .feat-ico { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 23px; flex-shrink: 0; }
    .ico-b, .ico-o, .ico-g { background: color-mix(in srgb, var(--orange) 34%, #fff); color: var(--navy); }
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
    .mod-tile:hover { border-color: color-mix(in srgb, var(--navy) 42%, var(--border)); box-shadow: 0 2px 14px color-mix(in srgb, var(--navy) 14%, transparent); transform: translateY(-2px); }
    .mod-em { font-size: 26px; margin-bottom: 8px; display: block; }
    .mod-nm { font-size: 12px; font-weight: 600; color: var(--text); line-height: 1.4; }

    /* ─── Pricing ─────────────────────────────── */
    .price-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 52px; }
    .price-card { background: #fff; border: 1.5px solid var(--border); border-radius: 14px; padding: 34px 28px; position: relative; transition: all .2s; }
    .price-card.pop { border-color: var(--navy); box-shadow: 0 8px 40px color-mix(in srgb, var(--navy) 18%, transparent); }
    .pop-tag { position: absolute; top: -13px; left: 50%; transform: translateX(-50%); background: var(--orange); color: #fff; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; padding: 4px 16px; border-radius: 100px; white-space: nowrap; }
    .price-nm { font-size: 18px; font-weight: 700; color: var(--navy); }
    .price-desc { font-size: 14px; color: var(--muted); margin: 6px 0 18px; line-height: 1.5; }
    .price-amt { font-size: 44px; font-weight: 900; letter-spacing: -.03em; color: var(--navy); line-height: 1; }
    .price-amt span { font-size: 16px; font-weight: 600; color: var(--muted); }
    .price-divider { border: none; border-top: 1px solid var(--border); margin: 20px 0; }
    .price-features { list-style: none; margin-bottom: 28px; }
    .price-features li { display: flex; align-items: center; gap: 8px; font-size: 14px; color: var(--text); padding: 5px 0; }
    .price-features li i { color: var(--green); font-size: 13px; flex-shrink: 0; }
    .btn-price { display: block; text-align: center; padding: 12px; border-radius: 8px; font-size: 15px; font-weight: 600; text-decoration: none; transition: all .18s; }
    .bp-outline { border: 1.5px solid var(--navy); color: var(--navy); }
    .bp-outline:hover { background: var(--orange-lt); }
    .bp-fill { background: var(--navy); color: #fff; }
    .bp-fill:hover { background: var(--navy-dk); color: #fff; }
    .btn-price:active { transform: scale(.97); }

    /* ─── Split Sections (Demo + Register) ─────── */
    .split-sec { padding: 88px 0; position: relative; overflow: hidden; }
    .split-r-bg { position: absolute; top: 0; right: 0; width: 50%; height: 100%; background: linear-gradient(155deg, color-mix(in srgb, var(--navy) 8%, var(--warm)) 0%, var(--warm) 100%); clip-path: polygon(10% 0%, 100% 0%, 100% 100%, 0% 100%); z-index: 0; opacity: .72; }
    .split-wrap { position: relative; z-index: 1; max-width: 1200px; margin: 0 auto; padding: 0 24px; display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: start; }

    /* Left side */
    .sp-label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; color: var(--orange); margin-bottom: 12px; }
    .sp-title { font-size: 38px; font-weight: 800; letter-spacing: -.025em; color: var(--navy); line-height: 1.15; margin-bottom: 16px; }
    .sp-sub { font-size: 16px; color: var(--muted); line-height: 1.75; margin-bottom: 28px; }
    .benefit-ul { list-style: none; margin-bottom: 32px; }
    .benefit-ul li { display: flex; align-items: flex-start; gap: 10px; font-size: 15px; color: var(--text); font-weight: 500; padding: 7px 0; border-bottom: 1px solid var(--border); }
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
    .f-label { display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 5px; }
    .f-label .req { color: #EF4444; }
    .f-ctrl { width: 100%; padding: 10px 14px; border: 1.5px solid var(--border); border-radius: 8px; font-size: 14px; font-family: inherit; color: var(--text); background: #fff; transition: border-color .15s; outline: none; appearance: none; }
    .f-ctrl:focus { border-color: var(--navy); box-shadow: 0 0 0 3px color-mix(in srgb, var(--navy) 12%, transparent); }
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
    .plan-r-lbl:hover { border-color: var(--navy); background: color-mix(in srgb, var(--orange) 18%, #fff); }
    .plan-r-in:checked + .plan-r-lbl { border-color: var(--navy); background: color-mix(in srgb, var(--orange) 28%, #fff); }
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
    .info-box-title { font-size: 13px; font-weight: 700; color: var(--navy); margin-bottom: 8px; }
    .info-box ol { font-size: 13px; color: var(--navy); padding-left: 18px; line-height: 1.9; }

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
        .hero { min-height: auto; }
        .hero-wrap { grid-template-columns: 1fr; padding: 64px 24px 42px; gap: 28px; }
        .hero-bg-r { display: none; }
        .dash-mock { display: none; }
        .hero-right { min-height: 190px; justify-content: center; overflow: hidden; }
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
        body { font-size: 15px; overflow-x: hidden; }
        .container { padding: 0 18px; }
        .section { padding: 62px 0; }
        .hero-wrap { padding: 48px 18px 30px; }
        .hero-badge { max-width: 100%; white-space: normal; line-height: 1.35; padding: 8px 13px; }
        .hero-h1 { font-size: clamp(34px, 10vw, 42px); letter-spacing: -.045em; }
        .hero-p { font-size: 16px; max-width: none; margin-bottom: 24px; }
        .sec-title, .sp-title { font-size: 28px; }
        .sec-sub, .sp-sub { font-size: 15px; }
        .feat-grid, .steps-wrap, .price-grid { grid-template-columns: 1fr; }
        .steps-wrap::before { display: none; }
        .mod-grid { grid-template-columns: repeat(2, 1fr); }
        .f-row { grid-template-columns: 1fr; }
        .hero-ctas { flex-direction: column; }
        .btn-hero-p, .btn-hero-s { width: 100%; justify-content: center; padding: 14px 18px; }
        .trust-row { gap: 10px 18px; }
        .trust-item { font-size: 13px; }
        .hero-right { min-height: 150px; }
        .floating-book { transform: scale(.62); }
        .book-stage { inset: -8px 8px; }
        .book-main { right: 12px; top: 0; }
        .book-one { left: 8px; bottom: 38px; }
        .book-two { display: none; }
        .stats-grid { grid-template-columns: 1fr; }
        .stat-it + .stat-it { border-left: 0; border-top: 1px solid rgba(255,255,255,.12); }
        .price-carousel { -webkit-mask: none; mask: none; }
        .price-track { padding: 10px 18px; gap: 16px; }
        .ft-grid { grid-template-columns: 1fr; }
        .plan-radios { grid-template-columns: 1fr 1fr; }
        .form-card { padding: 24px 18px; }
        .ft-bottom { flex-direction: column; gap: 6px; text-align: center; }
    }
    @media (max-width: 420px) {
        .hero-h1 { font-size: 34px; }
        .mod-grid { grid-template-columns: 1fr; }
        .plan-radios { grid-template-columns: 1fr; }
        .price-carousel .price-card { flex-basis: calc(100vw - 36px); width: calc(100vw - 36px); }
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
{{-- No-FOUC flag: enables the motion layer synchronously before first paint --}}
<script>document.documentElement.classList.add('js-motion');</script>
<style>
/* ════════════════════════════════════════════════════════════
   MOTION LAYER — hardware-accelerated (transform/opacity only),
   progressive enhancement, respects reduced-motion.
   ════════════════════════════════════════════════════════════ */
@media (prefers-reduced-motion: reduce){
    .js-motion *{ animation:none !important; transition:none !important; }
    .js-motion [data-rv]{ opacity:1 !important; transform:none !important; }
}
@media (prefers-reduced-motion: no-preference){
    /* ── Hero entrance choreography (plays on load) ── */
    .js-motion .hero-badge,.js-motion .hero-h1,.js-motion .hero-p,
    .js-motion .hero-ctas,.js-motion .trust-row,.js-motion .hero-right{
        opacity:0; animation:vsHeroIn .9s cubic-bezier(.16,1,.3,1) both;
    }
    .js-motion .hero-h1{ animation-delay:.10s }
    .js-motion .hero-p{ animation-delay:.20s }
    .js-motion .hero-ctas{ animation-delay:.30s }
    .js-motion .trust-row{ animation-delay:.40s }
    .js-motion .hero-right{ animation-duration:1.1s; animation-delay:.18s }
    @keyframes vsHeroIn{ from{opacity:0;transform:translate3d(0,24px,0)} to{opacity:1;transform:none} }

    /* ── Scroll-reveal base (hidden until observed) ── */
    .js-motion [data-rv]{
        opacity:0; transform:translate3d(0,26px,0);
        transition:opacity .72s cubic-bezier(.16,1,.3,1),
                   transform .72s cubic-bezier(.16,1,.3,1);
        transition-delay:calc(var(--rv-i,0) * 70ms);
    }
    .js-motion [data-rv="scale"]{ transform:translate3d(0,26px,0) scale(.965) }
    .js-motion [data-rv="left"]{ transform:translate3d(-32px,0,0) }
    .js-motion [data-rv="right"]{ transform:translate3d(32px,0,0) }
    .js-motion [data-rv].vs-in{ opacity:1; transform:none }

    /* ── Card hover micro-physics (tinted, transform-based) ── */
    .js-motion .feat-card,.js-motion .mod-tile,.js-motion .price-card,.js-motion .step-box{
        transition:transform .45s cubic-bezier(.16,1,.3,1),
                   box-shadow .45s cubic-bezier(.16,1,.3,1),
                   opacity .72s cubic-bezier(.16,1,.3,1),
                   border-color .3s ease;
        will-change:transform;
    }
    .js-motion .feat-card:hover,.js-motion .mod-tile:hover,.js-motion .price-card:hover{
        transform:translate3d(0,-7px,0);
        box-shadow:0 26px 52px -28px rgba(16,26,54,.36);
    }
    .js-motion .step-box:hover{ transform:translate3d(0,-5px,0) }

    /* ── Spotlight border (cursor-tracked refraction edge) ── */
    .js-motion .vs-spot{ position:relative; isolation:isolate }
    .js-motion .vs-spot::after{
        content:''; position:absolute; inset:0; border-radius:inherit; padding:1.4px;
        background:radial-gradient(160px circle at var(--mx,50%) var(--my,50%),
            color-mix(in srgb, var(--navy,#26407a) 62%, transparent), transparent 62%);
        -webkit-mask:linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
        -webkit-mask-composite:xor; mask-composite:exclude;
        opacity:0; transition:opacity .35s ease; pointer-events:none; z-index:2;
    }
    .js-motion .vs-spot:hover::after{ opacity:1 }

    /* ── Magnetic CTA + nav underline grow ── */
    .js-motion .vs-mag{ transition:transform .4s cubic-bezier(.16,1,.3,1) }
    .js-motion .nav-links a{ position:relative }
    .js-motion .nav-links a::after{
        content:''; position:absolute; left:0; right:0; bottom:-6px; height:2px;
        background:var(--navy,#26407a); border-radius:2px;
        transform:scaleX(0); transform-origin:left;
        transition:transform .32s cubic-bezier(.16,1,.3,1);
    }
    .js-motion .nav-links a:hover::after{ transform:scaleX(1) }

    /* ── Stat numbers settle (paired with count-up JS) ── */
    .js-motion .stat-it{
        opacity:0; transform:translate3d(0,18px,0);
        transition:opacity .6s cubic-bezier(.16,1,.3,1), transform .6s cubic-bezier(.16,1,.3,1);
        transition-delay:calc(var(--rv-i,0) * 90ms);
    }
    .js-motion .stat-it.vs-in{ opacity:1; transform:none }
}
</style>

{{-- ── Shared Top Bar + Navigation ──────────────────── --}}
@include('central.partials.landing-nav')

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

{{-- ── AI Showcase — the main selling point (CMS section key: 'ai') ── --}}
@if($ai)
<section class="ai-sec" id="ai">
    <style>
        .ai-sec{position:relative;overflow:hidden;color:#fff;padding:96px 0;
            background:radial-gradient(1100px 520px at 80% -12%, color-mix(in srgb, var(--orange,#F5A623) 28%, transparent), transparent 60%),
                       linear-gradient(160deg,var(--navy-dk,#1B5E3F) 0%,color-mix(in srgb,var(--navy,#2D6A4F) 82%, #111 18%) 54%,#153829 100%)}
        .ai-sec::before{content:'';position:absolute;inset:0;pointer-events:none;opacity:.45;z-index:1;
            background:radial-gradient(circle at 12% 28%,rgba(255,255,255,.06) 0 2px,transparent 3px),
                       radial-gradient(circle at 86% 62%,rgba(255,255,255,.05) 0 2px,transparent 3px);
            background-size:48px 48px}
        .ai-sec .container{position:relative;z-index:2}
        .ai-eyebrow{display:inline-flex;align-items:center;gap:9px;font-size:12.5px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#fff;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.16);padding:7px 14px;border-radius:999px}
        .ai-eyebrow .dot{width:8px;height:8px;border-radius:50%;background:#34d399;box-shadow:0 0 0 0 rgba(52,211,153,.7);animation:aiPulse 2.4s ease-out infinite}
        @keyframes aiPulse{70%{box-shadow:0 0 0 9px rgba(52,211,153,0)}100%{box-shadow:0 0 0 0 rgba(52,211,153,0)}}
        .ai-h2{font-size:clamp(30px,4.2vw,48px);font-weight:900;letter-spacing:-.03em;line-height:1.04;margin:22px 0 14px;max-width:16ch}
        .ai-h2 em{font-style:normal;color:var(--orange,#f59e0b)}
        .ai-sub{font-size:17px;line-height:1.75;color:rgba(255,255,255,.66);max-width:60ch}
        .ai-top{display:grid;grid-template-columns:1.02fr .98fr;gap:48px;align-items:center;margin-top:50px}
        .ai-chat{position:relative;border-radius:24px;padding:20px;backdrop-filter:blur(8px);
            background:linear-gradient(180deg,rgba(255,255,255,.10),rgba(255,255,255,.035));
            border:1px solid rgba(255,255,255,.14);
            box-shadow:0 34px 90px -34px rgba(0,0,0,.65),inset 0 1px 0 rgba(255,255,255,.16)}
        .ai-chat-hd{display:flex;align-items:center;gap:11px;padding-bottom:14px;border-bottom:1px solid rgba(255,255,255,.10);margin-bottom:16px}
        .ai-ava{width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,var(--navy,#2D6A4F),var(--orange,#F5A623));display:grid;place-items:center;font-size:17px;color:#fff}
        .ai-chat-hd b{font-size:14px}.ai-chat-hd small{font-size:12px;color:#34d399}
        .ai-bubble{max-width:88%;padding:12px 15px;border-radius:16px;font-size:14px;line-height:1.55;margin-bottom:12px;opacity:0;transform:translateY(12px)}
        .ai-chat.vs-in .ai-bubble{animation:aiBubble .6s cubic-bezier(.16,1,.3,1) forwards}
        .ai-bubble.user{margin-left:auto;background:var(--orange,#f59e0b);color:#1a1206;font-weight:600;border-bottom-right-radius:5px}
        .ai-bubble.bot{background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.10);border-bottom-left-radius:5px}
        .ai-chat.vs-in .b1{animation-delay:.15s}.ai-chat.vs-in .b2{animation-delay:.75s}.ai-chat.vs-in .b3{animation-delay:1.45s}
        @keyframes aiBubble{to{opacity:1;transform:none}}
        .ai-risk{display:flex;align-items:center;gap:10px;padding:9px 11px;border-radius:11px;background:rgba(255,255,255,.06);margin-top:9px;font-size:12.5px}
        .ai-risk .pill{margin-left:auto;font-size:10.5px;font-weight:800;padding:3px 9px;border-radius:999px}
        .pill.hi{background:rgba(239,68,68,.22);color:#fca5a5}.pill.md{background:rgba(245,158,11,.22);color:#fcd34d}
        .ai-cur{display:inline-block;width:2px;height:1em;background:#fff;margin-left:3px;vertical-align:-2px;animation:aiBlink 1s steps(2) infinite}
        @keyframes aiBlink{50%{opacity:0}}
        .ai-pts{list-style:none;display:grid;gap:13px;margin-top:18px}
        .ai-pts li{display:flex;gap:11px;align-items:flex-start;color:rgba(255,255,255,.8);font-size:15px;line-height:1.5}
        .ai-pts i{color:#34d399;margin-top:3px}
        .ai-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:58px}
        .ai-card{position:relative;border-radius:18px;padding:22px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);overflow:hidden;
            transition:transform .45s cubic-bezier(.16,1,.3,1),background .3s,border-color .3s}
        .js-motion .ai-card:hover{transform:translateY(-7px);background:rgba(255,255,255,.085);border-color:rgba(255,255,255,.22)}
        .ai-card .ic{width:42px;height:42px;border-radius:11px;display:grid;place-items:center;font-size:19px;margin-bottom:14px;background:linear-gradient(135deg,color-mix(in srgb,var(--orange,#F5A623) 26%, transparent),color-mix(in srgb,var(--navy,#2D6A4F) 30%, transparent));color:#FFD166}
        .ai-card h4{font-size:14.5px;font-weight:800;margin-bottom:6px}
        .ai-card p{font-size:12.5px;line-height:1.6;color:rgba(255,255,255,.6)}
        @media(max-width:900px){.ai-top{grid-template-columns:1fr;gap:32px}.ai-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:560px){.ai-grid{grid-template-columns:1fr}.ai-sec{padding:72px 0}}
    </style>
    @php
        $aiTitle = $ai?->title ?: 'AI in |every corner| of your school.';
        $aiParts = explode('|', $aiTitle);
        $aiSet = $ai?->settings ?? [];
        $aiPoints = $aiSet['points'] ?? ['Trained on your own policies & documents','Answers in seconds — in Nepali or English','Drafts notices, SMS and report remarks for you'];
        $aiCards = $ai?->items ?: [];
    @endphp
    <div class="container">
        <span class="ai-eyebrow" data-rv><span class="dot"></span>{{ $ai?->eyebrow ?: 'Built-in AI · Your unfair advantage' }}</span>
        <h2 class="ai-h2" data-rv>@if(count($aiParts) >= 3){{ $aiParts[0] }}<em>{{ $aiParts[1] }}</em>{{ $aiParts[2] }}@else{{ $aiTitle }}@endif</h2>
        <p class="ai-sub" data-rv>{{ $ai?->subtitle ?: 'Most school software just stores your data. '.$brandName.' works with it — drafting messages, writing report remarks, spotting risks, and answering questions across the entire platform.' }}</p>

        <div class="ai-top">
            <div class="ai-chat" data-rv="left">
                <div class="ai-chat-hd">
                    <div class="ai-ava"><i class="bi bi-stars"></i></div>
                    <div><b>{{ $brandName }} Copilot</b><br><small>● online</small></div>
                </div>
                <div class="ai-bubble user b1">{{ $aiSet['chat_question'] ?? 'Which students are at risk of dropping out this term?' }}</div>
                <div class="ai-bubble bot b2">Three students are showing warning signs this month:
                    <div class="ai-risk"><i class="bi bi-person-fill"></i> Aarav Sharma — attendance 61%, fees overdue <span class="pill hi">High</span></div>
                    <div class="ai-risk"><i class="bi bi-person-fill"></i> Sneha Karki — marks down 23% this exam <span class="pill md">Watch</span></div>
                </div>
                <div class="ai-bubble bot b3">Want me to draft a counsellor note to their parents?<span class="ai-cur"></span></div>
            </div>

            <div data-rv="right">
                <h3 style="font-size:23px;font-weight:800;letter-spacing:-.02em;margin-bottom:14px">{{ $aiSet['right_title'] ?? 'Ask in plain language. Act in one click.' }}</h3>
                <p style="color:rgba(255,255,255,.66);line-height:1.8">{{ $aiSet['right_text'] ?? "The Copilot understands your school's data — attendance, fees, exams, staff — and turns a question into an answer plus a ready-to-send action. No reports to dig through." }}</p>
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

{{-- ── How It Works ─────────────────────────────────── --}}
@if($steps)
<section class="section section-alt landing-dynamic" id="how-it-works" style="{{ $sectionStyle($steps, ['background'=>$landingTheme['page_bg']]) }}">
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
<section class="section section-alt landing-dynamic" id="pricing" style="{{ $sectionStyle($pricing, ['background'=>$landingTheme['page_bg']]) }}">
    <div class="container">
        <div class="sec-label">{{ $pricing?->eyebrow }}</div>
        <h2 class="sec-title">{{ $pricing?->title }}</h2>
        <p class="sec-sub">{{ $pricing?->subtitle }}</p>
    </div>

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
    @endphp

    <style>
        .price-carousel{position:relative;margin-top:46px;overflow:hidden;cursor:grab;touch-action:pan-y;
            -webkit-mask:linear-gradient(90deg,transparent,#000 5%,#000 95%,transparent);
                    mask:linear-gradient(90deg,transparent,#000 5%,#000 95%,transparent)}
        .price-carousel.grabbing{cursor:grabbing}
        .price-track{display:flex;gap:22px;width:max-content;padding:16px 24px}
        .price-carousel .price-card{flex:0 0 330px;width:330px;margin:0;user-select:none}
        .price-carousel .price-card *{user-select:none}
        .price-hint{display:flex;align-items:center;justify-content:center;gap:8px;margin-top:16px;color:var(--muted);font-size:13px;font-weight:600}
        .price-hint i{animation:phSwipe 1.8s ease-in-out infinite}
        @keyframes phSwipe{50%{transform:translateX(7px)}}
        @media(max-width:600px){.price-carousel .price-card{flex:0 0 282px;width:282px}}
    </style>

    <div class="price-carousel" id="priceCarousel">
        <div class="price-track" id="priceTrack">
            @foreach([0,1] as $dup)
                @foreach($pricingPlans as $i => $plan)
                @php
                    $pop = $recommendedId ? $plan->id === $recommendedId : $i === 1;
                    $currency = $plan->currency ?: 'NPR';
                    $interval = $plan->interval ? '/' . ($plan->interval === 'month' ? 'mo' : $plan->interval) : '';
                @endphp
                <div class="price-card {{ $pop ? 'pop' : '' }}" aria-hidden="{{ $dup ? 'true' : 'false' }}">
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
            @endforeach
        </div>
    </div>
    <div class="container"><div class="price-hint"><i class="bi bi-arrows-move"></i>Drag or swipe to explore plans</div></div>
</section>
<script>
(function () {
    const car = document.getElementById('priceCarousel'), track = document.getElementById('priceTrack');
    if (!car || !track) return;
    let half = 0, paused = false, dragging = false, startX = 0, startScroll = 0, moved = false;
    const measure = () => { half = track.scrollWidth / 2; };
    measure(); window.addEventListener('resize', measure);
    const wrap = () => { if (!half) return; if (car.scrollLeft >= half) car.scrollLeft -= half; else if (car.scrollLeft < 0) car.scrollLeft += half; };
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    (function tick() { if (!reduce && !paused && !dragging) { car.scrollLeft += 0.6; wrap(); } requestAnimationFrame(tick); })();
    car.addEventListener('mouseenter', () => paused = true);
    car.addEventListener('mouseleave', () => paused = false);
    car.addEventListener('pointerdown', e => { dragging = true; moved = false; car.classList.add('grabbing'); startX = e.clientX; startScroll = car.scrollLeft; try { car.setPointerCapture(e.pointerId); } catch (_) {} });
    car.addEventListener('pointermove', e => { if (!dragging) return; const dx = e.clientX - startX; if (Math.abs(dx) > 5) moved = true; car.scrollLeft = startScroll - dx; wrap(); });
    const end = () => { dragging = false; car.classList.remove('grabbing'); };
    car.addEventListener('pointerup', end);
    car.addEventListener('pointercancel', end);
    car.addEventListener('click', e => { if (moved) { e.preventDefault(); e.stopPropagation(); } }, true);
})();
</script>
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
<section class="split-sec landing-dynamic" id="register" style="{{ $sectionStyle($register, ['background'=>$landingTheme['page_bg']]) }}">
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

                    <div class="f-grp" style="display:flex;align-items:flex-start;gap:10px;">
                        <input type="checkbox" name="agree_terms" id="agree_terms" value="1"
                               {{ old('agree_terms') ? 'checked' : '' }} required
                               style="margin-top:4px;width:16px;height:16px;flex-shrink:0;">
                        <label for="agree_terms" style="font-size:13px;line-height:1.5;cursor:pointer;">
                            I have read and agree to the
                            <a href="{{ route('landing.terms') }}" target="_blank">Terms of Service</a> and
                            <a href="{{ route('landing.privacy') }}" target="_blank">Privacy Policy</a>,
                            and I am authorised to register this school. <span class="req">*</span>
                        </label>
                    </div>
                    @error('agree_terms')<div class="f-err">{{ $message }}</div>@enderror

                    <button type="submit" class="btn-submit">
                        <i class="bi bi-send-fill me-2"></i>Submit Registration Request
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
    document.getElementById('mainNav').classList.toggle('stuck', window.scrollY > 20);
}, { passive: true });

// ── Smooth scroll with 70px nav offset
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', function(e) {
        const t = document.querySelector(this.getAttribute('href'));
        if (t) { e.preventDefault(); window.scrollTo({ top: t.getBoundingClientRect().top + scrollY - 70, behavior: 'smooth' }); }
    });
});

// ════════════════════════════════════════════════════════════
// MOTION ENGINE — reveals, count-up, spotlight, magnetic CTA.
// IntersectionObserver only (no scroll listeners); transform/opacity only.
// ════════════════════════════════════════════════════════════
(function () {
    if (!document.documentElement.classList.contains('js-motion')) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    // 1 ── Tag reveal targets (headings + cards) with grouped stagger
    document.querySelectorAll('.sec-label, .sec-title, .sec-sub').forEach((el, i) => {
        el.setAttribute('data-rv', '');
        el.style.setProperty('--rv-i', i % 3);
    });
    [['.feat-card', 'scale'], ['.step-box', ''], ['.mod-tile', 'scale'], ['.price-card', 'scale']]
        .forEach(([sel, variant]) => {
            let prevParent = null, idx = 0;
            document.querySelectorAll(sel).forEach(card => {
                if (card.parentNode !== prevParent) { idx = 0; prevParent = card.parentNode; }
                card.setAttribute('data-rv', variant);
                card.style.setProperty('--rv-i', idx++);
                if (card.matches('.feat-card, .mod-tile, .price-card')) card.classList.add('vs-spot');
            });
        });

    // 2 ── Reveal observer (waterfall as each group enters)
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
    document.querySelectorAll('.stat-it').forEach(el => sio.observe(el));

    // 4 ── Spotlight cursor tracking on cards
    document.querySelectorAll('.vs-spot').forEach(card => {
        card.addEventListener('pointermove', e => {
            const r = card.getBoundingClientRect();
            card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            card.style.setProperty('--my', (e.clientY - r.top) + 'px');
        }, { passive: true });
    });

    // 5 ── Magnetic primary hero CTA (fine-pointer devices only)
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        document.querySelectorAll('.btn-hero-p').forEach(btn => {
            btn.classList.add('vs-mag');
            const S = 16;
            btn.addEventListener('pointermove', e => {
                const r = btn.getBoundingClientRect();
                const x = (e.clientX - r.left - r.width / 2) / (r.width / 2);
                const y = (e.clientY - r.top - r.height / 2) / (r.height / 2);
                btn.style.transform = `translate3d(${x * S}px, ${y * S}px, 0)`;
            }, { passive: true });
            btn.addEventListener('pointerleave', () => { btn.style.transform = ''; });
        });
    }
})();
</script>

</body>
</html>
