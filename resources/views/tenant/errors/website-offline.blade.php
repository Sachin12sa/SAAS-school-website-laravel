<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Not Available — {{ $schoolName }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #060c1a;
            color: #e8e8f0;
            overflow: hidden;
        }

        /* Ambient orbs */
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
            z-index: 0;
        }
        .orb-1 { width: 400px; height: 400px; background: rgba(56,189,248,.07); top: -80px; left: -100px; }
        .orb-2 { width: 300px; height: 300px; background: rgba(99,102,241,.06); bottom: -60px; right: -60px; }

        .card {
            position: relative;
            z-index: 1;
            max-width: 460px;
            width: calc(100% - 32px);
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 20px;
            padding: 48px 40px;
            text-align: center;
            backdrop-filter: blur(20px);
        }

        .icon-wrap {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: rgba(148,163,184,.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            font-size: 28px;
        }

        .school-name {
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 12px;
        }

        h1 {
            font-size: 1.6rem;
            font-weight: 800;
            color: #f1f5f9;
            line-height: 1.2;
            margin-bottom: 12px;
        }

        .subtitle {
            font-size: .9rem;
            color: #94a3b8;
            line-height: 1.6;
            margin-bottom: 32px;
        }

        .divider {
            border: none;
            border-top: 1px solid rgba(255,255,255,.07);
            margin: 28px 0;
        }

        .login-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: .82rem;
            font-weight: 600;
            color: #38bdf8;
            text-decoration: none;
            transition: opacity .15s;
        }
        .login-link:hover { opacity: .8; }

        .hint {
            margin-top: 16px;
            font-size: .72rem;
            color: #475569;
        }
    </style>
</head>
<body>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>

    <div class="card">
        <div class="icon-wrap">
            @if(($reason ?? '') === 'plan')
                🔒
            @else
                🚧
            @endif
        </div>

        <p class="school-name">{{ $schoolName }}</p>

        @if(($reason ?? '') === 'plan')
            <h1>Website Not Available</h1>
            <p class="subtitle">
                This school has not subscribed to the Website module.<br>
                The public website is not active.
            </p>
        @else
            <h1>Coming Soon</h1>
            <p class="subtitle">
                The school is setting up their website.<br>
                Check back soon — it'll be ready shortly.
            </p>
        @endif

        <hr class="divider">

        <a href="{{ url('/admin/login') }}" class="login-link">
            → Admin Login
        </a>

        <p class="hint">If you're a student or parent, use the SMS portal.</p>
    </div>
</body>
</html>
