@php
    $__schoolName   = \App\Models\SiteSetting::get('school_name',  tenant('name') ?? 'School Portal');
    $__schoolMotto  = \App\Models\SiteSetting::get('school_motto', 'Excellence in Education');
    $__studentCount = \App\Models\User::where('user_type', 3)->count();
    $__teacherCount = \App\Models\User::where('user_type', 2)->count();
    $__classCount   = \App\Models\ClassModel::count();
    $__parts        = array_values(array_filter(explode(' ', $__schoolName)));
    $__initials     = strtoupper(
        substr($__parts[0] ?? 'S', 0, 1) .
        substr($__parts[count($__parts) - 1] ?? 'P', 0, 1)
    );
    $__loginBackgrounds = collect(json_decode(\App\Models\SiteSetting::get('login_background_images', '[]'), true) ?: [])
        ->filter(fn ($path) => is_string($path) && $path !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($path))
        ->values();
    $__loginBackgroundUrl = $__loginBackgrounds->isNotEmpty()
        ? url(Storage::url($__loginBackgrounds->random()))
        : null;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $__schoolName }} — Sign In</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:          #060c1a;
            --card-bg:     rgba(8, 16, 38, 0.72);
            --card-border: rgba(148, 163, 184, 0.1);
            --text-hi:     #f1f5f9;
            --text-mid:    #94a3b8;
            --text-lo:     #475569;
            --accent:      #38bdf8;
            --accent-dim:  rgba(56, 189, 248, 0.12);
            --blue:        #1d4ed8;
            --orange:      #f97316;
            --err:         #f87171;
            --ok:          #34d399;
            --r:           12px;
            --r-card:      24px;
        }

        html { scroll-behavior: smooth; }

        body {
            min-height: 100dvh;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, 'Helvetica Neue', sans-serif;
            background: var(--bg);
            color: var(--text-hi);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            overflow-x: hidden;
        }

        /* ─── Background orbs ─────────────────────────────────────────── */
        .bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
        }

        .bg-img {
            position: absolute;
            inset: 0;
            background-image: var(--login-bg-image);
            background-size: cover;
            background-position: center;
            filter: saturate(.92) brightness(.56);
            transform: scale(1.025);
        }

        .bg.has-img::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 1;
            background:
                linear-gradient(90deg, rgba(6,12,26,.94), rgba(6,12,26,.74) 48%, rgba(6,12,26,.88)),
                radial-gradient(circle at 50% 45%, rgba(14,165,233,.2), transparent 46%),
                radial-gradient(circle at 14% 12%, rgba(29,78,216,.34), transparent 34%);
        }

        .bg.has-img .orb {
            z-index: 2;
            opacity: .36;
            mix-blend-mode: screen;
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(110px);
            will-change: transform;
        }

        .o1 {
            width: 55vw; height: 55vw;
            max-width: 700px; max-height: 700px;
            background: radial-gradient(circle, rgba(29,78,216,.55) 0%, transparent 70%);
            top: -15%; left: -12%;
            animation: f1 22s ease-in-out infinite;
        }
        .o2 {
            width: 45vw; height: 45vw;
            max-width: 560px; max-height: 560px;
            background: radial-gradient(circle, rgba(14,165,233,.38) 0%, transparent 70%);
            top: 25%; right: -10%;
            animation: f2 28s ease-in-out infinite;
        }
        .o3 {
            width: 60vw; height: 60vw;
            max-width: 750px; max-height: 750px;
            background: radial-gradient(circle, rgba(49,46,129,.42) 0%, transparent 70%);
            bottom: -20%; left: 28%;
            animation: f3 34s ease-in-out infinite;
        }
        .o4 {
            width: 32vw; height: 32vw;
            max-width: 380px; max-height: 380px;
            background: radial-gradient(circle, rgba(194,65,12,.22) 0%, transparent 70%);
            top: 55%; left: 5%;
            animation: f4 19s ease-in-out infinite;
        }
        .o5 {
            width: 28vw; height: 28vw;
            max-width: 340px; max-height: 340px;
            background: radial-gradient(circle, rgba(6,182,212,.28) 0%, transparent 70%);
            top: 5%; right: 30%;
            animation: f5 26s ease-in-out infinite;
        }

        @keyframes f1 {
            0%,100% { transform: translate(0,0) scale(1); }
            33%      { transform: translate(5vw,-4vh) scale(1.07); }
            66%      { transform: translate(-3vw,6vh) scale(.93); }
        }
        @keyframes f2 {
            0%,100% { transform: translate(0,0) scale(1); }
            40%      { transform: translate(-6vw,4vh) scale(1.05); }
            70%      { transform: translate(4vw,-6vh) scale(.94); }
        }
        @keyframes f3 {
            0%,100% { transform: translate(0,0) scale(1); }
            25%      { transform: translate(4vw,-3vh) scale(1.04); }
            75%      { transform: translate(-4vw,3vh) scale(.96); }
        }
        @keyframes f4 {
            0%,100% { transform: translate(0,0) scale(1); }
            50%      { transform: translate(-5vw,-7vh) scale(1.1); }
        }
        @keyframes f5 {
            0%,100% { transform: translate(0,0) scale(1); }
            45%      { transform: translate(5vw,5vh) scale(1.06); }
        }

        /* Grain texture (fixed + pointer-events:none = no GPU repaint cost) */
        .grain {
            position: fixed;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            opacity: .03;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
            background-size: 180px 180px;
        }

        /* Subtle grid */
        .grid-lines {
            position: fixed;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(148,163,184,.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148,163,184,.035) 1px, transparent 1px);
            background-size: 64px 64px;
        }

        /* ─── Page layout ─────────────────────────────────────────────── */
        .page {
            position: relative;
            z-index: 10;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            padding-top: max(2rem, env(safe-area-inset-top));
            padding-bottom: max(2rem, env(safe-area-inset-bottom));
        }

        /* ─── Card ────────────────────────────────────────────────────── */
        .card {
            width: 100%;
            max-width: 432px;
            background: var(--card-bg);
            backdrop-filter: blur(28px) saturate(180%);
            -webkit-backdrop-filter: blur(28px) saturate(180%);
            border: 1px solid var(--card-border);
            border-radius: var(--r-card);
            box-shadow:
                0 0 0 1px rgba(255,255,255,.04) inset,
                0 1px 0 rgba(255,255,255,.08) inset,
                0 40px 80px rgba(0,0,0,.55),
                0 12px 28px rgba(0,0,0,.35);
            padding: 2.25rem 2rem 2rem;
            animation: cardIn .65s cubic-bezier(.16,1,.3,1) both;
        }

        @keyframes cardIn {
            from { opacity: 0; transform: translateY(32px) scale(.96); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* ─── Impersonation banner (inside card if active) ────────────── */
        .imp-banner {
            background: rgba(251,191,36,.08);
            border: 1px solid rgba(251,191,36,.25);
            border-radius: 10px;
            padding: .6rem .9rem;
            font-size: .75rem;
            color: #fbbf24;
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 1.25rem;
        }

        /* ─── Brand ───────────────────────────────────────────────────── */
        .brand {
            text-align: center;
            margin-bottom: 1.75rem;
            animation: fadeUp .5s .08s ease both;
        }

        .crest-wrap {
            position: relative;
            width: 68px;
            height: 68px;
            margin: 0 auto 1rem;
        }

        .crest-ring {
            position: absolute;
            inset: -6px;
            border-radius: 50%;
            border: 1.5px solid rgba(56,189,248,.3);
            animation: ringPulse 3s ease-in-out infinite;
        }

        @keyframes ringPulse {
            0%,100% { transform: scale(1); opacity: .4; }
            50%      { transform: scale(1.08); opacity: .9; }
        }

        .crest {
            width: 68px;
            height: 68px;
            border-radius: 18px;
            background: linear-gradient(140deg, rgba(29,78,216,.9) 0%, rgba(14,165,233,.7) 100%);
            border: 1px solid rgba(56,189,248,.28);
            box-shadow:
                inset 0 1px 0 rgba(255,255,255,.18),
                0 8px 24px rgba(29,78,216,.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: .03em;
        }

        .brand-name {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text-hi);
            letter-spacing: -.015em;
            margin-bottom: .2rem;
        }

        .brand-motto {
            font-size: .72rem;
            color: var(--text-lo);
            letter-spacing: .04em;
            font-weight: 400;
        }

        /* ─── Form heading ────────────────────────────────────────────── */
        .f-heading {
            margin-bottom: 1.5rem;
            animation: fadeUp .5s .14s ease both;
        }

        .f-heading h2 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-hi);
            letter-spacing: -.025em;
            margin-bottom: .22rem;
        }

        .f-heading p {
            font-size: .8rem;
            color: var(--text-mid);
        }

        /* ─── Fields ──────────────────────────────────────────────────── */
        .fld {
            margin-bottom: 1rem;
        }

        .fld:nth-child(1) { animation: fadeUp .5s .2s ease both; }
        .fld:nth-child(2) { animation: fadeUp .5s .26s ease both; }

        .fld label {
            display: block;
            font-size: .68rem;
            font-weight: 600;
            letter-spacing: .07em;
            text-transform: uppercase;
            color: var(--text-mid);
            margin-bottom: .4rem;
        }

        .inp-w { position: relative; }

        .inp-ico {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-lo);
            display: flex;
            align-items: center;
            pointer-events: none;
            transition: color .18s ease;
        }

        .inp-w:has(input:focus) .inp-ico { color: var(--accent); }

        .fld input {
            width: 100%;
            padding: 11px 42px 11px 40px;
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(148,163,184,.16);
            border-radius: var(--r);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, 'Helvetica Neue', sans-serif;
            font-size: .88rem;
            color: var(--text-hi);
            outline: none;
            transition:
                border-color .18s ease,
                box-shadow .18s ease,
                background .18s ease;
        }

        .fld input::placeholder { color: var(--text-lo); }

        .fld input:focus {
            border-color: rgba(56,189,248,.55);
            background: rgba(255,255,255,.065);
            box-shadow: 0 0 0 3px var(--accent-dim);
        }

        .pw-eye {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-lo);
            padding: 5px;
            display: flex;
            align-items: center;
            border-radius: 6px;
            transition: color .15s ease, background .15s ease;
        }
        .pw-eye:hover { color: var(--text-mid); background: rgba(255,255,255,.06); }

        .field-err {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: .71rem;
            color: var(--err);
            margin-top: .3rem;
        }

        /* ─── Meta row ────────────────────────────────────────────────── */
        .meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
            animation: fadeUp .5s .32s ease both;
        }

        .rem-label {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: .78rem;
            color: var(--text-mid);
            cursor: pointer;
            user-select: none;
        }

        .rem-label input[type="checkbox"] {
            width: 14px;
            height: 14px;
            accent-color: var(--accent);
            cursor: pointer;
        }

        .fp-link {
            font-size: .78rem;
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
            transition: opacity .15s;
        }
        .fp-link:hover { opacity: .7; }

        /* ─── Submit button ───────────────────────────────────────────── */
        .btn-submit {
            width: 100%;
            padding: 12px 20px;
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
            border: 1px solid rgba(56,189,248,.22);
            border-radius: var(--r);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, 'Helvetica Neue', sans-serif;
            font-size: .9rem;
            font-weight: 600;
            color: #fff;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: transform .15s cubic-bezier(.16,1,.3,1), box-shadow .18s ease;
            animation: fadeUp .5s .38s ease both;
        }

        .btn-submit::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(56,189,248,.18) 0%, transparent 60%);
            opacity: 0;
            transition: opacity .2s ease;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 28px rgba(29,78,216,.45);
        }
        .btn-submit:hover::after { opacity: 1; }
        .btn-submit:active { transform: translateY(0) scale(.98); box-shadow: none; }

        .btn-inner {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            position: relative;
            z-index: 1;
        }

        /* ─── Divider ─────────────────────────────────────────────────── */
        .divider {
            display: flex;
            align-items: center;
            gap: .7rem;
            margin: 1.4rem 0 1.2rem;
            animation: fadeUp .5s .44s ease both;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(148,163,184,.1);
        }
        .divider span {
            font-size: .63rem;
            letter-spacing: .09em;
            text-transform: uppercase;
            color: var(--text-lo);
        }

        /* ─── Stats ───────────────────────────────────────────────────── */
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border: 1px solid rgba(148,163,184,.1);
            border-radius: 14px;
            overflow: hidden;
            animation: fadeUp .5s .5s ease both;
        }

        .stat {
            padding: .85rem .4rem;
            text-align: center;
            border-right: 1px solid rgba(148,163,184,.1);
        }
        .stat:last-child { border-right: none; }

        .stat-n {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-hi);
            line-height: 1;
            margin-bottom: .22rem;
            font-variant-numeric: tabular-nums;
            letter-spacing: -.02em;
        }

        .stat-l {
            font-size: .6rem;
            font-weight: 600;
            letter-spacing: .07em;
            text-transform: uppercase;
            color: var(--text-lo);
        }

        /* ─── Toast system ────────────────────────────────────────────── */
        .toast-zone {
            position: fixed;
            top: 1.25rem;
            right: 1.25rem;
            z-index: 200;
            display: flex;
            flex-direction: column;
            gap: .5rem;
            max-width: 310px;
            pointer-events: none;
        }

        .toast {
            background: rgba(8, 16, 40, 0.94);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(148,163,184,.15);
            border-radius: 12px;
            padding: .8rem 1rem;
            font-size: .8rem;
            color: var(--text-hi);
            display: flex;
            align-items: flex-start;
            gap: 8px;
            box-shadow: 0 8px 24px rgba(0,0,0,.4);
            animation: toastIn .3s cubic-bezier(.16,1,.3,1) both;
            pointer-events: all;
        }

        .toast.err  { border-left: 3px solid var(--err); }
        .toast.ok   { border-left: 3px solid var(--ok); }
        .toast.info { border-left: 3px solid var(--accent); }

        @keyframes toastIn {
            from { opacity: 0; transform: translateX(14px) scale(.97); }
            to   { opacity: 1; transform: translateX(0) scale(1); }
        }

        /* ─── Shared keyframes ────────────────────────────────────────── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ─── Responsive ──────────────────────────────────────────────── */
        @media (max-width: 480px) {
            .card { padding: 2rem 1.5rem 1.75rem; border-radius: 20px; }
            .crest { width: 60px; height: 60px; font-size: 1.15rem; border-radius: 16px; }
            .crest-wrap { width: 60px; height: 60px; }
        }

        @media (max-width: 360px) {
            .card { padding: 1.75rem 1.25rem; }
            .stat-n { font-size: 1.1rem; }
        }
    </style>
