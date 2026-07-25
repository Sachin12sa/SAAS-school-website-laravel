@php
    $__schoolName = \App\Models\SiteSetting::get('school_name', tenant('name') ?? 'School Portal');
    $__parts      = array_values(array_filter(explode(' ', $__schoolName)));
    $__initials   = strtoupper(
        substr($__parts[0] ?? 'S', 0, 1) .
        substr($__parts[count($__parts) - 1] ?? 'P', 0, 1)
    );
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $__schoolName }} — Forgot Password</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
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
            --ok:          #34d399;
            --err:         #f87171;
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
        .bg { position: fixed; inset: 0; z-index: 0; overflow: hidden; }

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

        .grain {
            position: fixed; inset: 0; z-index: 1;
            pointer-events: none; opacity: .03;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
            background-size: 180px 180px;
        }

        .grid-lines {
            position: fixed; inset: 0; z-index: 1; pointer-events: none;
            background-image:
                linear-gradient(rgba(148,163,184,.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148,163,184,.035) 1px, transparent 1px);
            background-size: 64px 64px;
        }

        /* ─── Page layout ─────────────────────────────────────────────── */
        .page {
            position: relative; z-index: 10;
            min-height: 100dvh;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            padding: 2rem 1rem;
            padding-top: max(2rem, env(safe-area-inset-top));
            padding-bottom: max(2rem, env(safe-area-inset-bottom));
        }

        /* ─── Card ────────────────────────────────────────────────────── */
        .card {
            width: 100%; max-width: 432px;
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

        /* ─── Brand ───────────────────────────────────────────────────── */
        .brand {
            text-align: center;
            margin-bottom: 1.75rem;
            animation: fadeUp .5s .08s ease both;
        }

        .icon-wrap {
            position: relative;
            width: 72px; height: 72px;
            margin: 0 auto 1rem;
        }

        .icon-ring {
            position: absolute; inset: -7px;
            border-radius: 50%;
            border: 1.5px solid rgba(56,189,248,.3);
            animation: ringPulse 3s ease-in-out infinite;
        }

        .icon-ring-2 {
            position: absolute; inset: -14px;
            border-radius: 50%;
            border: 1px solid rgba(56,189,248,.12);
            animation: ringPulse 3s ease-in-out infinite reverse;
        }

        @keyframes ringPulse {
            0%,100% { transform: scale(1); opacity: .4; }
            50%      { transform: scale(1.08); opacity: .9; }
        }

        .icon-box {
            width: 72px; height: 72px;
            border-radius: 20px;
            background: linear-gradient(140deg, rgba(29,78,216,.9) 0%, rgba(14,165,233,.7) 100%);
            border: 1px solid rgba(56,189,248,.28);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.18), 0 8px 24px rgba(29,78,216,.4);
            display: flex; align-items: center; justify-content: center;
        }

        .icon-box svg { color: #fff; }

        .brand-name {
            font-size: 1.05rem; font-weight: 700;
            color: var(--text-hi); letter-spacing: -.015em;
            margin-bottom: .2rem;
        }

        .brand-sub {
            font-size: .75rem; color: var(--text-lo);
            letter-spacing: .04em; font-weight: 400;
        }

        /* ─── Heading ─────────────────────────────────────────────────── */
        .f-heading {
            margin-bottom: 1.5rem;
            animation: fadeUp .5s .14s ease both;
        }

        .f-heading h2 {
            font-size: 1.3rem; font-weight: 700;
            color: var(--text-hi); letter-spacing: -.025em;
            margin-bottom: .22rem;
        }

        .f-heading p { font-size: .8rem; color: var(--text-mid); line-height: 1.55; }

        /* ─── Flash messages ──────────────────────────────────────────── */
        .flash-ok {
            display: flex; align-items: flex-start; gap: 9px;
            background: rgba(52,211,153,.08);
            border: 1px solid rgba(52,211,153,.25);
            border-radius: var(--r);
            padding: .75rem .9rem;
            margin-bottom: 1.1rem;
            font-size: .8rem; color: #34d399; line-height: 1.5;
            animation: fadeUp .4s ease both;
        }

        /* ─── Fields ──────────────────────────────────────────────────── */
        .fld { margin-bottom: 1rem; animation: fadeUp .5s .2s ease both; }

        .fld label {
            display: block; font-size: .68rem; font-weight: 600;
            letter-spacing: .07em; text-transform: uppercase;
            color: var(--text-mid); margin-bottom: .4rem;
        }

        .inp-w { position: relative; }

        .inp-ico {
            position: absolute; left: 13px; top: 50%;
            transform: translateY(-50%);
            color: var(--text-lo);
            display: flex; align-items: center;
            pointer-events: none;
            transition: color .18s ease;
        }

        .inp-w:has(input:focus) .inp-ico { color: var(--accent); }

        .fld input {
            width: 100%;
            padding: 11px 14px 11px 40px;
            background: rgba(15,23,42,.65);
            border: 1px solid rgba(100,116,139,.22);
            border-radius: var(--r);
            color: var(--text-hi);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, 'Helvetica Neue', sans-serif;
            font-size: .92rem;
            outline: none;
            transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
        }

        .fld input::placeholder { color: var(--text-lo); }

        .fld input:focus {
            border-color: rgba(56,189,248,.45);
            background: rgba(15,23,42,.85);
            box-shadow: 0 0 0 3px rgba(56,189,248,.1);
        }

        .field-err {
            font-size: .72rem; color: var(--err);
            margin-top: .3rem; display: flex; align-items: center; gap: 5px;
        }

        /* ─── Submit button ───────────────────────────────────────────── */
        .btn-primary {
            width: 100%; padding: 12px;
            background: linear-gradient(135deg, var(--blue) 0%, #0284c7 100%);
            border: 1px solid rgba(56,189,248,.2);
            border-radius: var(--r);
            color: #fff;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, 'Helvetica Neue', sans-serif;
            font-size: .94rem; font-weight: 600;
            letter-spacing: .015em;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: opacity .2s ease, transform .15s ease, box-shadow .2s ease;
            box-shadow: 0 4px 14px rgba(29,78,216,.35);
            animation: fadeUp .5s .27s ease both;
        }

        .btn-primary:hover {
            opacity: .92;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(29,78,216,.45);
        }

        .btn-primary:active { transform: scale(.98) translateY(0); }

        /* ─── Info note ───────────────────────────────────────────────── */
        .info-note {
            margin-top: .9rem;
            padding: .7rem .85rem;
            background: rgba(56,189,248,.06);
            border: 1px solid rgba(56,189,248,.12);
            border-radius: var(--r);
            font-size: .75rem; color: var(--text-mid); line-height: 1.6;
            display: flex; gap: 8px; align-items: flex-start;
            animation: fadeUp .5s .34s ease both;
        }

        .info-note svg { flex-shrink: 0; margin-top: 2px; color: var(--accent); }

        /* ─── Divider ─────────────────────────────────────────────────── */
        .divider {
            display: flex; align-items: center; gap: .65rem;
            margin: 1.4rem 0;
            animation: fadeUp .5s .38s ease both;
        }

        .divider::before, .divider::after {
            content: ''; flex: 1; height: 1px;
            background: rgba(100,116,139,.2);
        }

        .divider span { font-size: .68rem; color: var(--text-lo); letter-spacing: .06em; }

        /* ─── Footer ──────────────────────────────────────────────────── */
        .card-footer {
            text-align: center;
            animation: fadeUp .5s .42s ease both;
        }

        .card-footer a {
            font-size: .82rem; color: var(--accent);
            text-decoration: none; font-weight: 500;
            display: inline-flex; align-items: center; gap: 5px;
            transition: opacity .15s ease;
        }

        .card-footer a:hover { opacity: .75; }

        .page-footer {
            margin-top: 1.5rem;
            font-size: .68rem; color: var(--text-lo);
            text-align: center; letter-spacing: .04em;
            animation: fadeUp .5s .48s ease both;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ─── Mobile ──────────────────────────────────────────────────── */
        @media (max-width: 480px) {
            .card { padding: 1.75rem 1.35rem 1.5rem; border-radius: 18px; }
            .f-heading h2 { font-size: 1.15rem; }
            .icon-wrap { width: 60px; height: 60px; }
            .icon-box { width: 60px; height: 60px; border-radius: 16px; }
        }

        @media (max-width: 360px) {
            .card { padding: 1.5rem 1rem 1.25rem; }
        }
    </style>
</head>
<body>

<div class="bg" aria-hidden="true">
    <div class="orb o1"></div>
    <div class="orb o2"></div>
    <div class="orb o3"></div>
    <div class="orb o4"></div>
    <div class="orb o5"></div>
</div>
<div class="grain" aria-hidden="true"></div>
<div class="grid-lines" aria-hidden="true"></div>

<main class="page">
    <div class="card">

        <!-- Brand -->
        <div class="brand">
            <div class="icon-wrap">
                <div class="icon-ring"></div>
                <div class="icon-ring-2"></div>
                <div class="icon-box">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="4" width="20" height="16" rx="2"/>
                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                    </svg>
                </div>
            </div>
            <div class="brand-name">{{ $__schoolName }}</div>
            <div class="brand-sub">Password Recovery</div>
        </div>

        <!-- Heading -->
        <div class="f-heading">
            <h2>Forgot your password?</h2>
            <p>Enter your email and we'll send you a secure reset link right away.</p>
        </div>

        <!-- Success flash -->
        @if(session('success'))
            <div class="flash-ok">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:1px">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Form -->
        <form method="POST" action="{{ route('tenant.password.email', ['subdomain' => tenant('subdomain')]) }}" novalidate>
            @csrf

            <div class="fld">
                <label for="fpEmail">Email address</label>
                <div class="inp-w">
                    <span class="inp-ico">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="4" width="20" height="16" rx="2"/>
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                        </svg>
                    </span>
                    <input
                        type="email"
                        id="fpEmail"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="you@school.edu"
                        autocomplete="email"
                        required
                        autofocus
                    >
                </div>
                @error('email')
                    <div class="field-err">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <button type="submit" class="btn-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                </svg>
                Send Reset Link
            </button>

            <div class="info-note">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <span>If an account with that email exists, a link will arrive within a minute. Check your spam folder too.</span>
            </div>
        </form>

        <div class="divider"><span>or</span></div>

        <div class="card-footer">
            <a href="{{ route('tenant.login') }}">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
                </svg>
                Back to Sign In
            </a>
        </div>

    </div>

    <div class="page-footer">
        {{ $__schoolName }} &nbsp;&middot;&nbsp; {{ date('Y') }}
    </div>
</main>

</body>
</html>
