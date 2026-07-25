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
    <title>{{ $__schoolName }} — Reset Password</title>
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
            position: absolute; border-radius: 50%;
            filter: blur(110px); will-change: transform;
        }

        .o1 {
            width: 55vw; height: 55vw; max-width: 700px; max-height: 700px;
            background: radial-gradient(circle, rgba(29,78,216,.55) 0%, transparent 70%);
            top: -15%; left: -12%; animation: f1 22s ease-in-out infinite;
        }
        .o2 {
            width: 45vw; height: 45vw; max-width: 560px; max-height: 560px;
            background: radial-gradient(circle, rgba(14,165,233,.38) 0%, transparent 70%);
            top: 25%; right: -10%; animation: f2 28s ease-in-out infinite;
        }
        .o3 {
            width: 60vw; height: 60vw; max-width: 750px; max-height: 750px;
            background: radial-gradient(circle, rgba(49,46,129,.42) 0%, transparent 70%);
            bottom: -20%; left: 28%; animation: f3 34s ease-in-out infinite;
        }
        .o4 {
            width: 32vw; height: 32vw; max-width: 380px; max-height: 380px;
            background: radial-gradient(circle, rgba(194,65,12,.22) 0%, transparent 70%);
            top: 55%; left: 5%; animation: f4 19s ease-in-out infinite;
        }
        .o5 {
            width: 28vw; height: 28vw; max-width: 340px; max-height: 340px;
            background: radial-gradient(circle, rgba(6,182,212,.28) 0%, transparent 70%);
            top: 5%; right: 30%; animation: f5 26s ease-in-out infinite;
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
            position: fixed; inset: 0; z-index: 1; pointer-events: none; opacity: .03;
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

        /* ─── Page ────────────────────────────────────────────────────── */
        .page {
            position: relative; z-index: 10; min-height: 100dvh;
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
        .brand { text-align: center; margin-bottom: 1.75rem; animation: fadeUp .5s .08s ease both; }

        .icon-wrap { position: relative; width: 72px; height: 72px; margin: 0 auto 1rem; }

        .icon-ring {
            position: absolute; inset: -7px; border-radius: 50%;
            border: 1.5px solid rgba(56,189,248,.3);
            animation: ringPulse 3s ease-in-out infinite;
        }
        .icon-ring-2 {
            position: absolute; inset: -14px; border-radius: 50%;
            border: 1px solid rgba(56,189,248,.12);
            animation: ringPulse 3s ease-in-out infinite reverse;
        }

        @keyframes ringPulse {
            0%,100% { transform: scale(1); opacity: .4; }
            50%      { transform: scale(1.08); opacity: .9; }
        }

        .icon-box {
            width: 72px; height: 72px; border-radius: 20px;
            background: linear-gradient(140deg, rgba(29,78,216,.9) 0%, rgba(14,165,233,.7) 100%);
            border: 1px solid rgba(56,189,248,.28);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.18), 0 8px 24px rgba(29,78,216,.4);
            display: flex; align-items: center; justify-content: center;
        }

        .icon-box svg { color: #fff; }

        .brand-name { font-size: 1.05rem; font-weight: 700; color: var(--text-hi); letter-spacing: -.015em; margin-bottom: .2rem; }
        .brand-sub { font-size: .75rem; color: var(--text-lo); letter-spacing: .04em; font-weight: 400; }

        /* ─── Heading ─────────────────────────────────────────────────── */
        .f-heading { margin-bottom: 1.5rem; animation: fadeUp .5s .14s ease both; }
        .f-heading h2 { font-size: 1.3rem; font-weight: 700; color: var(--text-hi); letter-spacing: -.025em; margin-bottom: .22rem; }
        .f-heading p { font-size: .8rem; color: var(--text-mid); line-height: 1.55; }

        /* ─── Fields ──────────────────────────────────────────────────── */
        .fld { margin-bottom: 1rem; }
        .fld:nth-child(1) { animation: fadeUp .5s .2s ease both; }
        .fld:nth-child(2) { animation: fadeUp .5s .25s ease both; }
        .fld:nth-child(3) { animation: fadeUp .5s .3s ease both; }

        .fld label {
            display: block; font-size: .68rem; font-weight: 600;
            letter-spacing: .07em; text-transform: uppercase;
            color: var(--text-mid); margin-bottom: .4rem;
        }

        .inp-w { position: relative; }

        .inp-ico {
            position: absolute; left: 13px; top: 50%;
            transform: translateY(-50%);
            color: var(--text-lo); display: flex; align-items: center;
            pointer-events: none; transition: color .18s ease;
        }

        .inp-w:has(input:focus) .inp-ico { color: var(--accent); }

        .fld input {
            width: 100%;
            padding: 11px 42px 11px 40px;
            background: rgba(15,23,42,.65);
            border: 1px solid rgba(100,116,139,.22);
            border-radius: var(--r);
            color: var(--text-hi);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, 'Helvetica Neue', sans-serif; font-size: .92rem;
            outline: none;
            transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
        }

        .fld input::placeholder { color: var(--text-lo); }

        .fld input:focus {
            border-color: rgba(56,189,248,.45);
            background: rgba(15,23,42,.85);
            box-shadow: 0 0 0 3px rgba(56,189,248,.1);
        }

        /* eye toggle */
        .eye-btn {
            position: absolute; right: 11px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
            color: var(--text-lo); padding: 4px;
            display: flex; align-items: center;
            transition: color .18s ease; border-radius: 6px;
        }
        .eye-btn:hover { color: var(--text-mid); }

        /* strength bar */
        .strength-bar { display: flex; gap: 3px; margin-top: .4rem; height: 3px; }
        .seg { flex: 1; border-radius: 2px; background: rgba(100,116,139,.2); transition: background .25s ease; }

        .field-err { font-size: .72rem; color: var(--err); margin-top: .3rem; display: flex; align-items: center; gap: 5px; }

        /* ─── Password tips ───────────────────────────────────────────── */
        .pw-tips {
            display: grid; grid-template-columns: 1fr 1fr; gap: .3rem .5rem;
            margin-bottom: 1rem;
            animation: fadeUp .5s .32s ease both;
        }

        .pw-tip {
            display: flex; align-items: center; gap: 5px;
            font-size: .7rem; color: var(--text-lo);
        }

        .pw-tip svg { flex-shrink: 0; }
        .pw-tip.ok { color: var(--ok); }
        .pw-tip.ok svg { color: var(--ok); }

        /* ─── Submit ──────────────────────────────────────────────────── */
        .btn-primary {
            width: 100%; padding: 12px;
            background: linear-gradient(135deg, var(--blue) 0%, #0284c7 100%);
            border: 1px solid rgba(56,189,248,.2);
            border-radius: var(--r);
            color: #fff; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, 'Helvetica Neue', sans-serif;
            font-size: .94rem; font-weight: 600; letter-spacing: .015em;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: opacity .2s ease, transform .15s ease, box-shadow .2s ease;
            box-shadow: 0 4px 14px rgba(29,78,216,.35);
            animation: fadeUp .5s .36s ease both;
        }
        .btn-primary:hover { opacity: .92; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(29,78,216,.45); }
        .btn-primary:active { transform: scale(.98) translateY(0); }

        /* ─── Divider / footer ────────────────────────────────────────── */
        .divider {
            display: flex; align-items: center; gap: .65rem;
            margin: 1.4rem 0; animation: fadeUp .5s .4s ease both;
        }
        .divider::before,.divider::after { content: ''; flex: 1; height: 1px; background: rgba(100,116,139,.2); }
        .divider span { font-size: .68rem; color: var(--text-lo); letter-spacing: .06em; }

        .card-footer { text-align: center; animation: fadeUp .5s .44s ease both; }
        .card-footer a {
            font-size: .82rem; color: var(--accent); text-decoration: none;
            font-weight: 500; display: inline-flex; align-items: center; gap: 5px;
            transition: opacity .15s ease;
        }
        .card-footer a:hover { opacity: .75; }

        .page-footer { margin-top: 1.5rem; font-size: .68rem; color: var(--text-lo); text-align: center; letter-spacing: .04em; animation: fadeUp .5s .5s ease both; }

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
            .pw-tips { grid-template-columns: 1fr; }
        }
        @media (max-width: 360px) { .card { padding: 1.5rem 1rem 1.25rem; } }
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
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                </div>
            </div>
            <div class="brand-name">{{ $__schoolName }}</div>
            <div class="brand-sub">Set New Password</div>
        </div>

        <!-- Heading -->
        <div class="f-heading">
            <h2>Choose a new password</h2>
            <p>Make it strong and memorable — at least 8 characters with mixed types.</p>
        </div>

        <!-- Form -->
        <form method="POST" action="{{ route('tenant.password.update', ['subdomain' => tenant('subdomain')]) }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            {{-- Email (hidden via value, shown for accessibility) --}}
            <div class="fld">
                <label for="resetEmail">Email address</label>
                <div class="inp-w">
                    <span class="inp-ico">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="4" width="20" height="16" rx="2"/>
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                        </svg>
                    </span>
                    <input
                        type="email"
                        id="resetEmail"
                        name="email"
                        value="{{ old('email', $email) }}"
                        placeholder="your@school.edu"
                        autocomplete="username"
                        required
                    >
                </div>
                @error('email')
                    <div class="field-err">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        {{ $message }}
                    </div>
                @enderror
            </div>

            {{-- New password --}}
            <div class="fld">
                <label for="resetPw">New password</label>
                <div class="inp-w">
                    <span class="inp-ico">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </span>
                    <input
                        type="password"
                        id="resetPw"
                        name="password"
                        placeholder="Minimum 8 characters"
                        autocomplete="new-password"
                        required
                        oninput="onPwChange(this.value)"
                    >
                    <button type="button" class="eye-btn" onclick="toggleEye('resetPw',this)" tabindex="-1" aria-label="Toggle password visibility">
                        <svg id="eye-resetPw" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                <div class="strength-bar" id="strengthBar">
                    <div class="seg" id="s1"></div>
                    <div class="seg" id="s2"></div>
                    <div class="seg" id="s3"></div>
                    <div class="seg" id="s4"></div>
                </div>
                @error('password')
                    <div class="field-err">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        {{ $message }}
                    </div>
                @enderror
            </div>

            {{-- Password tips --}}
            <div class="pw-tips" id="pwTips" aria-live="polite">
                <div class="pw-tip" id="tip-len">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>8+ characters</span>
                </div>
                <div class="pw-tip" id="tip-upper">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>Uppercase letter</span>
                </div>
                <div class="pw-tip" id="tip-num">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>Number</span>
                </div>
                <div class="pw-tip" id="tip-sym">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>Symbol</span>
                </div>
            </div>

            {{-- Confirm password --}}
            <div class="fld">
                <label for="resetPwConf">Confirm new password</label>
                <div class="inp-w">
                    <span class="inp-ico">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </span>
                    <input
                        type="password"
                        id="resetPwConf"
                        name="password_confirmation"
                        placeholder="Repeat your new password"
                        autocomplete="new-password"
                        required
                    >
                    <button type="button" class="eye-btn" onclick="toggleEye('resetPwConf',this)" tabindex="-1" aria-label="Toggle password visibility">
                        <svg id="eye-resetPwConf" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                Reset Password
            </button>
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

<script>
    // ── Eye toggle ─────────────────────────────────────────────────────────────
    const EYE  = `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>`;
    const EYEX = `<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/>`;

    function toggleEye(id, btn) {
        const inp = document.getElementById(id);
        const svg = document.getElementById('eye-' + id);
        if (!inp || !svg) return;
        inp.type = inp.type === 'password' ? 'text' : 'password';
        svg.innerHTML = inp.type === 'text' ? EYEX : EYE;
    }

    // ── Strength bar + tips ────────────────────────────────────────────────────
    const SEG_COLORS = ['#ef4444','#f97316','#eab308','#22c55e'];
    const CHECKS = {
        len:   v => v.length >= 8,
        upper: v => /[A-Z]/.test(v),
        num:   v => /[0-9]/.test(v),
        sym:   v => /[^A-Za-z0-9]/.test(v),
    };

    const CHECK_ICON = `<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>`;
    const INFO_ICON  = `<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>`;

    function onPwChange(v) {
        let score = 0;
        ['len','upper','num','sym'].forEach(k => {
            const pass = CHECKS[k](v);
            if (pass) score++;
            const tip  = document.getElementById('tip-' + k);
            const svg  = tip ? tip.querySelector('svg') : null;
            if (tip) tip.className = 'pw-tip' + (pass ? ' ok' : '');
            if (svg) svg.innerHTML = pass ? CHECK_ICON : INFO_ICON;
        });
        for (let i = 1; i <= 4; i++) {
            const seg = document.getElementById('s' + i);
            if (seg) seg.style.background = i <= score ? SEG_COLORS[score - 1] : 'rgba(100,116,139,.2)';
        }
    }
</script>

</body>
</html>
