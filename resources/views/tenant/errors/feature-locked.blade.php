@php
    $__schoolName = \App\Models\SiteSetting::get('school_name', tenant('name') ?? 'School Portal');
    $__currentPlan = tenant()?->planModel();
    $__planName    = $__currentPlan?->name ?? 'Current Plan';
    $__featureLabels = [
        'sms'               => 'School Management System',
        'higher_education'  => 'Higher Education',
        'hostel'            => 'Hostel Management',
        'library'           => 'Library Management',
        'qr_attendance'     => 'QR Attendance',
        'fee_management'    => 'Fee Management',
        'finance'           => 'Finance Workspace',
        'health_track'      => 'Health Tracking',
        'health'            => 'Health Records',
        'attendance'        => 'Attendance',
        'examination'       => 'Examinations & Results',
        'communication'     => 'Notice Board & Communication',
        'advanced_reports'  => 'Advanced Reports',
        'transport'         => 'Transport',
        'smart_timetable'   => 'Smart Timetable',
        'timetable_conflicts' => 'Timetable Conflict Detection',
        'schedule_substitution' => 'Substitution Management',
        'schedule_exchange' => 'Schedule Exchange',
        'workload_payroll'  => 'Workload Payroll Integration',
        'staff_contracts'   => 'Staff Contracts & Availability',
        'id_cards'          => 'ID Card Generation',
        'live_class'        => 'Live Class',
        'online_exam'       => 'Online Exam',
        'homework'          => 'Homework',
        'inventory'         => 'Inventory Management',
    ];
    $__featureIcons = [
        'higher_education' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222',
        'hostel'           => 'M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z',
        'library'          => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
        'qr_attendance'    => 'M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z',
        'fee_management'   => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'health_track'     => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
        'health'           => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
    ];
    $__label = $__featureLabels[$feature] ?? ucwords(str_replace('_', ' ', $feature));
    $__icon  = $__featureIcons[$feature] ?? 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Feature Locked — {{ $__schoolName }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            --orange-dim:  rgba(249, 115, 22, 0.12);
            --r:           12px;
            --r-card:      24px;
        }

        body {
            min-height: 100dvh;
            font-family: 'Outfit', sans-serif;
            background: var(--bg);
            color: var(--text-hi);
            -webkit-font-smoothing: antialiased;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        /* ── Background orbs (same as auth pages) ─────────────── */
        .bg { position: fixed; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; }
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.45;
            animation: drift 18s ease-in-out infinite alternate;
        }
        .orb-1 { width: 520px; height: 520px; background: #1d4ed8; top: -120px; left: -140px; animation-duration: 20s; }
        .orb-2 { width: 400px; height: 400px; background: #0ea5e9; bottom: -80px; right: -100px; animation-duration: 16s; animation-delay: -6s; }
        .orb-3 { width: 300px; height: 300px; background: #6366f1; top: 40%; left: 55%; animation-duration: 14s; animation-delay: -3s; }
        .orb-4 { width: 220px; height: 220px; background: #38bdf8; top: 20%; right: 25%; animation-duration: 22s; animation-delay: -10s; }
        .orb-5 { width: 180px; height: 180px; background: #f97316; bottom: 25%; left: 30%; opacity: 0.25; animation-duration: 19s; animation-delay: -8s; }

        @keyframes drift {
            0%   { transform: translate(0, 0) scale(1); }
            50%  { transform: translate(30px, -40px) scale(1.07); }
            100% { transform: translate(-20px, 25px) scale(0.95); }
        }

        /* ── Card ──────────────────────────────────────────────── */
        .card {
            position: relative;
            z-index: 1;
            width: min(460px, calc(100vw - 2rem));
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: var(--r-card);
            padding: 2.5rem 2.25rem;
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            text-align: center;
            animation: cardIn 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes cardIn {
            from { opacity: 0; transform: translateY(28px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* ── Lock icon badge ───────────────────────────────────── */
        .icon-wrap {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            border-radius: 50%;
            background: var(--orange-dim);
            border: 1px solid rgba(249, 115, 22, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse-ring 2.5s ease-in-out infinite;
        }

        @keyframes pulse-ring {
            0%, 100% { box-shadow: 0 0 0 0 rgba(249,115,22,0.3); }
            50%       { box-shadow: 0 0 0 12px rgba(249,115,22,0); }
        }

        .icon-wrap svg {
            width: 36px;
            height: 36px;
            stroke: var(--orange);
            fill: none;
            stroke-width: 1.7;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        /* ── Badge ─────────────────────────────────────────────── */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--orange-dim);
            border: 1px solid rgba(249,115,22,0.2);
            color: var(--orange);
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 100px;
            margin-bottom: 1rem;
        }

        /* ── Typography ────────────────────────────────────────── */
        h1 {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--text-hi);
            line-height: 1.2;
            margin-bottom: 0.75rem;
        }

        .feature-name {
            color: var(--accent);
        }

        p {
            font-size: 0.93rem;
            color: var(--text-mid);
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        /* ── Divider ───────────────────────────────────────────── */
        .divider {
            border: none;
            border-top: 1px solid var(--card-border);
            margin: 0 0 1.75rem;
        }

        /* ── What's included list ──────────────────────────────── */
        .perks {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            margin-bottom: 2rem;
            text-align: left;
        }

        .perk {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.88rem;
            color: var(--text-mid);
        }

        .perk-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--accent);
            flex-shrink: 0;
        }

        /* ── Buttons ───────────────────────────────────────────── */
        .btn-primary {
            display: block;
            width: 100%;
            padding: 0.8rem 1rem;
            background: linear-gradient(135deg, var(--blue), #2563eb);
            color: #fff;
            font-family: 'Outfit', sans-serif;
            font-size: 0.95rem;
            font-weight: 600;
            border: none;
            border-radius: var(--r);
            cursor: pointer;
            text-decoration: none;
            transition: opacity 0.15s, transform 0.15s;
            margin-bottom: 0.75rem;
        }
        .btn-primary:hover { opacity: 0.9; transform: translateY(-1px); }

        .btn-ghost {
            display: block;
            width: 100%;
            padding: 0.75rem 1rem;
            background: transparent;
            color: var(--text-mid);
            font-family: 'Outfit', sans-serif;
            font-size: 0.88rem;
            font-weight: 500;
            border: 1px solid var(--card-border);
            border-radius: var(--r);
            cursor: pointer;
            text-decoration: none;
            transition: border-color 0.15s, color 0.15s;
        }
        .btn-ghost:hover { border-color: var(--accent); color: var(--accent); }

        /* ── Footer ────────────────────────────────────────────── */
        .footer-note {
            margin-top: 1.5rem;
            font-size: 0.78rem;
            color: var(--text-lo);
        }

        .footer-note a {
            color: var(--accent);
            text-decoration: none;
        }
        .footer-note a:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
        <div class="orb orb-4"></div>
        <div class="orb orb-5"></div>
    </div>

    <div class="card">

        {{-- Icon badge --}}
        <div class="icon-wrap">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="{{ $__icon }}"/>
            </svg>
        </div>

        @if($feature === 'higher_education')
        <span class="badge" style="background:rgba(139,92,246,.15);border-color:rgba(139,92,246,.3);color:#a78bfa">
            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
            Module Not Enabled
        </span>

        <h1>
            <span class="feature-name">{{ $__label }}</span><br>
            is not enabled
        </h1>

        <p>
            The <strong style="color:var(--text-hi)">{{ $__label }}</strong> module
            is not activated for <strong style="color:var(--accent)">{{ tenant('name') }}</strong>.
            Contact your VidyaSetu system administrator to enable Bachelors / Masters programs for this school.
        </p>
        @else
        <span class="badge">
            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
            Plan Upgrade Required
        </span>

        <h1>
            <span class="feature-name">{{ $__label }}</span><br>
            is not included
        </h1>

        <p>
            Your <strong style="color:var(--accent)">{{ $__planName }}</strong> plan does not include
            access to <strong style="color:var(--text-hi)">{{ $__label }}</strong>.
            Ask your VidyaSetu admin to upgrade your plan to unlock this module.
        </p>
        @endif

        <hr class="divider">

        <div class="perks">
            <div class="perk"><span class="perk-dot"></span> Activated instantly by super admin</div>
            <div class="perk"><span class="perk-dot"></span> All existing data is preserved</div>
            <div class="perk"><span class="perk-dot"></span> No setup fee — changes take effect immediately</div>
        </div>

        {{-- CTA --}}
        <a href="mailto:support@vidyasetu.com?subject=Feature Upgrade Request — {{ urlencode($__schoolName) }}&body=Hi VidyaSetu team,%0A%0ASchool: {{ urlencode($__schoolName) }}%0ACurrent Plan: {{ urlencode($__planName) }}%0ARequested Module: {{ urlencode($__label) }}%0A%0APlease upgrade our plan to include this module." class="btn-primary">
            Request Upgrade via Email
        </a>

        <a href="javascript:history.back()" class="btn-ghost">
            ← Go Back
        </a>

        <p class="footer-note">
            Need help? <a href="mailto:support@vidyasetu.com">Contact support</a>
            or ask your school admin to submit an upgrade request.
        </p>

    </div>

</body>
</html>
