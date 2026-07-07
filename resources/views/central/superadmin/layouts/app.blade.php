<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Shikshara Super Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    {{-- Alpine.js v3 — required for x-data / x-model / x-effect / x-show on edit forms --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sa: {
                            bg:      '#141E18',
                            border:  'rgba(241,239,232,0.12)',
                            teal:    '#1D9E75',
                            amber:   '#F5A623',
                            red:     '#f87171',
                            blue:    '#2D6A4F',
                            text:    '#F1EFE8',
                            muted:   '#A7A59D',
                            faint:   'rgba(255,255,255,0.04)',
                        }
                    },
                    fontFamily: {
                        sans: ['"Inter"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            /* Shikshara brand — deep-green dark shell with green + marigold accents
               (mirrors the landing site's dark footer / AI sections) */
            --bg:        #141E18;
            --glass:     rgba(28, 42, 34, 0.90);
            --glass-2:   rgba(36, 52, 43, 0.85);
            --border:    rgba(241, 239, 232, 0.12);
            --border-2:  rgba(241, 239, 232, 0.20);
            --teal:      #34C88E;
            --green:     #2D6A4F;
            --amber:     #F5A623;
            --blue:      #2D6A4F;
            --text:      #F1EFE8;
            --muted:     #A7A59D;
            --sidebar-w: 224px;
        }

        html, body { height: 100%; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
            overflow: hidden;
        }

        /* ─── Aurora background ──────────────────────────────────── */
        .aurora {
            position: fixed; inset: 0; z-index: 0;
            overflow: hidden; pointer-events: none;
        }

        .orb {
            position: absolute; border-radius: 50%;
            filter: blur(120px); will-change: transform;
        }

        .o1 {
            width: 60vw; height: 60vw; max-width: 800px; max-height: 800px;
            background: radial-gradient(circle, rgba(45,106,79,.22) 0%, transparent 70%);
            top: -20%; left: -15%;
            animation: f1 24s ease-in-out infinite;
        }
        .o2 {
            width: 45vw; height: 45vw; max-width: 580px; max-height: 580px;
            background: radial-gradient(circle, rgba(29,158,117,.12) 0%, transparent 70%);
            top: 20%; right: -10%;
            animation: f2 30s ease-in-out infinite;
        }
        .o3 {
            width: 55vw; height: 55vw; max-width: 700px; max-height: 700px;
            background: radial-gradient(circle, rgba(245,166,35,.12) 0%, transparent 70%);
            bottom: -20%; left: 30%;
            animation: f3 36s ease-in-out infinite;
        }
        .o4 {
            width: 30vw; height: 30vw; max-width: 360px; max-height: 360px;
            background: radial-gradient(circle, rgba(230,241,251,.06) 0%, transparent 70%);
            top: 60%; left: 5%;
            animation: f4 20s ease-in-out infinite;
        }
        .o5 {
            width: 25vw; height: 25vw; max-width: 320px; max-height: 320px;
            background: radial-gradient(circle, rgba(52,200,142,.10) 0%, transparent 70%);
            top: 5%; right: 28%;
            animation: f5 28s ease-in-out infinite;
        }

        @keyframes f1 { 0%,100%{transform:translate(0,0) scale(1)} 33%{transform:translate(4vw,-3vh) scale(1.06)} 66%{transform:translate(-2vw,5vh) scale(.94)} }
        @keyframes f2 { 0%,100%{transform:translate(0,0) scale(1)} 40%{transform:translate(-5vw,3vh) scale(1.05)} 70%{transform:translate(3vw,-5vh) scale(.95)} }
        @keyframes f3 { 0%,100%{transform:translate(0,0) scale(1)} 25%{transform:translate(3vw,-2vh) scale(1.04)} 75%{transform:translate(-3vw,2vh) scale(.96)} }
        @keyframes f4 { 0%,100%{transform:translate(0,0) scale(1)} 50%{transform:translate(-4vw,-6vh) scale(1.1)} }
        @keyframes f5 { 0%,100%{transform:translate(0,0) scale(1)} 45%{transform:translate(4vw,4vh) scale(1.06)} }

        .grain {
            position: fixed; inset: 0; z-index: 1; pointer-events: none; opacity: .025;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
            background-size: 180px 180px;
        }

        .grid-lines {
            position: fixed; inset: 0; z-index: 1; pointer-events: none;
            background-image:
                linear-gradient(rgba(148,163,184,.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148,163,184,.025) 1px, transparent 1px);
            background-size: 64px 64px;
        }

        /* ─── Layout shell ───────────────────────────────────────── */
        .shell {
            position: relative; z-index: 10;
            display: flex; height: 100vh; overflow: hidden;
        }

        /* ─── Sidebar ────────────────────────────────────────────── */
        .sidebar {
            width: var(--sidebar-w);
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            position: relative;
            background: var(--glass);
            backdrop-filter: blur(24px) saturate(180%);
            -webkit-backdrop-filter: blur(24px) saturate(180%);
            border-right: 1px solid var(--border);
            box-shadow:
                1px 0 0 rgba(255,255,255,.04) inset,
                4px 0 24px rgba(0,0,0,.3);
        }

        /* ─── Logo ───────────────────────────────────────────────── */
        .logo-bar {
            display: flex; align-items: center; gap: 10px;
            padding: 0 16px; height: 56px; flex-shrink: 0;
            border-bottom: 1px solid var(--border);
        }

        .logo-icon {
            width: 30px; height: 30px; border-radius: 10px;
            background: linear-gradient(150deg, #2D6A4F, #1B5E3F);
            border: 1px solid rgba(245,209,102,.30);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.18), 0 4px 12px rgba(45,106,79,.35);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }

        .logo-icon::before {
            content: '';
            width: 18px; height: 18px; border-radius: 999px;
            background:
                radial-gradient(circle at 50% 50%, #fff 0 4px, transparent 4px),
                radial-gradient(circle at 50% 7%, #fff 0 2.5px, transparent 2.5px),
                radial-gradient(circle at 86% 30%, #fff 0 2.5px, transparent 2.5px),
                radial-gradient(circle at 86% 70%, #fff 0 2.5px, transparent 2.5px),
                radial-gradient(circle at 50% 93%, #fff 0 2.5px, transparent 2.5px),
                radial-gradient(circle at 14% 70%, #fff 0 2.5px, transparent 2.5px),
                radial-gradient(circle at 14% 30%, #fff 0 2.5px, transparent 2.5px);
            border: 1px solid rgba(255,255,255,.9);
        }

        .logo-text { line-height: 1; }
        .logo-name { font-size: .82rem; font-weight: 700; color: var(--text); letter-spacing: -.02em; }
        .logo-role { font-size: .6rem; color: var(--muted); font-family: 'JetBrains Mono', monospace; margin-top: 2px; }

        /* ─── Nav ────────────────────────────────────────────────── */
        .nav-scroll {
            flex: 1; overflow-y: auto;
            padding: 10px 8px; scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,.08) transparent;
        }

        .nav-scroll::-webkit-scrollbar { width: 3px; }
        .nav-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,.08); border-radius: 2px; }

        .nav-section-label {
            padding: 14px 8px 5px;
            font-size: .58rem; font-weight: 500;
            letter-spacing: .12em; text-transform: uppercase;
            color: var(--muted); font-family: 'JetBrains Mono', monospace;
        }

        .nav-link {
            display: flex; align-items: center; gap: 9px;
            padding: 7px 10px; border-radius: 8px;
            font-size: .72rem; font-weight: 500;
            color: var(--muted);
            text-decoration: none;
            transition: background .15s ease, color .15s ease;
            border: 1px solid transparent;
        }

        .nav-link:hover {
            background: rgba(255,255,255,.05);
            color: var(--text);
            border-color: rgba(255,255,255,.06);
        }

        .nav-link.active {
            background: rgba(45,106,79,.24);
            color: #E7F4EC;
            border-color: rgba(52,200,142,.38);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.08);
        }

        .nav-link.active svg { color: var(--teal); }

        /* ─── User footer ────────────────────────────────────────── */
        .user-footer {
            padding: 10px;
            border-top: 1px solid var(--border);
            flex-shrink: 0;
        }

        .user-card {
            display: flex; align-items: center; gap: 9px;
            padding: 8px 10px; border-radius: 10px;
            background: rgba(255,255,255,.03);
            border: 1px solid var(--border);
        }

        .user-avatar {
            width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: .6rem; font-weight: 700; font-family: 'JetBrains Mono', monospace;
            background: rgba(45,106,79,.22);
            border: 1px solid rgba(245,209,102,.20);
            color: var(--teal);
        }

        .user-name { font-size: .72rem; font-weight: 600; color: var(--text); }
        .user-role { font-size: .58rem; color: var(--muted); font-family: 'JetBrains Mono', monospace; }

        /* ─── Main ───────────────────────────────────────────────── */
        .main {
            flex: 1; display: flex; flex-direction: column;
            min-width: 0; overflow: hidden;
        }

        /* ─── Topbar ─────────────────────────────────────────────── */
        .topbar {
            height: 56px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 28px;
            background: rgba(38,39,35,.88);
            backdrop-filter: blur(20px) saturate(160%);
            -webkit-backdrop-filter: blur(20px) saturate(160%);
            border-bottom: 1px solid var(--border);
            box-shadow: 0 1px 0 rgba(255,255,255,.04) inset;
            position: sticky; top: 0; z-index: 20;
        }

        .topbar-heading { font-size: .88rem; font-weight: 700; color: var(--text); letter-spacing: -.02em; }
        .topbar-sub { font-size: .62rem; color: var(--muted); font-family: 'JetBrains Mono', monospace; margin-top: 1px; }

        /* ─── Flash messages ─────────────────────────────────────── */
        .flash-ok {
            margin: 16px 28px 0;
            padding: 10px 14px;
            background: rgba(52,200,142,.08);
            border: 1px solid rgba(52,200,142,.2);
            border-radius: 10px;
            font-size: .75rem; color: var(--teal);
            display: flex; align-items: center; gap: 8px;
            backdrop-filter: blur(8px);
        }

        .flash-err {
            margin: 16px 28px 0;
            padding: 10px 14px;
            background: rgba(248,113,113,.08);
            border: 1px solid rgba(248,113,113,.2);
            border-radius: 10px;
            font-size: .75rem; color: var(--red);
            display: flex; align-items: center; gap: 8px;
            backdrop-filter: blur(8px);
        }

        /* ─── Content ────────────────────────────────────────────── */
        .content-scroll {
            flex: 1; overflow-y: auto; padding: 28px;
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,.08) transparent;
        }

        .content-scroll::-webkit-scrollbar { width: 4px; }
        .content-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,.08); border-radius: 2px; }

        /* ─── School picker inputs ───────────────────────────────── */
        .picker-input {
            width: 100%;
            background: rgba(255,255,255,.05);
            border: 1px solid var(--border);
            border-radius: 7px;
            padding: 6px 8px 6px 26px;
            font-size: .68rem; color: var(--text);
            outline: none;
            font-family: 'Inter', sans-serif;
            transition: border-color .15s, background .15s;
        }

        .picker-input:focus {
            border-color: rgba(52,200,142,.35);
            background: rgba(255,255,255,.07);
        }

        .picker-input::placeholder { color: var(--muted); }

        .picker-dropdown {
            position: absolute; top: calc(100% + 4px); left: 0; right: 0;
            background: rgba(38,39,35,.96);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-2);
            border-radius: 8px;
            max-height: 180px; overflow-y: auto;
            z-index: 999;
            box-shadow: 0 12px 32px rgba(0,0,0,.6);
        }

        .picker-option {
            padding: 7px 10px;
            font-size: .68rem; color: var(--text);
            cursor: pointer;
            border-bottom: 1px solid rgba(255,255,255,.04);
            transition: background .1s, color .1s;
        }

        .picker-option:hover { background: rgba(52,200,142,.08); color: var(--teal); }
        .picker-option:last-child { border-bottom: none; }

        .picker-selected {
            display: none;
            margin-top: 4px;
            padding: 6px 9px;
            background: rgba(52,200,142,.07);
            border: 1px solid rgba(52,200,142,.2);
            border-radius: 7px;
            align-items: center; justify-content: space-between; gap: 6px;
            backdrop-filter: blur(8px);
        }

        .imp-textarea {
            width: 100%;
            background: rgba(255,255,255,.05);
            border: 1px solid var(--border);
            border-radius: 7px;
            padding: 7px 9px;
            font-size: .68rem; color: var(--text);
            outline: none; resize: none;
            font-family: 'Inter', sans-serif; line-height: 1.5;
            transition: border-color .15s;
        }

        .imp-textarea:focus { border-color: rgba(245,166,35,.35); }
        .imp-textarea::placeholder { color: var(--muted); }

        .imp-btn {
            width: 100%; padding: 7px 10px;
            border-radius: 7px; font-size: .7rem; font-weight: 600;
            cursor: not-allowed;
            background: rgba(245,166,35,.06);
            border: 1px solid rgba(245,166,35,.15);
            color: rgba(245,166,35,.4);
            font-family: 'Outfit', sans-serif;
            transition: all .15s;
            display: flex; align-items: center; justify-content: center; gap: 6px;
        }

        /* ─── Badge pulse ────────────────────────────────────────── */
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.5} }

        /* ─── Scrollbar global ───────────────────────────────────── */
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,.08); border-radius: 2px; }

        /* ═══════════════════════════════════════════════════════════
           RESPONSIVE — off-canvas sidebar drawer on mobile
           ═══════════════════════════════════════════════════════════ */
        .menu-btn { display: none; }
        .nav-backdrop { display: none; }

        @media (max-width: 900px) {
            /* Sidebar becomes a slide-in drawer */
            .sidebar {
                position: fixed; top: 0; left: 0; height: 100dvh;
                width: min(82vw, 300px); z-index: 1000;
                transform: translateX(-100%);
                transition: transform .28s cubic-bezier(.4,0,.2,1);
                box-shadow: 8px 0 40px rgba(0,0,0,.55);
            }
            .shell.nav-open .sidebar { transform: translateX(0); }

            /* Dim backdrop behind the open drawer */
            .nav-backdrop {
                display: block; position: fixed; inset: 0; z-index: 900;
                background: rgba(0,0,0,.5);
                opacity: 0; pointer-events: none;
                transition: opacity .28s ease;
            }
            .shell.nav-open .nav-backdrop { opacity: 1; pointer-events: auto; }

            /* Hamburger toggle in the topbar */
            .menu-btn {
                display: flex; align-items: center; justify-content: center;
                width: 38px; height: 38px; flex-shrink: 0; padding: 0;
                border: 1px solid var(--border); border-radius: 10px;
                background: var(--glass); color: var(--text); cursor: pointer;
                -webkit-tap-highlight-color: transparent;
            }
            .menu-btn:active { transform: scale(.94); }
            .menu-btn svg { width: 18px; height: 18px; }

            /* Reclaim width for content */
            .topbar { padding: 0 14px; }
            .content-scroll { padding: 16px 14px; }
            .flash-ok, .flash-err { margin: 12px 14px 0; }

            /* Wide data tables: scroll sideways instead of clipping / squishing.
               (Covers the shared `rounded-xl overflow-hidden` + `w-full` table pattern.) */
            .content-scroll .rounded-xl.overflow-hidden { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .content-scroll table.w-full { min-width: 640px; }
            .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        }

        @media (max-width: 500px) {
            .topbar-sub { display: none; }              /* free up phone width */
            .topbar-heading { font-size: .82rem; }
        }
    </style>
    @stack('styles')
</head>
<body>

{{-- Aurora background --}}
<div class="aurora" aria-hidden="true">
    <div class="orb o1"></div>
    <div class="orb o2"></div>
    <div class="orb o3"></div>
    <div class="orb o4"></div>
    <div class="orb o5"></div>
</div>
<div class="grain"      aria-hidden="true"></div>
<div class="grid-lines" aria-hidden="true"></div>

<div class="shell">

    {{-- ══ SIDEBAR ══════════════════════════════════════════════════ --}}
    <aside class="sidebar">

        {{-- Logo --}}
        <div class="logo-bar">
            <div class="logo-icon" aria-hidden="true"></div>
            <div class="logo-text">
                <div class="logo-name">Shiksha<span style="color:#7B73D8">ra</span></div>
                <div class="logo-role">{{ auth('admin')->user()?->role ?? 'super_admin' }}</div>
            </div>
        </div>

        {{-- Nav --}}
        <nav class="nav-scroll">
            @php
                $__isSuperAdmin = auth('admin')->user()?->isSuperAdmin() ?? false;

                $nav = [
                    'Platform' => [
                        ['route' => 'superadmin.dashboard', 'label' => 'Dashboard',
                         'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                    ],
                    'School Subscription' => [
                        ['route' => 'superadmin.subscriptions.index',      'label' => 'Subscriptions',
                         'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                        ['route' => 'superadmin.subscriptions.transactions','label' => 'Pending Requests',
                         'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ['route' => 'superadmin.custom-domains.index',     'label' => 'Custom Domains',
                         'icon' => 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ['route' => 'superadmin.plans.index',              'label' => 'Plans', 'super_admin_only' => true,
                         'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                        ['route' => 'superadmin.addons.index',             'label' => 'Extra Add-ons', 'super_admin_only' => true,
                         'icon' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4'],
                        ['route' => 'superadmin.settings.index',           'label' => 'Settings', 'super_admin_only' => true,
                         'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
                        ['route' => 'superadmin.landing.index',            'label' => 'Landing Page', 'super_admin_only' => true,
                         'icon' => 'M4 5a2 2 0 012-2h12a2 2 0 012 2v14a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm4 2h8M8 11h8M8 15h5'],
                        ['route' => 'superadmin.landing.popups',           'label' => 'Popup Banner', 'super_admin_only' => true,
                         'icon' => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'],
                        ['route' => 'superadmin.contact.index',            'label' => 'Contact Page', 'super_admin_only' => true,
                         'badge' => \App\Models\ContactMessage::unread()->count() ?: null,
                         'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                    ],
                    'Management' => [
                        ['route' => 'superadmin.schools.index',       'label' => 'All Schools',
                         'icon' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z'],
                        ['route' => 'superadmin.search.index',        'label' => 'Global Search',
                         'icon' => 'M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z'],
                        ['route' => 'superadmin.module-access.index', 'label' => 'Module Access',
                         'icon' => 'M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z'],
                        ['route' => 'superadmin.registrations.index', 'label' => 'Registrations',
                         'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ['route' => 'superadmin.admins.index',        'label' => 'Admin Users', 'super_admin_only' => true,
                         'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
                        ['route' => 'superadmin.schools.create',      'label' => '+ New School', 'super_admin_only' => true,
                         'icon' => 'M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z'],
                    ],
                    'Quiz' => [
                        // type='group' tells the renderer to render a collapsible dropdown
                        [
                            'type'  => 'group',
                            'label' => 'Quiz Management',
                            'super_admin_only' => true,
                            'icon'  => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.546-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                            'children' => [
                                ['route' => 'superadmin.quiz.questions.index',    'label' => 'Question Bank',        'icon' => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.546-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                                ['route' => 'superadmin.quiz.questions.review',   'label' => 'Review Queue',         'icon' => 'M9 12l2 2 4-4m5 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                                ['route' => 'superadmin.quiz.curriculum.index',   'label' => 'Curriculum',           'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18s-3.332.477-4.5 1.253'],
                                ['route' => 'superadmin.quiz.competitions.index', 'label' => 'Global Championships', 'icon' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z'],
                                ['route' => 'superadmin.quiz.leaderboards.index', 'label' => 'Global Leaderboard',   'icon' => 'M3 13h4v8H3v-8zm7-6h4v14h-4V7zm7-4h4v18h-4V3z'],
                                ['route' => 'superadmin.quiz.anti-cheat.index',   'label' => 'Anti-Cheat',           'icon' => 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'],
                                ['route' => 'superadmin.quiz.analytics.index',    'label' => 'Analytics',            'icon' => 'M3 13h4v8H3v-8zm6-6h4v14H9V7zm6 4h4v10h-4V11z'],
                                ['route' => 'superadmin.quiz.readiness.index',    'label' => 'Readiness',            'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                            ],
                        ],
                    ],
                    'AI Control' => [
                        ['route' => 'superadmin.ai-usage.index',    'label' => 'AI Usage',
                         'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                        ['route' => 'superadmin.ai-policies.index', 'label' => 'AI Policies', 'super_admin_only' => true,
                         'icon' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4'],
                    ],
                    'System' => [
                        ['route' => 'superadmin.broadcasts.index', 'label' => 'Broadcasts', 'super_admin_only' => true,
                         'icon' => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'],
                        ['route' => 'superadmin.health',          'label' => 'System Health',
                         'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                    ],
                ];

                // Hide super-admin-only nav items (and any section left empty as a
                // result) from admins with the 'support' role.
                if (! $__isSuperAdmin) {
                    $nav = collect($nav)
                        ->map(fn ($items) => array_values(array_filter(
                            $items,
                            fn ($item) => ! ($item['super_admin_only'] ?? false)
                        )))
                        ->filter(fn ($items) => count($items) > 0)
                        ->all();
                }
            @endphp

            @foreach ($nav as $section => $items)
                <p class="nav-section-label">{{ $section }}</p>
                @foreach ($items as $item)
                    @if(($item['type'] ?? '') === 'group')
                        {{-- Collapsible dropdown group --}}
                        @php
                            $groupActive = collect($item['children'])->contains(fn($c) =>
                                request()->routeIs($c['route']) ||
                                request()->routeIs(str_replace('.index','.*',$c['route']))
                            );
                            $groupId = 'nav-group-' . Str::slug($item['label']);
                        @endphp
                        <div class="nav-group">
                            {{-- Use <div role="button"> — avoids <button> browser default styling conflicts --}}
                            <div role="button" tabindex="0"
                                onclick="toggleNavGroup('{{ $groupId }}')"
                                onkeydown="if(event.key==='Enter'||event.key===' ')toggleNavGroup('{{ $groupId }}')"
                                id="{{ $groupId }}-btn"
                                class="nav-link {{ $groupActive ? 'active' : '' }}"
                                style="cursor:pointer;user-select:none;">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                </svg>
                                <span style="flex:1">{{ $item['label'] }}</span>
                                <svg id="{{ $groupId }}-chevron"
                                    style="width:9px;height:9px;opacity:.6;flex-shrink:0;transition:transform .2s ease;{{ $groupActive ? 'transform:rotate(180deg)' : '' }}"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                            <div id="{{ $groupId }}"
                                 style="{{ $groupActive ? '' : 'display:none;' }}overflow:hidden;padding-left:10px;">
                                @foreach($item['children'] as $child)
                                    @php $childActive = request()->routeIs($child['route']) || request()->routeIs(str_replace('.index','.*',$child['route'])); @endphp
                                    <a href="{{ route($child['route']) }}"
                                       class="nav-link {{ $childActive ? 'active' : '' }}"
                                       style="font-size:.65rem;padding:4px 8px;">
                                        <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $child['icon'] }}" />
                                        </svg>
                                        {{ $child['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        @php $active = request()->routeIs($item['route']) || request()->routeIs(str_replace('.index','.*',$item['route'])); @endphp
                        <a href="{{ route($item['route']) }}" class="nav-link {{ $active ? 'active' : '' }}">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                            {{ $item['label'] }}
                            @php
                                $navBadge = ($item['route'] === 'superadmin.registrations.index')
                                    ? ($pendingRegistrationCount ?? 0)
                                    : ($item['badge'] ?? null);
                            @endphp
                            @if($navBadge)
                                <span class="ml-auto flex-shrink-0 font-mono font-bold"
                                    style="font-size:.55rem;padding:2px 6px;border-radius:20px;background:rgba(29,158,117,.15);color:#1D9E75;border:1px solid rgba(29,158,117,.3);animation:pulse 2s infinite">
                                    {{ $navBadge }}
                                </span>
                            @endif
                        </a>
                    @endif
                @endforeach
            @endforeach

            {{-- ── School Access ─────────────────────────────────── --}}
            {{-- Direct/ad-hoc impersonation is super_admin only (support staff use
                 the Support Requests approval flow instead, which has its own
                 audited entry point). --}}
            @if($__isSuperAdmin)
            <p class="nav-section-label">School Access</p>

            @php
                $saSchools = \App\Models\Tenant::select('id','name','subdomain')
                    ->where('status','active')->orderBy('name')->get();
            @endphp

            <div style="padding:0 4px;position:relative" id="sa-picker-wrap">

                {{-- Search input --}}
                <div style="position:relative">
                    <svg style="position:absolute;left:9px;top:50%;transform:translateY(-50%);width:11px;height:11px;color:#64748b;pointer-events:none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                    <input type="text" id="sa-search" autocomplete="off"
                        placeholder="Search active schools…"
                        onfocus="saOpenDropdown()"
                        oninput="saFilterSchools(this.value)"
                        onkeydown="saSearchKey(event)"
                        class="picker-input">
                </div>

                {{-- Selected display --}}
                <div id="sa-selected-display" class="picker-selected">
                    <span id="sa-selected-name" style="font-size:.68rem;color:var(--teal);font-weight:600;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"></span>
                    <button type="button" onclick="saClearPick()" style="background:none;border:none;color:var(--muted);cursor:pointer;padding:0;font-size:.7rem;line-height:1;flex-shrink:0" title="Clear">✕</button>
                </div>

                {{-- Dropdown --}}
                <div id="sa-dropdown" class="picker-dropdown" style="display:none">
                    @foreach($saSchools as $st)
                    <div class="picker-option sa-option" data-id="{{ $st->id }}" data-name="{{ $st->name }}"
                        onclick="saPickSchool('{{ $st->id }}','{{ addslashes($st->name) }}')">
                        <span style="display:block;font-weight:500">{{ $st->name }}</span>
                        <span style="font-size:.58rem;color:var(--muted);font-family:'JetBrains Mono',monospace">{{ $st->primaryDomain() }}</span>
                    </div>
                    @endforeach
                    <div id="sa-no-results" style="display:none;padding:10px;font-size:.65rem;color:var(--muted);text-align:center">No active schools match</div>
                </div>
            </div>

            <input type="hidden" id="sa-school-picker" value="">

            {{-- Reason + launch --}}
            <div id="sa-launch-btn" style="display:none;padding:6px 4px 0">
                <textarea id="sa-reason" class="imp-textarea" rows="2"
                    placeholder="Why are you entering? (min 10 chars)"
                    oninput="saCheckReason()"></textarea>
                <p style="font-size:.58rem;color:var(--muted);margin:3px 0 5px;font-family:'JetBrains Mono',monospace;padding:0 2px">e.g. "Troubleshooting fee report"</p>

                <button type="button" id="sa-imp-btn" onclick="saImpersonate()" disabled class="imp-btn">
                    <svg style="width:12px;height:12px;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    Enter School
                </button>
                <p style="font-size:.58rem;color:var(--muted);text-align:center;margin-top:4px;font-family:'JetBrains Mono',monospace">Session is logged &amp; auditable</p>
            </div>
            @endif

            {{-- Audit log --}}
            @php $active = request()->routeIs('superadmin.impersonation-logs'); @endphp
            <a href="{{ route('superadmin.impersonation-logs') }}" class="nav-link mt-1 {{ $active ? 'active' : '' }}">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                Audit Log
            </a>

            {{-- Support requests --}}
            @php
                $__pendingCount = \App\Models\ImpersonationRequest::pending()->count();
                $active = request()->routeIs('superadmin.support-requests');
            @endphp
            <a href="{{ route('superadmin.support-requests') }}" class="nav-link mt-0.5 {{ $active ? 'active' : '' }}">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                Support Requests
                @if($__pendingCount > 0)
                <span class="ml-auto flex-shrink-0 font-mono font-bold"
                    style="font-size:.55rem;padding:2px 6px;border-radius:20px;background:rgba(245,166,35,.15);color:#f5a623;border:1px solid rgba(245,166,35,.3);animation:pulse 2s infinite">
                    {{ $__pendingCount }}
                </span>
                @endif
            </a>

            {{-- Hidden form --}}
            <form id="sa-imp-form" method="POST" action="" style="display:none">
                @csrf
                <input type="hidden" id="sa-reason-input" name="reason">
            </form>

        </nav>

        {{-- User footer --}}
        <div class="user-footer">
            <div class="user-card">
                <div class="user-avatar">
                    {{ strtoupper(substr(auth('admin')->user()?->name ?? 'SA', 0, 2)) }}
                </div>
                <div style="flex:1;min-width:0">
                    <div class="user-name truncate">{{ auth('admin')->user()?->name }}</div>
                    <div class="user-role truncate">{{ auth('admin')->user()?->role }}</div>
                </div>
                <form method="POST" action="{{ route('superadmin.logout') }}">
                    @csrf
                    <button type="submit" title="Logout"
                        style="background:none;border:none;cursor:pointer;color:var(--muted);display:flex;align-items:center;padding:4px;border-radius:6px;transition:color .15s"
                        onmouseover="this.style.color='var(--red)'"
                        onmouseout="this.style.color='var(--muted)'">
                        <svg style="width:14px;height:14px" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- ══ MAIN ═══════════════════════════════════════════════════════ --}}
    {{-- Mobile drawer backdrop --}}
    <div class="nav-backdrop" onclick="closeSidebar()"></div>

    <div class="main">

        {{-- Topbar --}}
        <header class="topbar">
            <div style="display:flex;align-items:center;gap:12px;min-width:0">
                <button type="button" class="menu-btn" onclick="toggleSidebar()" aria-label="Open menu">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div style="min-width:0">
                    <div class="topbar-heading">@yield('heading', 'Dashboard')</div>
                    <div class="topbar-sub">@yield('subheading', 'shikshara platform control')</div>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:12px">
                @yield('actions')
                <a href="{{ url('/') }}" target="_blank"
                    style="font-size:.65rem;color:var(--muted);font-family:'JetBrains Mono',monospace;display:flex;align-items:center;gap:5px;text-decoration:none;transition:color .15s"
                    onmouseover="this.style.color='var(--text)'"
                    onmouseout="this.style.color='var(--muted)'">
                    <svg style="width:11px;height:11px" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                    view site
                </a>
            </div>
        </header>

        {{-- Flash messages --}}
        @if(session('success'))
            <div class="flash-ok">
                <svg style="width:14px;height:14px;flex-shrink:0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="flash-err">
                <svg style="width:14px;height:14px;flex-shrink:0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                {{ session('error') }}
            </div>
        @endif

        {{-- Content --}}
        <main class="content-scroll">
            @yield('content')
        </main>
    </div>

</div>

@stack('scripts')
<script>
/* ── Mobile sidebar drawer ── */
function toggleSidebar() { document.querySelector('.shell')?.classList.toggle('nav-open'); }
function closeSidebar()  { document.querySelector('.shell')?.classList.remove('nav-open'); }
document.addEventListener('DOMContentLoaded', function () {
    // Close the drawer after tapping any nav link
    document.querySelectorAll('.nav-scroll a').forEach(function (a) {
        a.addEventListener('click', closeSidebar);
    });
    // Close on Escape, and whenever we grow back to desktop width
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeSidebar(); });
    window.addEventListener('resize', function () { if (window.innerWidth > 900) closeSidebar(); });
});

/* ── Super Admin — Searchable School Picker & Impersonation ── */
function saOpenDropdown() {
    document.getElementById('sa-dropdown').style.display = 'block';
    saFilterSchools(document.getElementById('sa-search').value);
}

document.addEventListener('click', function(e) {
    const wrap = document.getElementById('sa-picker-wrap');
    if (wrap && !wrap.contains(e.target))
        document.getElementById('sa-dropdown').style.display = 'none';
});

function saFilterSchools(query) {
    const q = query.toLowerCase().trim();
    const opts = document.querySelectorAll('.sa-option');
    let visible = 0;
    opts.forEach(function(opt) {
        const name = (opt.dataset.name || '').toLowerCase();
        const domain = (opt.textContent || '').toLowerCase();
        const matches = !q || name.includes(q) || domain.includes(q);
        opt.style.display = matches ? 'block' : 'none';
        if (matches) visible++;
    });
    document.getElementById('sa-no-results').style.display = visible === 0 ? 'block' : 'none';
    document.getElementById('sa-dropdown').style.display = 'block';
}

function saSearchKey(e) {
    if (e.key === 'Escape') document.getElementById('sa-dropdown').style.display = 'none';
    if (e.key === 'Enter') {
        const first = document.querySelector('.sa-option:not([style*="none"])');
        if (first) first.click();
    }
}

function saPickSchool(id, name) {
    document.getElementById('sa-school-picker').value = id;
    document.getElementById('sa-search').value = '';
    document.getElementById('sa-search').style.display = 'none';
    const disp = document.getElementById('sa-selected-display');
    disp.style.display = 'flex';
    document.getElementById('sa-selected-name').textContent = name;
    document.getElementById('sa-dropdown').style.display = 'none';
    const wrap = document.getElementById('sa-launch-btn');
    if (wrap) wrap.style.display = 'block';
    const ta  = document.getElementById('sa-reason');
    const btn = document.getElementById('sa-imp-btn');
    if (ta)  ta.value = '';
    if (btn) saSetBtnState(btn, false);
    if (ta)  ta.focus();
}

function saClearPick() {
    document.getElementById('sa-school-picker').value = '';
    document.getElementById('sa-selected-display').style.display = 'none';
    document.getElementById('sa-search').style.display = 'block';
    document.getElementById('sa-search').value = '';
    document.getElementById('sa-search').focus();
    document.getElementById('sa-launch-btn').style.display = 'none';
    document.querySelectorAll('.sa-option').forEach(o => o.style.display = 'block');
    document.getElementById('sa-no-results').style.display = 'none';
}

function saCheckReason() {
    const ta  = document.getElementById('sa-reason');
    const btn = document.getElementById('sa-imp-btn');
    if (!ta || !btn) return;
    saSetBtnState(btn, ta.value.trim().length >= 10);
}

function saSetBtnState(btn, enabled) {
    btn.disabled = !enabled;
    if (enabled) {
        btn.style.cursor      = 'pointer';
        btn.style.background  = 'rgba(245,166,35,.14)';
        btn.style.borderColor = 'rgba(245,166,35,.4)';
        btn.style.color       = '#f5a623';
    } else {
        btn.style.cursor      = 'not-allowed';
        btn.style.background  = 'rgba(245,166,35,.06)';
        btn.style.borderColor = 'rgba(245,166,35,.15)';
        btn.style.color       = 'rgba(245,166,35,.4)';
    }
}

function saImpersonate() {
    const schoolId = document.getElementById('sa-school-picker')?.value;
    const reason   = document.getElementById('sa-reason')?.value?.trim();
    if (!schoolId || !reason || reason.length < 10) return;
    document.getElementById('sa-reason-input').value = reason;
    const form = document.getElementById('sa-imp-form');
    form.action = @json(url('/superadmin/schools')) + '/' + encodeURIComponent(schoolId) + '/impersonate';
    form.submit();
}

// ── Nav group dropdown toggle ─────────────────────────────────────────────
function toggleNavGroup(groupId) {
    const panel   = document.getElementById(groupId);
    const chevron = document.getElementById(groupId + '-chevron');

    if (!panel) return;

    const isOpen = panel.style.display !== 'none';

    if (isOpen) {
        panel.style.display = 'none';
        if (chevron) chevron.style.transform = '';
    } else {
        panel.style.display = '';
        if (chevron) chevron.style.transform = 'rotate(180deg)';
    }
}

// Auto-open any group containing the active page on load
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.nav-group').forEach(function (group) {
        const chevronEl = group.querySelector('[id$="-chevron"]');
        if (!chevronEl) return;
        const groupId = chevronEl.id.replace('-chevron', '');
        // Check if any child link is active
        const childLinks = group.querySelectorAll('a.nav-link');
        const hasActive  = Array.from(childLinks).some(function (a) {
            return a.classList.contains('active');
        });
        if (hasActive) {
            const p = document.getElementById(groupId);
            if (p) p.style.display = '';
            chevronEl.style.transform = 'rotate(180deg)';
        }
    });
});
</script>
</body>
</html>
