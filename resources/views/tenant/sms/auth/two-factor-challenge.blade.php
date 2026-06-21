<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Two-Factor Verification</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg:#060c1a; --accent:#38bdf8; --blue:#1d4ed8; --card:rgba(255,255,255,.06); }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'Outfit',system-ui,sans-serif; min-height:100vh; background:var(--bg);
               display:flex; align-items:center; justify-content:center; padding:20px; color:#e5edff; }
        .card { width:100%; max-width:420px; background:var(--card); backdrop-filter:blur(28px);
                border:1px solid rgba(255,255,255,.1); border-radius:20px; padding:38px 34px;
                box-shadow:0 30px 80px rgba(0,0,0,.5); }
        .ico { width:54px; height:54px; border-radius:14px; display:flex; align-items:center; justify-content:center;
               background:linear-gradient(135deg,var(--accent),var(--blue)); margin-bottom:18px; }
        .ico svg { width:26px; height:26px; stroke:#fff; }
        h1 { font-size:1.4rem; font-weight:700; margin-bottom:6px; }
        p.sub { color:#9fb3d1; font-size:.9rem; margin-bottom:22px; }
        label { display:block; font-size:.82rem; font-weight:500; color:#c7d6ef; margin-bottom:7px; }
        input[type=text] { width:100%; padding:13px 15px; border-radius:11px; border:1px solid rgba(255,255,255,.14);
                background:rgba(255,255,255,.04); color:#fff; font-size:1.05rem; letter-spacing:.18em; text-align:center; }
        input[type=text]:focus { outline:none; border-color:var(--accent); box-shadow:0 0 0 3px rgba(56,189,248,.18); }
        .recovery input { letter-spacing:.06em; text-transform:uppercase; }
        button { width:100%; margin-top:18px; padding:13px; border:none; border-radius:11px; cursor:pointer;
                background:linear-gradient(135deg,var(--accent),var(--blue)); color:#fff; font-weight:600; font-size:.98rem;
                font-family:inherit; }
        button:hover { filter:brightness(1.07); }
        .err { background:rgba(239,68,68,.13); border:1px solid rgba(239,68,68,.35); color:#fecaca;
               padding:10px 13px; border-radius:10px; font-size:.85rem; margin-bottom:16px; }
        .toggle { background:none; border:none; color:var(--accent); font-size:.85rem; cursor:pointer; margin-top:16px;
                  width:100%; font-family:inherit; }
        .hidden { display:none; }
        form.logout { margin-top:8px; }
        form.logout button { background:none; color:#7e93b5; font-size:.82rem; padding:8px; margin-top:6px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="ico" aria-hidden="true">
            <svg fill="none" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </div>
        <h1>Two-step verification</h1>
        <p class="sub">Enter the 6-digit code from your authenticator app to finish signing in.</p>

        @if ($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @endif

        {{-- TOTP code --}}
        <form method="POST" action="{{ route('tenant.2fa.verify') }}" id="codeForm">
            @csrf
            <label for="code">Authentication code</label>
            <input type="text" name="code" id="code" inputmode="numeric" autocomplete="one-time-code"
                   maxlength="6" placeholder="000000" autofocus>
            <button type="submit">Verify</button>
        </form>

        {{-- Recovery code (hidden until toggled) --}}
        <form method="POST" action="{{ route('tenant.2fa.verify') }}" id="recoveryForm" class="recovery hidden">
            @csrf
            <label for="recovery_code">Recovery code</label>
            <input type="text" name="recovery_code" id="recovery_code" placeholder="XXXX-XXXX" autocomplete="one-time-code">
            <button type="submit">Verify recovery code</button>
        </form>

        <button type="button" class="toggle" id="toggleMode">Use a recovery code instead</button>

        <form method="POST" action="{{ route('tenant.logout') }}" class="logout">
            @csrf
            <button type="submit">Cancel and sign out</button>
        </form>
    </div>

    <script>
        (function () {
            var codeForm = document.getElementById('codeForm');
            var recoveryForm = document.getElementById('recoveryForm');
            var toggle = document.getElementById('toggleMode');
            var showingRecovery = false;
            toggle.addEventListener('click', function () {
                showingRecovery = !showingRecovery;
                codeForm.classList.toggle('hidden', showingRecovery);
                recoveryForm.classList.toggle('hidden', !showingRecovery);
                toggle.textContent = showingRecovery ? 'Use an authenticator code instead' : 'Use a recovery code instead';
                (showingRecovery ? document.getElementById('recovery_code') : document.getElementById('code')).focus();
            });
        })();
    </script>
</body>
</html>
