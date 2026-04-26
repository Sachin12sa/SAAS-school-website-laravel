<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>No Active Plan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #060c1a; --card-bg: rgba(8,16,38,.72); --card-border: rgba(148,163,184,.1);
            --text-hi: #f1f5f9; --text-mid: #94a3b8; --text-lo: #475569;
            --accent: #38bdf8; --blue: #1d4ed8; --orange: #f97316;
            --red: #ef4444; --red-dim: rgba(239,68,68,.12);
            --r: 12px; --r-card: 24px;
        }
        body { min-height:100dvh; font-family:'Outfit',sans-serif; background:var(--bg); color:var(--text-hi);
               -webkit-font-smoothing:antialiased; display:flex; align-items:center; justify-content:center; overflow:hidden; }
        .bg { position:fixed; inset:0; z-index:0; overflow:hidden; pointer-events:none; }
        .orb { position:absolute; border-radius:50%; filter:blur(80px); opacity:.4; animation:drift 18s ease-in-out infinite alternate; }
        .orb-1 { width:520px;height:520px;background:#1d4ed8;top:-120px;left:-140px;animation-duration:20s; }
        .orb-2 { width:400px;height:400px;background:#0ea5e9;bottom:-80px;right:-100px;animation-duration:16s;animation-delay:-6s; }
        .orb-3 { width:300px;height:300px;background:#6366f1;top:40%;left:55%;animation-duration:14s;animation-delay:-3s; }
        .orb-4 { width:200px;height:200px;background:#ef4444;bottom:20%;left:20%;opacity:.2;animation-duration:22s;animation-delay:-10s; }
        @keyframes drift { 0%{transform:translate(0,0) scale(1);} 50%{transform:translate(30px,-40px) scale(1.07);} 100%{transform:translate(-20px,25px) scale(.95);} }
        .card { position:relative;z-index:1;width:min(460px,calc(100vw - 2rem));
                background:var(--card-bg);border:1px solid var(--card-border);border-radius:var(--r-card);
                padding:2.5rem 2.25rem;backdrop-filter:blur(28px);-webkit-backdrop-filter:blur(28px);
                text-align:center;animation:cardIn .55s cubic-bezier(.22,1,.36,1) both; }
        @keyframes cardIn { from{opacity:0;transform:translateY(28px) scale(.97);} to{opacity:1;transform:translateY(0) scale(1);} }
        .icon-wrap { width:80px;height:80px;margin:0 auto 1.5rem;border-radius:50%;
                     background:var(--red-dim);border:1px solid rgba(239,68,68,.25);
                     display:flex;align-items:center;justify-content:center; }
        .icon-wrap svg { width:36px;height:36px;stroke:var(--red);fill:none;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round; }
        .badge { display:inline-flex;align-items:center;gap:6px;background:var(--red-dim);
                 border:1px solid rgba(239,68,68,.2);color:var(--red);font-size:.72rem;font-weight:600;
                 letter-spacing:.08em;text-transform:uppercase;padding:4px 12px;border-radius:100px;margin-bottom:1rem; }
        h1 { font-size:1.55rem;font-weight:700;color:var(--text-hi);line-height:1.2;margin-bottom:.75rem; }
        p  { font-size:.93rem;color:var(--text-mid);line-height:1.6;margin-bottom:1.75rem; }
        hr { border:none;border-top:1px solid var(--card-border);margin:0 0 1.5rem; }
        .info-row { display:flex;align-items:center;gap:.6rem;font-size:.85rem;color:var(--text-mid);
                    background:rgba(255,255,255,.03);border:1px solid var(--card-border);
                    border-radius:var(--r);padding:.65rem 1rem;margin-bottom:.6rem;text-align:left; }
        .info-row svg { width:16px;height:16px;stroke:var(--accent);flex-shrink:0;fill:none;stroke-width:2;stroke-linecap:round; }
        .btn-primary { display:block;width:100%;padding:.8rem 1rem;
                       background:linear-gradient(135deg,var(--blue),#2563eb);color:#fff;
                       font-family:'Outfit',sans-serif;font-size:.95rem;font-weight:600;border:none;
                       border-radius:var(--r);cursor:pointer;text-decoration:none;
                       transition:opacity .15s,transform .15s;margin-bottom:.75rem; }
        .btn-primary:hover { opacity:.9;transform:translateY(-1px); }
        .btn-ghost { display:block;width:100%;padding:.75rem 1rem;background:transparent;
                     color:var(--text-mid);font-family:'Outfit',sans-serif;font-size:.88rem;font-weight:500;
                     border:1px solid var(--card-border);border-radius:var(--r);cursor:pointer;
                     text-decoration:none;transition:border-color .15s,color .15s; }
        .btn-ghost:hover { border-color:var(--accent);color:var(--accent); }
        .footer-note { margin-top:1.5rem;font-size:.78rem;color:var(--text-lo); }
        .footer-note a { color:var(--accent);text-decoration:none; }
        .footer-note a:hover { text-decoration:underline; }
    </style>
</head>
<body>
    <div class="bg">
        <div class="orb orb-1"></div><div class="orb orb-2"></div>
        <div class="orb orb-3"></div><div class="orb orb-4"></div>
    </div>
    <div class="card">
        <div class="icon-wrap">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </div>
        <span class="badge">
            <svg viewBox="0 0 24 24" width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/></svg>
            No Active Subscription
        </span>
        <h1>No Plan Activated</h1>
        <p>Your school doesn't have an active subscription plan. Contact the VidyaSetu admin to activate a plan and unlock access to all modules.</p>
        <hr>
        <div class="info-row">
            <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.13 1.2 2 2 0 012.11 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.09a16 16 0 006 6l.46-.46a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
            Call or message your VidyaSetu account manager
        </div>
        <div class="info-row">
            <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            Email: <a href="mailto:support@vidyasetu.com" style="color:var(--accent);text-decoration:none;">support@vidyasetu.com</a>
        </div>
        <br>
        <a href="mailto:support@vidyasetu.com?subject=Plan Activation Request — {{ tenant('name') ?? '' }}&body=Hi VidyaSetu team,%0A%0AWe would like to activate a plan for our school: {{ tenant('name') ?? '' }}.%0A%0APlease contact us to proceed." class="btn-primary">
            Request Plan Activation
        </a>
        <a href="javascript:history.back()" class="btn-ghost">← Go Back</a>
        <p class="footer-note">Super Admin can assign a plan from the <strong style="color:var(--text-mid)">Schools → Edit</strong> panel.</p>
    </div>
</body>
</html>