</head>
<body>

{{-- Animated background --}}
<div class="bg {{ $__loginBackgroundUrl ? 'has-img' : '' }}"
     @if($__loginBackgroundUrl) style="--login-bg-image: url('{{ $__loginBackgroundUrl }}');" @endif
     aria-hidden="true">
    @if($__loginBackgroundUrl)
        <div class="bg-img"></div>
    @endif
    <div class="orb o1"></div>
    <div class="orb o2"></div>
    <div class="orb o3"></div>
    <div class="orb o4"></div>
    <div class="orb o5"></div>
</div>
<div class="grain" aria-hidden="true"></div>
<div class="grid-lines" aria-hidden="true"></div>

{{-- Toasts --}}
<div class="toast-zone" id="toastZone" role="region" aria-live="polite"></div>

{{-- Main --}}
<div class="page">
    <div class="card" role="main">

        {{-- Impersonation banner --}}
        @if(session('impersonating'))
            <div class="imp-banner">
                <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0zm4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4zm-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.029 10 8 10c-2.029 0-3.516.68-4.168 1.332-.678.678-.83 1.418-.832 1.664h10z"/></svg>
                Impersonation session active — {{ session('impersonating')['message'] ?? '' }}
            </div>
        @endif

        {{-- Brand --}}
        <div class="brand">
            <div class="crest-wrap">
                <div class="crest-ring"></div>
                <div class="crest">{{ $__initials }}</div>
            </div>
            <div class="brand-name">{{ $__schoolName }}</div>
            <div class="brand-motto">{{ $__schoolMotto }}</div>
        </div>

        {{-- Heading --}}
        <div class="f-heading">
            <h2>Welcome back</h2>
            <p>Sign in to access your school portal</p>
        </div>

        {{-- Login form --}}
        <form method="POST" action="{{ route('tenant.login.post') }}" novalidate>
            @csrf

            <div class="fld">
                <label for="e">Email or Student ID</label>
                <div class="inp-w">
                    <span class="inp-ico">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/></svg>
                    </span>
                    <input type="text" id="e" name="email"
                           value="{{ old('email') }}"
                           placeholder="you@school.edu or Student ID"
                           autocomplete="username"
                           required autofocus>
                </div>
                @error('email')
                    <div class="field-err" role="alert">
                        <svg width="12" height="12" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/><path d="M7.002 11a1 1 0 1 1 2 0 1 1 0 0 1-2 0zM7.1 4.995a.905.905 0 1 1 1.8 0l-.35 3.507a.55.55 0 0 1-1.1 0z"/></svg>
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <div class="fld">
                <label for="p">Password</label>
                <div class="inp-w">
                    <span class="inp-ico">
                        <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2m3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2"/></svg>
                    </span>
                    <input type="password" id="p" name="password"
                           placeholder="Your password"
                           autocomplete="current-password"
                           required>
                    <button type="button" class="pw-eye" id="eyeBtn"
                            onclick="togglePw()" title="Show / hide password"
                            aria-label="Toggle password visibility">
                        <svg id="eyeIco" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/></svg>
                    </button>
                </div>
                @error('password')
                    <div class="field-err" role="alert">
                        <svg width="12" height="12" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/><path d="M7.002 11a1 1 0 1 1 2 0 1 1 0 0 1-2 0zM7.1 4.995a.905.905 0 1 1 1.8 0l-.35 3.507a.55.55 0 0 1-1.1 0z"/></svg>
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <div class="meta-row">
                <label class="rem-label">
                    <input type="checkbox" name="remember" value="1">
                    Remember me
                </label>
                <a href="{{ route('tenant.password.request', ['subdomain' => tenant('subdomain')]) }}"
                   class="fp-link">Forgot password?</a>
            </div>

            <button type="submit" class="btn-submit">
                <span class="btn-inner">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                    Sign In
                </span>
            </button>
        </form>

        <div class="divider"><span>School at a glance</span></div>

        <div class="stats" aria-label="School statistics">
            <div class="stat">
                <div class="stat-n" id="sc1" data-target="{{ $__studentCount }}">0</div>
                <div class="stat-l">Students</div>
            </div>
            <div class="stat">
                <div class="stat-n" id="sc2" data-target="{{ $__teacherCount }}">0</div>
                <div class="stat-l">Faculty</div>
            </div>
            <div class="stat">
                <div class="stat-n" id="sc3" data-target="{{ $__classCount }}">0</div>
                <div class="stat-l">Classes</div>
            </div>
        </div>

    </div>
