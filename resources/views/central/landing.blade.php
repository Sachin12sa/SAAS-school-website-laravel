<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VidyaSetu — The Complete School Management Platform</title>
    <meta name="description" content="VidyaSetu is Nepal's leading school management SaaS. Manage students, fees, exams, hostel, transport and more — all in one place.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
        --navy:      #1B3C6E;
        --navy-dk:   #122B54;
        --blue:      #2563EB;
        --orange:    #F97316;
        --orange-lt: #FFF3E8;
        --green:     #059669;
        --light:     #F4F7FF;
        --text:      #111827;
        --muted:     #6B7280;
        --border:    #E5E7EB;
        --white:     #FFFFFF;
    }

    html { scroll-behavior: smooth; }
    body { font-family: 'Inter', system-ui, sans-serif; font-size: 16px; line-height: 1.6; color: var(--text); background: #fff; -webkit-font-smoothing: antialiased; }

    /* ─── Utility Top Bar ─────────────────────── */
    .util-bar {
        background: #FFF8F2;
        border-bottom: 1px solid #F0E8DE;
        padding: 7px 0;
        font-size: 13px;
        color: #8B7355;
    }
    .util-bar .container { display: flex; justify-content: space-between; align-items: center; }
    .util-bar a { color: #7A6249; text-decoration: none; font-weight: 500; transition: color .15s; }
    .util-bar a:hover { color: var(--navy); }
    .util-sep { margin: 0 10px; color: #D1C4B8; }

    /* ─── Navbar ──────────────────────────────── */
    .navbar {
        background: #fff;
        border-bottom: 1px solid var(--border);
        position: sticky;
        top: 0;
        z-index: 999;
        transition: box-shadow .2s;
    }
    .navbar.stuck { box-shadow: 0 2px 20px rgba(0,0,0,.07); border-bottom-color: transparent; }
    .nav-wrap { max-width: 1200px; margin: 0 auto; padding: 0 24px; height: 64px; display: flex; align-items: center; justify-content: space-between; }
    .nav-logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
    .nav-logo-box { width: 38px; height: 38px; background: var(--navy); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 18px; }
    .nav-logo-name { font-size: 21px; font-weight: 800; color: var(--navy); letter-spacing: -.03em; }
    .nav-logo-name em { color: var(--orange); font-style: normal; }
    .nav-links { display: flex; list-style: none; gap: 32px; }
    .nav-links a { font-size: 14px; font-weight: 600; color: #374151; text-decoration: none; transition: color .15s; }
    .nav-links a:hover { color: var(--navy); }
    .nav-btns { display: flex; gap: 8px; align-items: center; }
    .btn-ghost { font-size: 14px; font-weight: 600; color: var(--navy); text-decoration: none; padding: 8px 16px; border: 1.5px solid var(--border); border-radius: 8px; transition: all .15s; }
    .btn-ghost:hover { border-color: var(--navy); background: #F0F4FF; }
    .btn-solid { font-size: 14px; font-weight: 600; color: #fff; background: var(--navy); text-decoration: none; padding: 8px 20px; border-radius: 8px; transition: all .15s; }
    .btn-solid:hover { background: var(--navy-dk); color: #fff; }
    .btn-solid:active, .btn-ghost:active { transform: scale(.97); }

    /* ─── Container ───────────────────────────── */
    .container { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
    .section { padding: 88px 0; }
    .section-alt { background: var(--light); }
    .sec-label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; color: var(--orange); margin-bottom: 10px; }
    .sec-title { font-size: 40px; font-weight: 800; letter-spacing: -.025em; color: var(--navy); line-height: 1.12; margin-bottom: 14px; }
    .sec-sub { font-size: 17px; color: var(--muted); line-height: 1.7; max-width: 560px; }

    /* ─── Hero ────────────────────────────────── */
    .hero { position: relative; overflow: hidden; min-height: 620px; display: flex; align-items: center; }
    .hero-bg-l { position: absolute; inset: 0 45% 0 0; background: #fff; z-index: 0; }
    .hero-bg-r {
        position: absolute; top: 0; right: 0; width: 56%; height: 100%;
        background: linear-gradient(140deg, var(--navy) 0%, #1A56C4 70%, #2563EB 100%);
        clip-path: polygon(9% 0%, 100% 0%, 100% 100%, 0% 100%);
        z-index: 0;
    }

    /* Floating decorative shapes */
    .shape { position: absolute; z-index: 1; pointer-events: none; }
    .s1 { width: 22px; height: 22px; background: var(--orange); border-radius: 4px; transform: rotate(45deg); top: 72px; right: 200px; }
    .s2 { width: 34px; height: 34px; background: rgba(255,255,255,.18); border-radius: 6px; transform: rotate(45deg); top: 56px; right: 380px; }
    .s3 { width: 44px; height: 44px; border: 3px solid rgba(255,255,255,.22); border-radius: 50%; top: 210px; right: 90px; }
    .s4 { width: 9px; height: 9px; background: rgba(249,115,22,.8); border-radius: 50%; top: 370px; right: 440px; }
    .s5 { width: 0; height: 0; border-left: 14px solid transparent; border-right: 14px solid transparent; border-bottom: 24px solid rgba(249,115,22,.22); bottom: 90px; left: 36px; }
    .s6 { width: 9px; height: 9px; background: var(--orange); border-radius: 50%; top: 190px; left: 130px; }
    .s7 { width: 14px; height: 14px; background: rgba(255,255,255,.14); border-radius: 3px; transform: rotate(45deg); bottom: 130px; right: 340px; }
    .s8 { width: 6px; height: 6px; background: rgba(255,255,255,.5); border-radius: 50%; top: 320px; right: 260px; }

    .hero-wrap { position: relative; z-index: 2; max-width: 1200px; margin: 0 auto; padding: 80px 24px; display: grid; grid-template-columns: 1fr 1fr; gap: 56px; align-items: center; }

    /* Hero left */
    .hero-badge { display: inline-flex; align-items: center; gap: 6px; background: var(--orange-lt); color: var(--orange); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; padding: 6px 14px; border-radius: 100px; margin-bottom: 22px; }
    .hero-h1 { font-size: 54px; font-weight: 900; line-height: 1.07; letter-spacing: -.035em; color: var(--navy); margin-bottom: 20px; }
    .hero-h1 em { color: var(--orange); font-style: normal; }
    .hero-p { font-size: 17px; color: var(--muted); line-height: 1.75; margin-bottom: 32px; max-width: 460px; }
    .hero-ctas { display: flex; gap: 12px; margin-bottom: 28px; flex-wrap: wrap; }
    .btn-hero-p { display: inline-flex; align-items: center; gap: 8px; padding: 14px 28px; background: var(--navy); color: #fff; font-size: 15px; font-weight: 700; border-radius: 8px; text-decoration: none; transition: all .18s ease-out; }
    .btn-hero-p:hover { background: var(--navy-dk); color: #fff; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(27,60,110,.28); }
    .btn-hero-p:active { transform: scale(.97); }
    .btn-hero-s { display: inline-flex; align-items: center; gap: 8px; padding: 14px 28px; background: transparent; color: var(--navy); font-size: 15px; font-weight: 700; border-radius: 8px; border: 1.5px solid #CBD5E1; text-decoration: none; transition: all .18s ease-out; }
    .btn-hero-s:hover { border-color: var(--navy); background: #F0F4FF; color: var(--navy); }
    .btn-hero-s:active { transform: scale(.97); }
    .trust-row { display: flex; gap: 20px; flex-wrap: wrap; }
    .trust-item { display: flex; align-items: center; gap: 6px; font-size: 13px; color: #6B7280; font-weight: 500; }
    .trust-item i { color: var(--green); font-size: 14px; }

    /* Hero right — CSS dashboard mockup */
    .hero-right { display: flex; justify-content: flex-end; align-items: center; }
    .dash-mock { width: 440px; height: 320px; background: #fff; border-radius: 14px; box-shadow: 0 28px 72px rgba(0,0,0,.28), 0 4px 16px rgba(0,0,0,.1); overflow: hidden; display: flex; flex-shrink: 0; }
    .dash-side { width: 144px; background: #0F2847; padding: 0; flex-shrink: 0; display: flex; flex-direction: column; }
    .dash-side-logo { padding: 14px 14px 12px; font-size: 12px; font-weight: 800; color: #fff; border-bottom: 1px solid rgba(255,255,255,.08); display: flex; align-items: center; gap: 6px; }
    .dash-menu { flex: 1; padding: 8px 0; }
    .dm { padding: 7px 12px; font-size: 11px; color: rgba(255,255,255,.55); display: flex; align-items: center; gap: 8px; cursor: default; }
    .dm.on { background: rgba(255,255,255,.11); color: #fff; border-left: 3px solid var(--orange); padding-left: 9px; }
    .dm-dot { width: 5px; height: 5px; border-radius: 50%; background: rgba(255,255,255,.35); flex-shrink: 0; }
    .dm.on .dm-dot { background: var(--orange); }
    .dash-body { flex: 1; background: #F5F7FA; padding: 14px; overflow: hidden; }
    .db-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 11px; }
    .db-ttl { font-size: 12px; font-weight: 700; color: #1F2937; }
    .db-addbtn { font-size: 10px; background: var(--navy); color: #fff; padding: 4px 10px; border-radius: 5px; }
    .db-cards { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; margin-bottom: 11px; }
    .db-card { background: #fff; border-radius: 8px; padding: 10px 8px; text-align: center; }
    .db-card-n { font-size: 19px; font-weight: 800; color: var(--navy); line-height: 1; margin-bottom: 3px; }
    .db-card-l { font-size: 9px; color: var(--muted); }
    .db-tbl { background: #fff; border-radius: 8px; overflow: hidden; }
    .db-tbl-hd { background: #EEF2FF; padding: 5px 10px; font-size: 9px; font-weight: 700; color: var(--navy); display: grid; grid-template-columns: 2fr 1fr 1.1fr; }
    .db-row { padding: 5px 10px; font-size: 9px; color: #4B5563; display: grid; grid-template-columns: 2fr 1fr 1.1fr; border-top: 1px solid #F3F4F6; }
    .mk { display: inline-block; padding: 1px 6px; border-radius: 100px; font-size: 8px; font-weight: 600; }
    .mk-g { background: #DCFCE7; color: #166534; }
    .mk-y { background: #FEF9C3; color: #854D0E; }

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
    .ico-b { background: #EFF6FF; color: var(--blue); }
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
    .bp-outline:hover { background: #EEF2FF; }
    .bp-fill { background: var(--navy); color: #fff; }
    .bp-fill:hover { background: var(--navy-dk); color: #fff; }
    .btn-price:active { transform: scale(.97); }

    /* ─── Split Sections (Demo + Register) ─────── */
    .split-sec { padding: 88px 0; position: relative; overflow: hidden; }
    .split-r-bg { position: absolute; top: 0; right: 0; width: 50%; height: 100%; background: linear-gradient(155deg, #F0F4FF 0%, #E8EEFF 100%); clip-path: polygon(10% 0%, 100% 0%, 100% 100%, 0% 100%); z-index: 0; }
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
    .plan-r-lbl:hover { border-color: var(--blue); background: #F0F4FF; }
    .plan-r-in:checked + .plan-r-lbl { border-color: var(--navy); background: #EEF2FF; }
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
    .info-box { background: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 10px; padding: 18px; }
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
        .ft-grid { grid-template-columns: 1fr; }
        .plan-radios { grid-template-columns: 1fr 1fr; }
        .form-card { padding: 24px 18px; }
        .ft-bottom { flex-direction: column; gap: 6px; text-align: center; }
    }
    </style>
</head>
<body>

{{-- ── Utility Top Bar ─────────────────────────────── --}}
<div class="util-bar">
    <div class="container">
        <span>📚 VidyaSetu — Bridge of Education, Built for Nepal</span>
        <div>
            <a href="#demo">Request a Demo</a>
            <span class="util-sep">|</span>
            <a href="#">Contact Sales</a>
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
            <span class="nav-logo-name">Vidya<em>Setu</em></span>
        </a>
        <ul class="nav-links">
            <li><a href="#features">Features</a></li>
            <li><a href="#modules">Modules</a></li>
            <li><a href="#pricing">Pricing</a></li>
            <li><a href="#how-it-works">How It Works</a></li>
        </ul>
        <div class="nav-btns">
            <a href="{{ url('/login') }}" class="btn-ghost">School Login</a>
            <a href="#register" class="btn-solid">Register Free</a>
        </div>
    </div>
</nav>

{{-- ── Hero ─────────────────────────────────────────── --}}
<section class="hero">
    <div class="hero-bg-l"></div>
    <div class="hero-bg-r"></div>
    <div class="shape s1"></div><div class="shape s2"></div><div class="shape s3"></div>
    <div class="shape s4"></div><div class="shape s5"></div><div class="shape s6"></div>
    <div class="shape s7"></div><div class="shape s8"></div>

    <div class="hero-wrap">
        {{-- Left –– Text --}}
        <div>
            <div class="hero-badge">
                <i class="bi bi-patch-check-fill"></i>
                Trusted by Schools Across Nepal
            </div>
            <h1 class="hero-h1">
                Run Your School<br><em>The Smart Way</em>
            </h1>
            <p class="hero-p">
                VidyaSetu is a complete cloud-based school management platform. From admissions to exams, fees to hostel — everything your school needs, all in one place.
            </p>
            <div class="hero-ctas">
                <a href="#register" class="btn-hero-p">
                    <i class="bi bi-rocket-takeoff-fill"></i> Register Your School
                </a>
                <a href="#demo" class="btn-hero-s">
                    <i class="bi bi-play-circle-fill"></i> See a Demo
                </a>
            </div>
            <div class="trust-row">
                <div class="trust-item"><i class="bi bi-check-circle-fill"></i>14-day free trial</div>
                <div class="trust-item"><i class="bi bi-check-circle-fill"></i>No credit card needed</div>
                <div class="trust-item"><i class="bi bi-check-circle-fill"></i>Setup in minutes</div>
            </div>
        </div>

        {{-- Right — CSS Dashboard Mockup --}}
        <div class="hero-right">
            <div class="dash-mock">
                <div class="dash-side">
                    <div class="dash-side-logo">🎓 VidyaSetu</div>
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

{{-- ── Stats Bar ─────────────────────────────────────── --}}
<div class="stats-bar">
    <div class="stats-grid">
        <div class="stat-it">
            <div class="stat-n">{{ $schoolCount }}<em>+</em></div>
            <div class="stat-l">Active Schools</div>
        </div>
        <div class="stat-it">
            <div class="stat-n">21<em>+</em></div>
            <div class="stat-l">Modules Included</div>
        </div>
        <div class="stat-it">
            <div class="stat-n">99<em>.9%</em></div>
            <div class="stat-l">Uptime Guarantee</div>
        </div>
        <div class="stat-it">
            <div class="stat-n">24<em>/7</em></div>
            <div class="stat-l">Support Available</div>
        </div>
    </div>
</div>

{{-- ── Features ─────────────────────────────────────── --}}
<section class="section" id="features">
    <div class="container">
        <div class="sec-label">WHAT'S INCLUDED</div>
        <h2 class="sec-title">Everything Your School Needs</h2>
        <p class="sec-sub">One platform to manage students, staff, academics, finances, and communication — designed for schools of all sizes.</p>

        <div class="feat-grid">
            @foreach([
                ['bi-people-fill','ico-b','Student Management','Complete student lifecycle — admissions, profiles, attendance, records, documents, and parent communication.'],
                ['bi-cash-coin','ico-o','Fee Management','Automated fee collection, invoicing, discounts, fine tracking, and detailed financial reporting.'],
                ['bi-journal-check','ico-g','Examinations & Results','Full exam management — scheduling, mark entry, report cards, merit lists, and online result publishing.'],
                ['bi-building','ico-b','Hostel Management','Room allotments, attendance, gate passes, violation tracking, and hostel fee billing in one place.'],
                ['bi-bus-front-fill','ico-o','Transport Management','Bus route management, student allotments, attendance tracking, and transport fee collection.'],
                ['bi-calendar3','ico-g','Academic Planning','Class timetables, lesson plans, homework assignments, and full curriculum management tools.'],
            ] as [$ico,$cls,$ttl,$desc])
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

{{-- ── How It Works ─────────────────────────────────── --}}
<section class="section section-alt" id="how-it-works">
    <div class="container">
        <div class="sec-label">THE PROCESS</div>
        <h2 class="sec-title">Up and Running in 3 Steps</h2>
        <p class="sec-sub">Getting started with VidyaSetu is simple. We handle all the technical setup so you can focus on your school.</p>

        <div class="steps-wrap">
            @foreach([
                ['1','Register Your School','Fill in your school details, choose a plan, and submit. Applications are reviewed by our team within 24 hours.'],
                ['2','We Set Up Your Portal','Our team approves your request, creates your dedicated school portal, and emails you your login credentials.'],
                ['3','Start Managing Your School','Log in to your own portal and start adding students, setting up classes, collecting fees, and running your school.'],
            ] as [$n,$t,$d])
            <div class="step-box">
                <div class="step-n">{{ $n }}</div>
                <div class="step-ttl">{{ $t }}</div>
                <div class="step-p">{{ $d }}</div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ── Modules Grid ─────────────────────────────────── --}}
<section class="section" id="modules">
    <div class="container">
        <div class="sec-label">21+ MODULES</div>
        <h2 class="sec-title">Complete School Coverage</h2>
        <p class="sec-sub">Every module your school needs — included in every plan with no hidden extras or surprise charges.</p>

        <div class="mod-grid">
            @foreach([
                ['🎓','Student Management'],['💰','Fee Collection'],['📝','Examinations'],
                ['📊','Results & Reports'],['📅','Attendance'],['🚌','Transport'],
                ['🏠','Hostel'],['📚','Library'],['🖥️','E-Classroom'],['📋','Lesson Plans'],
                ['👨‍🏫','Staff Management'],['🔔','Notifications'],['📸','Gallery'],
                ['📰','News & Events'],['🌐','School Website'],['📱','Parent Portal'],
                ['🆔','ID Cards'],['📜','Certificates'],['⚖️','Payroll'],['🩺','Health Records'],['📊','Analytics'],
            ] as [$em,$nm])
            <div class="mod-tile">
                <span class="mod-em">{{ $em }}</span>
                <span class="mod-nm">{{ $nm }}</span>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ── Pricing ─────────────────────────────────────── --}}
<section class="section section-alt" id="pricing">
    <div class="container">
        <div class="sec-label">TRANSPARENT PRICING</div>
        <h2 class="sec-title">Simple, Honest Plans</h2>
        <p class="sec-sub">No hidden fees. No long-term contracts. Choose the plan that works for your school and upgrade anytime.</p>

        <div class="price-grid">
            @foreach($plans as $i => $plan)
            @php $pop = $i === 1; @endphp
            <div class="price-card {{ $pop ? 'pop' : '' }}">
                @if($pop)<div class="pop-tag">Most Popular</div>@endif
                <div class="price-nm">{{ $plan->name }}</div>
                <div class="price-desc">{{ $plan->description ?? 'Perfect for growing schools' }}</div>
                <div class="price-amt">NPR {{ number_format($plan->price) }}<span>/mo</span></div>
                <hr class="price-divider">
                <ul class="price-features">
                    @foreach(array_slice($plan->features ?? [], 0, 8) as $feat)
                    <li><i class="bi bi-check-circle-fill"></i>{{ ucwords(str_replace(['_','-'],' ', $feat)) }}</li>
                    @endforeach
                </ul>
                <a href="#register" class="btn-price {{ $pop ? 'bp-fill' : 'bp-outline' }}">Get Started</a>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ── Demo Section ─────────────────────────────────── --}}
<section class="split-sec" id="demo">
    <div class="split-r-bg"></div>
    <div class="split-wrap">

        {{-- Left --}}
        <div>
            <div class="sp-label">TRY BEFORE YOU BUY</div>
            <h2 class="sp-title">See VidyaSetu<br>in Action</h2>
            <p class="sp-sub">Request a personalized demo. Our team will set up a live environment tailored to your school and walk you through every feature.</p>

            <ul class="benefit-ul">
                <li><i class="bi bi-check-circle-fill"></i>Live walkthrough of the full admin dashboard</li>
                <li><i class="bi bi-check-circle-fill"></i>See all modules relevant to your school type</li>
                <li><i class="bi bi-check-circle-fill"></i>Q&amp;A session with our product team</li>
                <li><i class="bi bi-check-circle-fill"></i>No obligations — completely free</li>
                <li><i class="bi bi-check-circle-fill"></i>Demo environment ready within 24 hours</li>
            </ul>

            <div class="testimonial">
                <div class="test-q">"</div>
                <div class="test-txt">The demo helped us understand exactly how VidyaSetu would work for our school. The setup was faster than expected and the support team has been outstanding.</div>
                <div class="test-name">Ram Prasad Shrestha</div>
                <div class="test-role">Principal, Shree Secondary School, Kathmandu</div>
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

{{-- ── Register Section ─────────────────────────────── --}}
<section class="split-sec" id="register" style="background:#F4F7FF;">
    <div class="split-wrap" style="align-items:start;">

        {{-- Left --}}
        <div style="padding-top:4px;">
            <div class="sp-label">GET STARTED FREE</div>
            <h2 class="sp-title">Register Your<br>School Today</h2>
            <p class="sp-sub">Submit your details and our team will review your application within 24 hours. You'll receive your login credentials once approved.</p>

            <ul class="benefit-ul">
                <li><i class="bi bi-check-circle-fill"></i><div><strong>14-day free trial</strong> — no credit card required to start</div></li>
                <li><i class="bi bi-check-circle-fill"></i><div><strong>Your own subdomain</strong> — a dedicated URL just for your school</div></li>
                <li><i class="bi bi-check-circle-fill"></i><div><strong>All 21+ modules included</strong> — no feature lock-outs on any plan</div></li>
                <li><i class="bi bi-check-circle-fill"></i><div><strong>Data migration support</strong> — we help you import your existing records</div></li>
                <li><i class="bi bi-check-circle-fill"></i><div><strong>Free onboarding session</strong> — personalized training for your team</div></li>
                <li><i class="bi bi-check-circle-fill"></i><div><strong>24/7 support</strong> — we're always available when you need help</div></li>
            </ul>

            <div class="info-box">
                <div class="info-box-title"><i class="bi bi-info-circle-fill me-1"></i>What happens after you register?</div>
                <ol>
                    <li>You submit this registration form</li>
                    <li>Our team reviews your application (within 24 hours)</li>
                    <li>We provision your school portal on our servers</li>
                    <li>We email you your login credentials and subdomain</li>
                    <li>You log in and your free trial begins</li>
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

{{-- ── Footer ───────────────────────────────────────── --}}
<footer class="footer">
    <div class="container">
        <div class="ft-grid">
            <div>
                <div class="ft-brand">Vidya<em>Setu</em></div>
                <div class="ft-tagline">Bridge of Education — the complete school management platform built for schools across Nepal and beyond.</div>
                <div class="ft-socials">
                    @foreach(['facebook','twitter-x','linkedin','youtube'] as $s)
                    <a href="#" class="ft-soc"><i class="bi bi-{{ $s }}"></i></a>
                    @endforeach
                </div>
            </div>
            <div>
                <div class="ft-col-ttl">Product</div>
                <ul class="ft-links">
                    <li><a href="#features">Features</a></li>
                    <li><a href="#modules">All Modules</a></li>
                    <li><a href="#pricing">Pricing</a></li>
                    <li><a href="#demo">Request Demo</a></li>
                    <li><a href="#register">Register Free</a></li>
                </ul>
            </div>
            <div>
                <div class="ft-col-ttl">Company</div>
                <ul class="ft-links">
                    <li><a href="#">About VidyaSetu</a></li>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">Careers</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms of Service</a></li>
                </ul>
            </div>
            <div>
                <div class="ft-col-ttl">Contact</div>
                <ul class="ft-links">
                    <li><a href="mailto:hello@vidyasetu.com"><i class="bi bi-envelope me-2"></i>hello@vidyasetu.com</a></li>
                    <li><a href="#"><i class="bi bi-telephone me-2"></i>+977-1-XXXXXXX</a></li>
                    <li><a href="#"><i class="bi bi-geo-alt me-2"></i>Kathmandu, Nepal</a></li>
                </ul>
                <div style="margin-top:18px;">
                    <a href="#register" style="display:inline-flex;align-items:center;gap:7px;background:var(--orange);color:#fff;text-decoration:none;padding:10px 20px;border-radius:8px;font-size:14px;font-weight:700;transition:background .15s;"
                       onmouseover="this.style.background='#EA6C00'" onmouseout="this.style.background='var(--orange)'">
                        <i class="bi bi-rocket-takeoff-fill"></i> Register Free
                    </a>
                </div>
            </div>
        </div>
        <hr class="ft-divider">
        <div class="ft-bottom">
            <span>© {{ date('Y') }} VidyaSetu. All rights reserved. Built in Nepal 🇳🇵</span>
            <span>Made with ❤️ for Schools</span>
        </div>
    </div>
</footer>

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