</div>

{{-- Flash messages → toasts --}}
@if ($errors->any())
<script>
document.addEventListener('DOMContentLoaded', function () {
    @foreach ($errors->all() as $err)
    showToast('err', @json($err));
    @endforeach
});
</script>
@endif

@if (session('success'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    showToast('ok', @json(session('success')));
});
</script>
@endif

@if (session('info'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    showToast('info', @json(session('info')));
});
</script>
@endif

<script>
/* ── Eye toggle ─────────────────────────────────────────────────── */
const EYE   = `<svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/></svg>`;
const EYEX  = `<svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="m10.79 12.912-1.614-1.615a3.5 3.5 0 0 1-4.474-4.474l-2.06-2.06C.938 6.278 0 8 0 8s3 5.5 8 5.5a7 7 0 0 0 2.79-.588M5.21 3.088A7 7 0 0 1 8 2.5c5 0 8 5.5 8 5.5s-.939 1.721-2.641 3.238l-2.062-2.062a3.5 3.5 0 0 0-4.474-4.474z"/><path d="M5.525 7.646a2.5 2.5 0 0 0 2.829 2.829zm4.95.708-2.829-2.83a2.5 2.5 0 0 1 2.829 2.829zm3.171 6-12-12 .708-.708 12 12z"/></svg>`;

let vis = false;
function togglePw() {
    const inp = document.getElementById('p');
    const btn = document.getElementById('eyeBtn');
    vis = !vis;
    inp.type = vis ? 'text' : 'password';
    btn.innerHTML = vis ? EYEX : EYE;
}

/* ── Counter ────────────────────────────────────────────────────── */
function counter(el, to, dur) {
    if (!el || to === 0) { if (el) el.textContent = '0'; return; }
    const t0 = performance.now();
    (function step(now) {
        const p = Math.min((now - t0) / dur, 1);
        el.textContent = Math.round(to * (1 - Math.pow(1 - p, 3))).toLocaleString();
        if (p < 1) requestAnimationFrame(step);
    })(t0);
}

window.addEventListener('DOMContentLoaded', function () {
    ['sc1','sc2','sc3'].forEach(function (id, i) {
        var el = document.getElementById(id);
        var to = parseInt((el && el.dataset.target) || 0, 10) || 0;
        setTimeout(function () { counter(el, to, 1300); }, 700 + i * 160);
    });
});

/* ── Toast ──────────────────────────────────────────────────────── */
const TICONS = {
    err:  `<svg width="14" height="14" fill="#f87171" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/><path d="M7.002 11a1 1 0 1 1 2 0 1 1 0 0 1-2 0zM7.1 4.995a.905.905 0 1 1 1.8 0l-.35 3.507a.55.55 0 0 1-1.1 0z"/></svg>`,
    ok:   `<svg width="14" height="14" fill="#34d399" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg>`,
    info: `<svg width="14" height="14" fill="#38bdf8" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/><path d="m8.93 6.588-2.29.287-.082.38.45.083c.294.07.352.176.288.469l-.738 3.468c-.194.897.105 1.319.808 1.319.545 0 1.178-.252 1.465-.598l.088-.416c-.2.176-.492.246-.686.246-.275 0-.375-.193-.304-.533zM9 4.5a1 1 0 1 1-2 0 1 1 0 0 1 2 0z"/></svg>`,
};

function showToast(type, msg) {
    var zone = document.getElementById('toastZone');
    if (!zone) return;
    var t = document.createElement('div');
    t.className = 'toast ' + (type || 'info');
    t.innerHTML = (TICONS[type] || '') + '<span>' + msg + '</span>';
    zone.appendChild(t);
    setTimeout(function () {
        t.style.transition = 'opacity .28s ease, transform .28s ease';
        t.style.opacity = '0';
        t.style.transform = 'translateX(10px)';
        setTimeout(function () { t.remove(); }, 300);
    }, 4500);
}
</script>
</body>
</html>
