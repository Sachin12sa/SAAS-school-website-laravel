{{-- ============================================================
     HEADER & SIDEBAR — VidyaSetu School Management System
     Glassmorphism Design System v2
     ============================================================ --}}

@php
    $__u = Auth::user();
    $__type = $__u->user_type ?? 1;

    $__roleLabel = match ($__type) {
        1 => 'Administrator',
        2 => 'Employee',
        3 => 'Student',
        4 => 'Parent',
        default => 'User',
    };
    $__roleShort = match ($__type) {
        1 => 'Admin',
        2 => 'Employee',
        3 => 'Student',
        4 => 'Parent',
        default => 'User',
    };
    $__roleColor = match ($__type) {
        1 => '#ef4444',
        2 => '#22c55e',
        3 => '#f59e0b',
        4 => '#06b6d4',
        default => '#6b7280',
    };
    $__roleBg = match ($__type) {
        1 => 'rgba(239,68,68,.18)',
        2 => 'rgba(34,197,94,.18)',
        3 => 'rgba(245,158,11,.18)',
        4 => 'rgba(6,182,212,.18)',
        default => 'rgba(107,114,128,.18)',
    };
    $__prefix = match ($__type) {
        1 => 'admin',
        2 => 'admin', // employees share admin portal, gated by AccessRole permissions
        3 => 'student',
        4 => 'parent',
        default => 'admin',
    };

    $__bsToday = \App\Helpers\NepaliCalendar::today();
    $__dayEn = \Carbon\Carbon::now()->format('l');
@endphp

{{-- ════════════════════════════════════════════════════════════════════
     DARK MODE SCRIPT — must run before first paint to avoid flash
     ════════════════════════════════════════════════════════════════════ --}}
<script>
    (function() {
        var saved = localStorage.getItem('vs_theme');
        var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (saved === 'dark' || (!saved && prefersDark)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    })();
</script>

<style>
    /* ═══════════════════════════════════════════════════
       0. CSS CUSTOM PROPERTIES
       ═══════════════════════════════════════════════════ */
    :root {
        --glass-light: rgba(255, 255, 255, 0.15);
        --glass-medium: rgba(255, 255, 255, 0.25);
        --glass-border: rgba(255, 255, 255, 0.18);
        --sidebar-bg: rgba(15, 20, 46, 0.88);
        --sidebar-width: 265px;
        --navbar-height: 60px;
        --brand-indigo: #3730A3;
        --brand-teal: #0D9488;
        --brand-cyan: #06B6D4;
    }

    html.dark {
        --glass-light: rgba(0, 0, 0, 0.30);
        --glass-medium: rgba(0, 0, 0, 0.45);
        --glass-border: rgba(255, 255, 255, 0.08);
        --sidebar-bg: rgba(6, 8, 24, 0.92);
    }

    /* ═══════════════════════════════════════════════════
       1. GLASSMORPHISM NAVBAR
       ═══════════════════════════════════════════════════ */
    .app-header {
        background: rgba(255, 255, 255, 0.75) !important;
        backdrop-filter: blur(20px) saturate(180%) !important;
        -webkit-backdrop-filter: blur(20px) saturate(180%) !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.30) !important;
        box-shadow: 0 1px 0 rgba(0, 0, 0, .05), 0 4px 24px rgba(55, 48, 163, .08) !important;
        height: var(--navbar-height);
        transition: background 0.3s ease, box-shadow 0.3s ease;
    }

    html.dark .app-header {
        background: rgba(6, 8, 30, 0.80) !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.07) !important;
        box-shadow: 0 1px 0 rgba(0, 0, 0, .20), 0 4px 24px rgba(0, 0, 0, .30) !important;
    }

    /* DateTime pill */
    .nav-datetime {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 5px 13px;
        background: rgba(55, 48, 163, .07);
        border: 1px solid rgba(55, 48, 163, .15);
        border-radius: 20px;
        font-size: .78rem;
        font-weight: 500;
        color: #374151;
        white-space: nowrap;
    }

    html.dark .nav-datetime {
        background: rgba(255, 255, 255, .06);
        border-color: rgba(255, 255, 255, .10);
        color: rgba(255, 255, 255, .75);
    }

    .nav-datetime .dot-sep {
        width: 3px;
        height: 3px;
        border-radius: 50%;
        background: #cbd5e1;
        flex-shrink: 0;
    }

    /* Icon buttons */
    .nav-icon-btn {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: transparent;
        color: #4b5563;
        border: none;
        transition: background .15s, color .15s, transform .1s;
        position: relative;
        cursor: pointer;
    }

    .nav-icon-btn:hover {
        background: rgba(55, 48, 163, .10);
        color: #3730a3;
        transform: translateY(-1px);
    }

    html.dark .nav-icon-btn {
        color: rgba(255, 255, 255, .65);
    }

    html.dark .nav-icon-btn:hover {
        background: rgba(255, 255, 255, .10);
        color: #fff;
    }

    /* Dark Mode Toggle special */
    #darkModeBtn {
        background: rgba(55, 48, 163, .08);
        border: 1px solid rgba(55, 48, 163, .15);
    }

    #darkModeBtn:hover {
        background: rgba(55, 48, 163, .18);
    }

    html.dark #darkModeBtn {
        background: rgba(6, 182, 212, .12);
        border-color: rgba(6, 182, 212, .20);
    }

    html.dark #darkModeBtn:hover {
        background: rgba(6, 182, 212, .22);
    }

    /* Badge */
    .nav-badge {
        position: absolute;
        top: 2px;
        right: 2px;
        min-width: 16px;
        height: 16px;
        border-radius: 8px;
        font-size: .6rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid transparent;
        line-height: 1;
        padding: 0 3px;
    }

    html.dark .nav-badge {
        border-color: #0a0e2a;
    }

    /* Dropdown panel */
    .nav-dropdown-panel {
        border: 1px solid rgba(255, 255, 255, .25) !important;
        border-radius: 16px !important;
        box-shadow: 0 16px 48px rgba(0, 0, 0, .18), 0 2px 8px rgba(0, 0, 0, .08) !important;
        background: rgba(255, 255, 255, .85) !important;
        backdrop-filter: blur(24px) !important;
        -webkit-backdrop-filter: blur(24px) !important;
        overflow: hidden;
        padding: 0 !important;
        animation: panelIn .18s cubic-bezier(.16, 1, .3, 1);
    }

    html.dark .nav-dropdown-panel {
        background: rgba(12, 15, 40, .90) !important;
        border-color: rgba(255, 255, 255, .10) !important;
        box-shadow: 0 16px 48px rgba(0, 0, 0, .55) !important;
    }

    @keyframes panelIn {
        from {
            opacity: 0;
            transform: translateY(8px) scale(.97);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .nav-panel-header {
        padding: 12px 16px;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        border-bottom: 1px solid rgba(0, 0, 0, .06);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    html.dark .nav-panel-header {
        border-bottom-color: rgba(255, 255, 255, .07);
    }

    .drop-view-all {
        display: block;
        text-align: center;
        padding: 10px 16px;
        font-size: .73rem;
        font-weight: 600;
        border-top: 1px solid rgba(0, 0, 0, .06);
        text-decoration: none;
        transition: background .12s;
    }

    html.dark .drop-view-all {
        border-top-color: rgba(255, 255, 255, .07);
        color: #22d3ee !important;
    }

    .drop-view-all:hover {
        background: rgba(0, 0, 0, .04);
    }

    html.dark .drop-view-all:hover {
        background: rgba(255, 255, 255, .05);
    }

    /* Profile trigger */
    .profile-dropdown-header {
        padding: 16px;
        background: linear-gradient(135deg, #3730a3 0%, #0d9488 100%);
        position: relative;
        overflow: hidden;
    }

    .profile-dropdown-header::before {
        content: '';
        position: absolute;
        top: -20px;
        right: -20px;
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .08);
    }

    .profile-avatar-ring {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        border: 2px solid rgba(255, 255, 255, .25);
        object-fit: cover;
        flex-shrink: 0;
    }

    .profile-menu-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 14px;
        font-size: .82rem;
        color: #374151;
        text-decoration: none;
        transition: background .12s;
    }

    html.dark .profile-menu-item {
        color: rgba(255, 255, 255, .80);
    }

    .profile-menu-item:hover {
        background: rgba(55, 48, 163, .06);
        color: #3730a3;
    }

    html.dark .profile-menu-item:hover {
        background: rgba(255, 255, 255, .07);
        color: #fff;
    }

    .profile-menu-item .pm-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: .84rem;
        flex-shrink: 0;
    }

    .profile-trigger {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 8px 4px 4px;
        border-radius: 30px;
        border: 1px solid rgba(55, 48, 163, .15);
        background: rgba(55, 48, 163, .05);
        cursor: pointer;
        transition: background .15s, box-shadow .15s;
        text-decoration: none;
    }

    .profile-trigger:hover {
        background: rgba(55, 48, 163, .10);
        box-shadow: 0 2px 10px rgba(55, 48, 163, .15);
    }

    html.dark .profile-trigger {
        border-color: rgba(255, 255, 255, .12);
        background: rgba(255, 255, 255, .06);
    }

    html.dark .profile-trigger:hover {
        background: rgba(255, 255, 255, .12);
    }

    .profile-trigger img {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        object-fit: cover;
    }

    /* Dropdown scroll */
    .nav-dropdown-scroll {
        max-height: 340px;
        overflow-y: auto;
    }

    .nav-dropdown-scroll::-webkit-scrollbar {
        width: 4px;
    }

    .nav-dropdown-scroll::-webkit-scrollbar-thumb {
        background: #d1d9e0;
        border-radius: 4px;
    }

    html.dark .nav-dropdown-scroll::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, .15);
    }

    /* Badge pulse */
    @keyframes badgePulse {

        0%,
        100% {
            box-shadow: 0 0 0 0 rgba(239, 68, 68, .4);
        }

        50% {
            box-shadow: 0 0 0 5px rgba(239, 68, 68, 0);
        }
    }

    .badge-pulse {
        animation: badgePulse 2s ease-in-out infinite;
    }

    /* Academic year pill */
    .academic-year-pill {
        background: rgba(255, 255, 255, .70) !important;
        border-color: rgba(55, 48, 163, .15) !important;
        backdrop-filter: blur(10px);
        transition: background .3s;
    }

    html.dark .academic-year-pill {
        background: rgba(255, 255, 255, .07) !important;
        border-color: rgba(255, 255, 255, .10) !important;
    }

    html.dark .academic-year-pill .text-secondary {
        color: rgba(255, 255, 255, .50) !important;
    }

    html.dark .academic-year-pill .text-dark {
        color: rgba(255, 255, 255, .90) !important;
    }

    /* ═══════════════════════════════════════════════════
       2. GLASSMORPHISM SIDEBAR
       ═══════════════════════════════════════════════════ */
    .app-sidebar {
        background: var(--sidebar-bg) !important;
        backdrop-filter: blur(24px) saturate(160%) !important;
        -webkit-backdrop-filter: blur(24px) saturate(160%) !important;
        border-right: 1px solid rgba(255, 255, 255, .07) !important;
        box-shadow: 4px 0 32px rgba(0, 0, 0, .25) !important;
    }

    /* Brand area */
    .sidebar-brand {
        position: relative;
        overflow: hidden;
        border-bottom: 1px solid rgba(255, 255, 255, .08);
    }

    .sidebar-brand::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(55, 48, 163, .6) 0%, rgba(13, 148, 136, .4) 100%);
        opacity: .4;
    }

    .sidebar-brand .brand-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 18px !important;
        text-decoration: none;
        position: relative;
        z-index: 1;
    }

    .brand-bg {
        position: absolute;
        width: 140px;
        height: 140px;
        background: radial-gradient(circle, rgba(6, 182, 212, .5), transparent 70%);
        top: -30px;
        left: -20px;
        filter: blur(28px);
        z-index: 0;
    }

    .logo-wrapper {
        background: rgba(255, 255, 255, .12);
        padding: 8px;
        border-radius: 13px;
        flex-shrink: 0;
        transition: transform .25s;
        border: 1px solid rgba(255, 255, 255, .15);
        box-shadow: 0 4px 12px rgba(0, 0, 0, .20), inset 0 1px 0 rgba(255, 255, 255, .15);
    }

    .logo-wrapper:hover {
        transform: scale(1.08) rotate(4deg);
    }

    .brand-image {
        width: 34px;
        height: 34px;
        object-fit: contain;
    }

    .sb-school-name {
        font-size: .9rem;
        font-weight: 700;
        color: #f0f6ff;
        letter-spacing: .01em;
        transition: color .2s;
        text-shadow: 0 1px 4px rgba(0, 0, 0, .3);
    }

    .sb-school-sub {
        font-size: .66rem;
        color: rgba(148, 215, 255, .7);
        margin-top: 1px;
        letter-spacing: .04em;
    }

    .brand-link:hover .sb-school-name {
        color: #7dd3fc;
    }

    /* User panel */
    .user-panel {
        margin: 10px 12px !important;
        padding: 11px 12px !important;
        border-radius: 13px !important;
        background: rgba(255, 255, 255, .07) !important;
        border: 1px solid rgba(255, 255, 255, .11) !important;
        border-bottom: 1px solid rgba(255, 255, 255, .11) !important;
        position: relative;
        overflow: hidden;
        backdrop-filter: blur(8px);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .08);
    }

    .user-bg {
        position: absolute;
        width: 120px;
        height: 120px;
        background: radial-gradient(circle, rgba(6, 182, 212, .25), transparent 70%);
        top: -40px;
        left: -20px;
        filter: blur(25px);
        z-index: 0;
    }

    .avatar-wrapper {
        z-index: 1;
        padding: 2px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .10);
        transition: transform .25s;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .25);
    }

    .avatar-wrapper:hover {
        transform: scale(1.07);
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        object-fit: cover;
        border-radius: 10px;
        display: block;
    }

    .online-dot {
        position: absolute;
        bottom: -1px;
        right: -1px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #22c55e;
        border: 2px solid #0a0e1a;
        box-shadow: 0 0 8px rgba(34, 197, 94, .6);
    }

    .user-name {
        font-size: .82rem !important;
        font-weight: 600;
        color: #e8f0fe !important;
        text-decoration: none;
        display: block;
        z-index: 1;
        transition: color .2s;
    }

    .user-panel:hover .user-name {
        color: #7dd3fc !important;
    }

    .user-role-badge {
        font-size: .66rem;
        padding: 2px 9px;
        border-radius: 20px;
        font-weight: 600;
        letter-spacing: .03em;
        display: inline-block;
        z-index: 1;
        border: 1px solid currentColor;
        opacity: .85;
    }

    /* Nav section headers */
    .nav-header {
        font-size: .62rem !important;
        font-weight: 700 !important;
        letter-spacing: .12em !important;
        text-transform: uppercase !important;
        color: rgba(6, 182, 212, .60) !important;
        padding: 14px 20px 4px !important;
    }

    /* Nav links */
    .sidebar-menu .nav-link {
        padding: 8px 12px 8px 16px !important;
        border-radius: 10px !important;
        margin: 1px 8px !important;
        color: rgba(255, 255, 255, .75) !important;
        font-size: .83rem !important;
        font-weight: 500;
        display: flex;
        align-items: center;
        transition: background .15s, color .15s, transform .1s !important;
        position: relative;
    }

    .sidebar-menu .nav-link:hover {
        background: rgba(255, 255, 255, .09) !important;
        color: #fff !important;
        transform: translateX(3px);
    }

    .sidebar-menu .nav-link.active {
        background: linear-gradient(135deg, rgba(55, 48, 163, .45) 0%, rgba(13, 148, 136, .35) 100%) !important;
        color: #fff !important;
        font-weight: 600;
        box-shadow: 0 2px 12px rgba(55, 48, 163, .25), inset 0 1px 0 rgba(255, 255, 255, .08);
    }

    .sidebar-menu .nav-link.active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 20%;
        height: 60%;
        width: 3px;
        border-radius: 0 3px 3px 0;
        background: linear-gradient(180deg, var(--brand-teal), var(--brand-cyan));
    }

    .nav-icon {
        width: 20px;
        text-align: center;
        font-size: .9rem !important;
        opacity: .8;
        margin-right: 9px !important;
        flex-shrink: 0;
    }

    .sidebar-menu .nav-link.active .nav-icon,
    .sidebar-menu .nav-link:hover .nav-icon {
        opacity: 1;
    }

    /* Treeview (submenu) */
    .nav-treeview {
        background: rgba(0, 0, 0, .22) !important;
        border-radius: 10px;
        margin: 2px 8px !important;
        padding: 4px 0 !important;
        border: 1px solid rgba(255, 255, 255, .05);
    }

    .nav-treeview .nav-link {
        margin: 0 4px !important;
        padding: 7px 12px 7px 34px !important;
        font-size: .79rem !important;
        color: rgba(255, 255, 255, .65) !important;
        border-radius: 7px !important;
    }

    .nav-treeview .nav-link::before {
        display: none !important;
    }

    .nav-treeview .nav-link:hover {
        color: #fff !important;
        background: rgba(255, 255, 255, .08) !important;
    }

    .nav-treeview .nav-link.active {
        color: #fff !important;
        background: rgba(13, 148, 136, .25) !important;
        box-shadow: none !important;
    }

    /* Scrollbar */
    .sidebar-wrapper::-webkit-scrollbar {
        width: 3px;
    }

    .sidebar-wrapper::-webkit-scrollbar-track {
        background: transparent;
    }

    .sidebar-wrapper::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, .15);
        border-radius: 3px;
    }

    /* Logout */
    .logout-item .nav-link {
        color: rgba(252, 165, 165, .85) !important;
    }

    .logout-item .nav-link:hover {
        background: rgba(239, 68, 68, .12) !important;
        color: #fca5a5 !important;
    }

    /* Nav arrow */
    .nav-arrow {
        transition: transform .2s;
    }

    .menu-open>.nav-link .nav-arrow {
        transform: rotate(90deg);
    }
</style>

{{-- ════════════════════════════════════════════════════════════════════
     TOP NAVBAR
     ════════════════════════════════════════════════════════════════════ --}}
<nav class="app-header navbar navbar-expand">
    <div class="container-fluid px-3">

        {{-- Left: Sidebar toggle + page title + date --}}
        <ul class="navbar-nav align-items-center gap-2">
            <li class="nav-item">
                <a class="nav-icon-btn" data-lte-toggle="sidebar" href="#" role="button" title="Toggle Sidebar">
                    <i class="bi bi-layout-sidebar fs-5"></i>
                </a>
            </li>
            @hasSection('page-title')
                <li class="nav-item d-none d-md-flex align-items-center" style="gap:6px">
                    <span style="width:1px;height:18px;background:rgba(0,0,0,.12);display:inline-block;"></span>
                    <span style="font-size:13px;font-weight:600;color:#1e293b;" class="dark:text-white/90">
                        @yield('page-title')
                    </span>
                </li>
            @endif
            <li class="nav-item d-none d-lg-flex">
                <div class="nav-datetime">
                    <i class="bi bi-calendar3" style="color:var(--brand-teal);font-size:.8rem;"></i>
                    <span>{{ $__dayEn }}</span>
                    <span class="dot-sep"></span>
                    <strong>{{ $__bsToday['day'] }} {{ $__bsToday['month_name'] }} {{ $__bsToday['year'] }}</strong>
                    <span style="font-size:.7rem;opacity:.6;">B.S.</span>
                    <span class="dot-sep"></span>
                    <i class="bi bi-clock" style="color:var(--brand-teal);font-size:.75rem;"></i>
                    <span id="hdr-clock" style="font-variant-numeric:tabular-nums;"></span>
                </div>
            </li>
        </ul>

        {{-- Centre: Academic year pill --}}
        <div class="academic-year-pill d-inline-flex align-items-center border rounded-pill px-3 py-1 shadow-sm"
            style="position:absolute;left:50%;transform:translateX(-50%);">
            <i class="bi bi-mortarboard-fill me-2" style="color:var(--brand-teal);"></i>
            <span class="text-secondary small fw-medium me-1">Session:</span>
            <span class="fw-bold text-dark small">
                @php $getCurrentSession = \App\Models\AcademicSessionModel::getCurrent(); @endphp
                {{ $getCurrentSession->name ?? 'None' }}
            </span>
            <span class="ms-2 d-inline-block rounded-circle bg-success"
                style="width:6px;height:6px;box-shadow:0 0 4px #22c55e;"></span>
        </div>

        {{-- Right: Actions --}}
        <ul class="navbar-nav ms-auto align-items-center gap-1">

            {{-- ── Dark Mode Toggle ─────────────────────────────── --}}
            <li class="nav-item">
                <button id="darkModeBtn" class="nav-icon-btn" title="Toggle Dark Mode" onclick="vsToggleDark()">
                    {{-- Sun (shown in dark mode) --}}
                    <svg id="darkIcon-sun" class="hidden" style="width:17px;height:17px;display:none;" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <circle cx="12" cy="12" r="5" />
                        <path
                            d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" />
                    </svg>
                    {{-- Moon (shown in light mode) --}}
                    <svg id="darkIcon-moon" style="width:16px;height:16px;" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24" stroke-width="2">
                        <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                </button>
            </li>

            {{-- ── Messages ───────────────────────────────────────── --}}
            <li class="nav-item dropdown">
                <button class="nav-icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Messages"
                    id="msgDropBtn">
                    <i class="bi bi-chat-square-text" style="font-size:1rem;"></i>
                    <span class="nav-badge bg-danger text-white badge-pulse" id="header_msg_badge"
                        style="display:none;">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end nav-dropdown-panel" style="width:340px;">
                    <div class="nav-panel-header"
                        style="background:linear-gradient(135deg,#3730a3,#0d9488);color:#fff;">
                        <span><i class="bi bi-chat-square-text me-2"></i>Messages</span>
                        <span id="header_msg_count_text"
                            style="font-size:.7rem;font-weight:500;opacity:.85;text-transform:none;letter-spacing:0;">0
                            unread</span>
                    </div>
                    <div class="nav-dropdown-scroll" id="header_msg_list">
                        <div class="text-center py-4" style="color:#9ca3af;">
                            <i class="bi bi-hourglass-split"
                                style="font-size:1.5rem;opacity:.5;display:block;margin-bottom:8px;"></i>
                            <div style="font-size:.78rem;">Loading…</div>
                        </div>
                    </div>
                    <a href="{{ url('admin/chat') }}" class="drop-view-all" style="color:#3730a3;">
                        View all messages <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </li>

            {{-- ── Notifications ──────────────────────────────────── --}}
            <li class="nav-item dropdown">
                <button class="nav-icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                    title="Notifications" id="notifDropBtn">
                    <i class="bi bi-bell" style="font-size:1rem;"></i>
                    <span class="nav-badge bg-warning text-dark badge-pulse" id="header_notif_badge"
                        style="display:none;">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end nav-dropdown-panel" style="width:330px;">
                    <div class="nav-panel-header"
                        style="background:linear-gradient(135deg,#0d9488,#06b6d4);color:#fff;">
                        <span><i class="bi bi-bell me-2"></i>Notifications</span>
                        <button onclick="markAllNotifsRead()"
                            style="font-size:.7rem;color:rgba(255,255,255,.85);background:none;border:none;cursor:pointer;padding:0;font-weight:500;">
                            Mark all read
                        </button>
                    </div>
                    <div class="nav-dropdown-scroll" id="header_notif_list">
                        <div class="text-center py-4" style="color:#9ca3af;">
                            <i class="bi bi-hourglass-split"
                                style="font-size:1.5rem;opacity:.5;display:block;margin-bottom:8px;"></i>
                            <div style="font-size:.78rem;">Loading…</div>
                        </div>
                    </div>
                    <a href="{{ url($__prefix . '/my_notice_board') }}" class="drop-view-all" style="color:#0d9488;">
                        See all notifications <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </li>

            <li class="nav-item d-none d-md-flex align-items-center" style="height:20px;padding:0 4px;">
                <div style="width:1px;height:100%;background:rgba(0,0,0,.10);"></div>
            </li>

            {{-- ── Profile ─────────────────────────────────────────── --}}
            <li class="nav-item dropdown">
                <a href="#" class="profile-trigger nav-link" data-bs-toggle="dropdown" role="button">
                    <img src="{{ $__u->profileUrl() }}" alt="{{ $__u->name }}"
                        style="border:2px solid {{ $__roleColor }};">
                    <div class="d-none d-md-block" style="line-height:1.3;">
                        <div style="font-size:.78rem;font-weight:600;color:#111827;max-width:110px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                            class="html.dark:text-white/90">
                            {{ $__u->name }}
                        </div>
                        <div style="font-size:.67rem;color:#6b7280;">{{ $__roleLabel }}</div>
                    </div>
                    <i class="bi bi-chevron-down d-none d-md-block" style="font-size:.6rem;color:#9ca3af;"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end nav-dropdown-panel" style="width:248px;">
                    <div class="profile-dropdown-header">
                        <div class="d-flex align-items-center gap-3 position-relative" style="z-index:1;">
                            <img src="{{ $__u->profileUrl() }}" alt="{{ $__u->name }}"
                                class="profile-avatar-ring" style="border-color:{{ $__roleColor }}!important;">
                            <div>
                                <div style="font-size:.85rem;font-weight:700;color:#f1f5f9;line-height:1.2;">
                                    {{ $__u->name }} {{ $__u->last_name }}
                                </div>
                                <div class="mt-1">
                                    <span class="user-role-badge"
                                        style="background:{{ $__roleBg }};color:{{ $__roleColor }};">
                                        {{ $__roleShort }}
                                    </span>
                                </div>
                                @if ($__u->email)
                                    <div
                                        style="font-size:.67rem;color:rgba(255,255,255,.7);margin-top:5px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                        <i class="bi bi-envelope me-1"></i>{{ $__u->email }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="py-1">
                        <a href="{{ url($__prefix . '/account') }}" class="profile-menu-item">
                            <span class="pm-icon" style="background:rgba(55,48,163,.12);color:#3730a3;">
                                <i class="bi bi-person"></i>
                            </span>
                            <div>
                                <div style="font-weight:500;">My Profile</div>
                                <div style="font-size:.7rem;color:#9ca3af;">View & edit account</div>
                            </div>
                        </a>
                        <a href="{{ url($__prefix . '/profile/change_password') }}" class="profile-menu-item">
                            <span class="pm-icon" style="background:rgba(13,148,136,.12);color:#0d9488;">
                                <i class="bi bi-shield-lock"></i>
                            </span>
                            <div>
                                <div style="font-weight:500;">Change Password</div>
                                <div style="font-size:.7rem;color:#9ca3af;">Security settings</div>
                            </div>
                        </a>
                        <a href="{{ url($__prefix . '/dashboard') }}" class="profile-menu-item">
                            <span class="pm-icon" style="background:rgba(6,182,212,.12);color:#06b6d4;">
                                <i class="bi bi-speedometer2"></i>
                            </span>
                            <div>
                                <div style="font-weight:500;">Dashboard</div>
                                <div style="font-size:.7rem;color:#9ca3af;">Back to home</div>
                            </div>
                        </a>
                        {{-- Dark mode toggle (also in profile menu for visibility) --}}
                        <div style="height:1px;background:rgba(0,0,0,.07);margin:4px 0;"></div>
                        <button class="profile-menu-item w-100 text-start" onclick="vsToggleDark()"
                            style="border:none;cursor:pointer;background:transparent;">
                            <span class="pm-icon" style="background:rgba(55,48,163,.12);color:#3730a3;"
                                id="profileDarkIcon">
                                <i class="bi bi-moon-fill"></i>
                            </span>
                            <div>
                                <div style="font-weight:500;" id="profileDarkLabel">Dark Mode</div>
                                <div style="font-size:.7rem;color:#9ca3af;" id="profileDarkSub">Switch appearance
                                </div>
                            </div>
                        </button>
                        <div style="height:1px;background:rgba(0,0,0,.07);margin:4px 0;"></div>
                        <a href="{{ route('tenant.logout', ['subdomain' => tenant('subdomain')]) }}"
                            class="profile-menu-item" style="color:#ef4444!important;"
                            onclick="event.preventDefault();document.getElementById('nav-logout-form').submit();">
                            <span class="pm-icon" style="background:rgba(239,68,68,.1);color:#ef4444;">
                                <i class="bi bi-box-arrow-right"></i>
                            </span>
                            <div>
                                <div style="font-weight:600;">Sign Out</div>
                                <div style="font-size:.7rem;color:#9ca3af;">End your session</div>
                            </div>
                        </a>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</nav>

<form id="nav-logout-form" action="{{ route('logout', ['subdomain' => tenant('subdomain')]) }}" method="POST"
    class="d-none">@csrf</form>

{{-- ════════════════════════════════════════════════════════════════════
     SIDEBAR
     ════════════════════════════════════════════════════════════════════ --}}
<aside class="app-sidebar" data-bs-theme="dark" style="--role-color:{{ $__roleColor }};">

    {{-- Brand --}}
    <div class="sidebar-brand">
        <a href="{{ url($__prefix . '/dashboard') }}" class="brand-link">
            <div class="brand-bg"></div>
            <div class="logo-wrapper">
                <img src="{{ asset('dist/assets/img/school.png') }}" class="brand-image" alt="VidyaSetu">
            </div>
            <div style="z-index:1;">
                <div class="sb-school-name">{{ \App\Models\SiteSetting::get('school_name', 'VidyaSetu') }}</div>
                <div class="sb-school-sub">Bridge of Education</div>
            </div>
        </a>
    </div>

    {{-- User panel --}}
    <div class="user-panel d-flex align-items-center gap-3">
        <div class="user-bg"></div>
        <div class="position-relative avatar-wrapper">
            <img src="{{ $__u->profileUrl() }}" alt="{{ $__u->name }}" class="user-avatar"
                style="border:2px solid {{ $__roleColor }};">
            <span class="online-dot"></span>
        </div>
        <div class="overflow-hidden" style="z-index:1;">
            <a href="{{ url($__prefix . '/account') }}" class="user-name">{{ $__u->name }}
                {{ $__u->last_name }}</a>
            <div class="mt-1">
                <span class="user-role-badge"
                    style="background:{{ $__roleBg }};color:{{ $__roleColor }};">{{ $__roleShort }}</span>
            </div>
        </div>
    </div>

    {{-- Navigation --}}
    <div class="sidebar-wrapper">
        <nav class="mt-1 pb-4">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview"
                style="--role-color:{{ $__roleColor }};">

                @php
                    // ── Helper: is any URL in array active?
                    function vsActive(array $patterns): bool
                    {
                        foreach ($patterns as $p) {
                            if (request()->is($p)) {
                                return true;
                            }
                        }
                        return false;
                    }
                @endphp

                {{-- ══════════════════════════════════════════════════════
                     ADMIN (user_type = 1)
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 1)

                    {{-- ── Dashboard ── --}}
                    <li class="nav-header">School Hub</li>
                    <li class="nav-item">
                        <a href="{{ url('admin/dashboard') }}"
                            class="nav-link {{ request()->is('admin/dashboard') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    {{-- ── Admission ── --}}
                    <li class="nav-header">Admissions</li>
                    @php $admActive = request()->is(['admin/students/create','admin/admission*','admin/students/online*','admin/students/multi*','admin/students/import*','admin/students/category*']); @endphp
                    <li class="nav-item {{ $admActive ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $admActive ? 'active' : '' }}">
                            <i class="nav-icon bi bi-pen-fill"></i>
                            <p>Admission <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ url('admin/students/create') }}"
                                    class="nav-link {{ request()->is('admin/students/create') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-person-plus-fill"></i>
                                    <p>Create Admission</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/admission/online') }}"
                                    class="nav-link {{ request()->is('admin/admission/online*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-globe2"></i>
                                    <p>Online Admission</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/students/multi-class') }}"
                                    class="nav-link {{ request()->is('admin/students/multi-class*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-diagram-3-fill"></i>
                                    <p>Multi Class</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/students/import') }}"
                                    class="nav-link {{ request()->is('admin/students/import*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-upload"></i>
                                    <p>Multiple Import</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/students/category') }}"
                                    class="nav-link {{ request()->is('admin/students/category*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-tags-fill"></i>
                                    <p>Category</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    {{-- ── Student Details ── --}}
                    @php $stuActive = request()->is(['admin/students*']) && !request()->is(['admin/students/create','admin/students/multi*','admin/students/import*','admin/students/category*']); @endphp
                    <li class="nav-item {{ $stuActive ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $stuActive ? 'active' : '' }}">
                            <i class="nav-icon bi bi-mortarboard-fill"></i>
                            <p>Student Details <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ url('admin/students') }}"
                                    class="nav-link {{ request()->is('admin/students') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-list-ul"></i>
                                    <p>Student List</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/students/login-deactivate') }}"
                                    class="nav-link {{ request()->is('admin/students/login-deactivate*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-person-x-fill"></i>
                                    <p>Login Deactivate</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    {{-- ── Parents ── --}}
                    @php $parActive = request()->is('admin/parents*'); @endphp
                    <li class="nav-item {{ $parActive ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $parActive ? 'active' : '' }}">
                            <i class="nav-icon bi bi-house-heart-fill"></i>
                            <p>Parents <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ url('admin/parents') }}"
                                    class="nav-link {{ request()->is('admin/parents') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-people-fill"></i>
                                    <p>Parents List</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/parents/create') }}"
                                    class="nav-link {{ request()->is('admin/parents/create') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-person-plus-fill"></i>
                                    <p>Add Parent</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/parents/login-deactivate') }}"
                                    class="nav-link {{ request()->is('admin/parents/login-deactivate*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-person-x-fill"></i>
                                    <p>Login Deactivate</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    {{-- ── Employee ── --}}
                    @php $empActive = request()->is(['admin/employees*']); @endphp
                    <li class="nav-item {{ $empActive ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $empActive ? 'active' : '' }}">
                            <i class="nav-icon bi bi-people-fill"></i>
                            <p>Employee <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ url('admin/employees') }}"
                                    class="nav-link {{ request()->is('admin/employees') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-card-list"></i>
                                    <p>Employee List</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/employees/department') }}"
                                    class="nav-link {{ request()->is('admin/employees/department*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-building"></i>
                                    <p>Departments</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/employees/designation') }}"
                                    class="nav-link {{ request()->is('admin/employees/designation*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-award-fill"></i>
                                    <p>Designations</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/employees/permissions') }}"
                                    class="nav-link {{ request()->is('admin/employees/permissions*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-shield-check-fill"></i>
                                    <p>Permissions</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{ url('admin/employees/create') }}"
                                    class="nav-link {{ request()->is('admin/employees/create') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-person-plus-fill"></i>
                                    <p>Add Employee</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('admin/employees/login-deactivate') }}"
                                    class="nav-link {{ request()->is('admin/employees/login-deactivate*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-person-x-fill"></i>
                                    <p>Login Deactivate</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    {{-- ── Academics ── --}}
                    <li class="nav-header">Academics</li>
                    @php
                        // Ensure the patterns match your actual URL structure
                        $acaA = request()->is([
                            'admin/classes*',
                            'admin/section*',
                            'admin/subject*',
                            'admin/assign_class_teacher*',
                            'admin/assign_subject*',
                            'admin/class_timetable*',
                            'admin/class_timetables*',
                        ]);
                    @endphp

                    <li class="nav-item {{ $acaA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $acaA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-journal-bookmark-fill"></i>
                            <p>Classes & Subjects <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/classes', 'bi-building', 'Classes'], ['admin/sections', 'bi-grid', 'Sections'], ['admin/subjects', 'bi-journal-bookmark-fill', 'Subjects'], ['admin/assign_subjects', 'bi-pencil-square', 'Assign Subject'], ['admin/assign_class_teacher/list', 'bi-person-check-fill', 'Class Teacher Assign'], ['admin/class_timetables', 'bi-calendar3-week', 'Class Timetable'], ['admin/class_timetables/teacher', 'bi-person-video3', 'Teacher Timetable']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    @php $exA = request()->is('admin/examination*'); @endphp
                    <li class="nav-item {{ $exA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $exA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-clipboard2-check-fill"></i>
                            <p>Assessments <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/examination/exam/list', 'bi-card-list', 'Exam List'], ['admin/examination/exam_schedule', 'bi-calendar-event-fill', 'Schedule'], ['admin/examination/marks_register', 'bi-table', 'Marks Register'], ['admin/examination/marks_grade/list', 'bi-award-fill', 'Marks Grade']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    @php $hwA = request()->is('admin/homework*'); @endphp
                    <li class="nav-item {{ $hwA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $hwA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-journal-text"></i>
                            <p>Homework <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/homework/homework', 'bi-pencil-fill', 'Assign Homework'], ['admin/homework/homework_report', 'bi-file-earmark-bar-graph-fill', 'Report']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    @php $atA = request()->is('admin/attendance*'); @endphp
                    <li class="nav-item {{ $atA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $atA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-person-check"></i>
                            <p>Attendance <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/attendance/student_attendance', 'bi-calendar-check', 'Student Attendance'], ['admin/attendance/attendance_report', 'bi-bar-chart-line-fill', 'Student Report'], ['admin/attendance/teacher_attendance', 'bi-pencil-square', 'Employee Attendance'], ['admin/attendance/teacher_attendance_report', 'bi-bar-chart-fill', 'Employee Report']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    @php $upgA = request()->is('admin/academic*') || request()->is('admin/academic-sessions*'); @endphp
                    <li class="nav-item {{ $upgA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $upgA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-arrow-up-circle-fill"></i>
                            <p>Academic Upgrade <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('admin.sms.academic.index') }}"
                                    class="nav-link {{ request()->routeIs('admin.sms.academic.index') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-mortarboard-fill"></i>
                                    <p>Control Center</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.sms.academic-sessions.index') }}"
                                    class="nav-link {{ request()->routeIs('admin.sms.academic-sessions.*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-calendar3-range"></i>
                                    <p>Manage Sessions</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.academic.setup') }}"
                                    class="nav-link {{ request()->routeIs('admin.academic.*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-sliders"></i>
                                    <p>Upgrade Students</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    {{-- ── Finance ── --}}
                    <li class="nav-header">Finance</li>
                    @php $payA = request()->is('admin/staff-payslips*') || request()->is('admin/payroll*'); @endphp
                    <li class="nav-item {{ $payA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $payA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-receipt-cutoff"></i>
                            <p>Payroll <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/payroll/templates', 'bi-diagram-3-fill', 'Salary Template'], ['admin/payroll/assignments', 'bi-person-lines-fill', 'Salary Assign'], ['admin/payroll/payments', 'bi-cash-stack', 'Salary Payment'], ['admin/staff-payslips', 'bi-receipt-cutoff', 'Payslips'], ['admin/payroll/advances', 'bi-cash-coin', 'Advance Salary'], ['admin/payroll/leave-categories', 'bi-tags-fill', 'Leave Category'], ['admin/payroll/leaves', 'bi-calendar2-check', 'Leave Applications'], ['admin/payroll/awards', 'bi-award-fill', 'Award']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    @php $feA = request()->is(['admin/fee_type*','admin/fee*','admin/fee_group*']); @endphp
                    <li class="nav-item {{ $feA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $feA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-cash-coin"></i>
                            <p>Fee Management <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/fee_type/list', 'bi-tags-fill', 'Fee Types'], ['admin/fee_group/list', 'bi-collection-fill', 'Fee Groups'], ['admin/fee_group/allocate', 'bi-people-fill', 'Fees Allocation'], ['admin/fee/list', 'bi-receipt-cutoff', 'Student Fees'], ['admin/fee/add', 'bi-plus-circle-fill', 'Assign Fee'], ['admin/fee/report', 'bi-bar-chart-line-fill', 'Payment Report']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    @php $oaA = request()->is('admin/office-accounting*'); @endphp
                    <li class="nav-item {{ $oaA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $oaA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-wallet2"></i>
                            <p>Office Accounting <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/office-accounting/accounts', 'bi-bank', 'Account'], ['admin/office-accounting/deposits', 'bi-arrow-down-circle', 'New Deposit'], ['admin/office-accounting/expenses', 'bi-arrow-up-circle', 'New Expense'], ['admin/office-accounting/transactions', 'bi-list-ol', 'All Transactions'], ['admin/office-accounting/voucher-heads', 'bi-tags-fill', 'Voucher Head']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('admin.finance-report.index') }}"
                            class="nav-link {{ request()->routeIs('admin.finance-report.*') || request()->is('admin/office-accounting/advanced-report*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-graph-up-arrow"></i>
                            <p>Advanced Report</p>
                        </a>
                    </li>

                    {{-- ── Operations ── --}}
                    <li class="nav-header">Operations</li>
                    @php $lbA = request()->is('admin/library*'); @endphp
                    <li class="nav-item {{ $lbA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $lbA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-book-fill"></i>
                            <p>Library <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/library/book/list', 'bi-journals', 'Books'], ['admin/library/issue/list', 'bi-journal-arrow-up', 'Issue / Return'], ['admin/library/fine/list', 'bi-cash-coin', 'Fines'], ['admin/library/return_policy', 'bi-journal-text', 'Return Policy']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    @php $certA = request()->is('admin/certificate*'); @endphp
                    <li class="nav-item {{ $certA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $certA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-patch-check"></i>
                            <p>Certificates <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/certificate/list', 'bi-list-ul', 'Templates'], ['admin/certificate/student-generate', 'bi-mortarboard', 'Student Certificate'], ['admin/certificate/employee-generate', 'bi-person-badge', 'Employee Certificate']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    @php $icA = request()->is('admin/id_card*'); @endphp
                    <li class="nav-item {{ $icA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $icA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-person-badge-fill"></i>
                            <p>ID Cards <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/id_card/list', 'bi-layout-text-sidebar-reverse', 'Templates'], ['admin/id_card/student_generate', 'bi-people-fill', 'Student IDs'], ['admin/id_card/staff_generate', 'bi-person-workspace', 'Staff IDs']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    {{-- ── Communication ── --}}
                    <li class="nav-header">Communication</li>
                    <li class="nav-item">
                        <a href="{{ url('admin/chat') }}"
                            class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-chat-dots-fill"></i>
                            <p>Messages</p>
                        </a>
                    </li>
                    @php $cmA = request()->is('admin/communicate*'); @endphp
                    <li class="nav-item {{ $cmA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $cmA ? 'active' : '' }}">
                            <i class="nav-icon bi bi-megaphone-fill"></i>
                            <p>Broadcasts <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/communicate/notice_board', 'bi-pin-angle-fill', 'Notice Board'], ['admin/communicate/send_email', 'bi-envelope-fill', 'Send Email']] as [$u, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    {{-- ── Website / CMS ── --}}
                    @php $__feActive = request()->routeIs('admin.frontend.*'); @endphp
                    <li class="nav-header">Website</li>
                    <li class="nav-item {{ $__feActive ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $__feActive ? 'active' : '' }}">
                            <i class="nav-icon bi bi-globe2"></i>
                            <p>CMS / Frontend <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin.frontend.setting.index', 'bi-gear-fill', 'Settings'], ['admin.frontend.menus.index', 'bi-list-ul', 'Menu'], ['admin.frontend.page-section.index', 'bi-layout-split', 'Page Sections'], ['admin.frontend.manage-page.index', 'bi-file-earmark-text-fill', 'Manage Pages'], ['admin.frontend.sliders.index', 'bi-images', 'Sliders'], ['admin.frontend.features.index', 'bi-stars', 'Features'], ['admin.frontend.testimonials.index', 'bi-chat-quote-fill', 'Testimonials'], ['admin.frontend.services.index', 'bi-briefcase-fill', 'Services'], ['admin.frontend.faqs.index', 'bi-question-circle-fill', 'FAQs'], ['admin.frontend.gallery-categories.index', 'bi-folder2-open', 'Gallery Categories'], ['admin.frontend.galleries.index', 'bi-grid-3x3-gap-fill', 'Gallery'], ['admin.frontend.news.index', 'bi-newspaper', 'News']] as [$rn, $i, $l])
                                <li class="nav-item">
                                    <a href="{{ route($rn, $rn === 'admin.frontend.page-section.index' ? 'home' : []) }}"
                                        class="nav-link {{ request()->routeIs(str_replace('.index', '.*', $rn)) ? 'active' : '' }}">
                                        <i class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>

                    {{-- ── Support ── --}}
                    <li class="nav-header">Support</li>
                    @php
                        $__hasPendingReq = \App\Models\ImpersonationRequest::where(
                            'tenant_id',
                            auth()->user()->tenant_id ?? '',
                        )
                            ->where('status', 'pending')
                            ->where('expires_at', '>', now())
                            ->exists();
                    @endphp
                    <li class="nav-item">
                        <a href="{{ route('admin.support-access.index') }}"
                            class="nav-link {{ request()->routeIs('admin.support-access.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-headset"></i>
                            <p>
                                Request Support
                                @if ($__hasPendingReq)
                                    <span class="badge badge-warning right"
                                        style="font-size:9px;padding:2px 6px;border-radius:10px;background:#d97706;color:#fff;margin-left:4px;">Pending</span>
                                @endif
                            </p>
                        </a>
                    </li>

                    {{-- ── Account ── --}}
                    <li class="nav-header">Account</li>
                    @foreach ([['admin/account', 'bi-person-circle', 'My Account', 'admin/account*'], ['admin/profile/change_password', 'bi-shield-lock-fill', 'Change Password', 'admin/change_password*']] as [$u, $i, $l, $m])
                        <li class="nav-item">
                            <a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}">
                                <i class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a>
                        </li>
                    @endforeach

                @endif {{-- /admin --}}

                {{-- ══════════════════════════════════════════════════════
                     EMPLOYEE (user_type = 2)
                     Single dashboard, items gated by AccessRole permissions.
                     School admin (type=1) never enters this block.
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 2)
                    {{-- Dashboard — always visible --}}
                    <li class="nav-header">School Hub</li>
                    <li class="nav-item">
                        <a href="{{ url('admin/dashboard') }}"
                            class="nav-link {{ request()->is('admin/dashboard') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    {{-- Students --}}
                    @if ($__u->canAccess('students_records') || $__u->canAccess('student_add_update'))
                        <li class="nav-header">Students</li>
                        @if ($__u->canAccess('student_add_update'))
                            @php $admE = request()->is(['admin/students/create','admin/admission*']); @endphp
                            <li class="nav-item {{ $admE ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $admE ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-pen-fill"></i>
                                    <p>Admission <i class="nav-arrow bi bi-chevron-right"></i></p>
                                </a>
                                <ul class="nav nav-treeview">
                                    <li class="nav-item">
                                        <a href="{{ url('admin/students/create') }}"
                                            class="nav-link {{ request()->is('admin/students/create') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-person-plus-fill"></i>
                                            <p>Create Admission</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ url('admin/students/multi-class') }}"
                                            class="nav-link {{ request()->is('admin/students/multi-class*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-diagram-3-fill"></i>
                                            <p>Multi Class</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ url('admin/students/import') }}"
                                            class="nav-link {{ request()->is('admin/students/import*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-upload"></i>
                                            <p>Import Students</p>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        @endif
                        @if ($__u->canAccess('students_records'))
                            <li class="nav-item">
                                <a href="{{ url('admin/students') }}"
                                    class="nav-link {{ request()->is('admin/students') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-mortarboard-fill"></i>
                                    <p>Student List</p>
                                </a>
                            </li>
                        @endif
                    @endif

                    {{-- Staff --}}
                    @if ($__u->canAccess('all_staffs') || $__u->canAccess('staff_assigned'))
                        <li class="nav-item">
                            <a href="{{ url('admin/employees') }}"
                                class="nav-link {{ request()->is('admin/employees') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-people-fill"></i>
                                <p>Staff List</p>
                            </a>
                        </li>
                    @endif

                    {{-- Academics --}}
                    @if ($__u->canAccess('section') || $__u->canAccess('subjects') || $__u->canAccess('routine'))
                        <li class="nav-header">Academics</li>
                        @php $acaE = request()->is(['admin/classes*','admin/section*','admin/subject*','admin/class_timetable*']); @endphp
                        <li class="nav-item {{ $acaE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $acaE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-journal-bookmark-fill"></i>
                                <p>Classes & Subjects <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @if ($__u->canAccess('section'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/classes') }}"
                                            class="nav-link {{ request()->is('admin/classes*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-building"></i>
                                            <p>Classes</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ url('admin/sections') }}"
                                            class="nav-link {{ request()->is('admin/sections*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-grid"></i>
                                            <p>Sections</p>
                                        </a>
                                    </li>
                                @endif
                                @if ($__u->canAccess('subjects'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/subjects') }}"
                                            class="nav-link {{ request()->is('admin/subjects*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-journal-bookmark-fill"></i>
                                            <p>Subjects</p>
                                        </a>
                                    </li>
                                @endif
                                @if ($__u->canAccess('routine'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/class_timetables') }}"
                                            class="nav-link {{ request()->is('admin/class_timetables*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-calendar3-week"></i>
                                            <p>Timetable</p>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    {{-- Assessments / Exam --}}
                    @if ($__u->canAccess('result'))
                        @php $exE = request()->is('admin/examination*'); @endphp
                        <li class="nav-item {{ $exE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $exE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-clipboard2-check-fill"></i>
                                <p>Assessments <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ([['admin/examination/exam/list', 'bi-card-list', 'Exam List'], ['admin/examination/marks_register', 'bi-table', 'Marks Register']] as [$u, $i, $l])
                                    <li class="nav-item">
                                        <a href="{{ url($u) }}"
                                            class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                            <i class="nav-icon bi {{ $i }}"></i>
                                            <p>{{ $l }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif

                    {{-- Homework --}}
                    @if ($__u->canAccess('homework'))
                        @php $hwE = request()->is('admin/homework*'); @endphp
                        <li class="nav-item {{ $hwE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $hwE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-journal-text"></i>
                                <p>Homework <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ([['admin/homework/homework', 'bi-pencil-fill', 'Assign'], ['admin/homework/homework_report', 'bi-bar-chart-line-fill', 'Report']] as [$u, $i, $l])
                                    <li class="nav-item">
                                        <a href="{{ url($u) }}"
                                            class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                            <i class="nav-icon bi {{ $i }}"></i>
                                            <p>{{ $l }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif

                    {{-- Attendance --}}
                    @if ($__u->canAccess('daily_attendance') || $__u->canAccess('group_attendance'))
                        @php $atE = request()->is('admin/attendance*'); @endphp
                        <li class="nav-item {{ $atE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $atE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-person-check"></i>
                                <p>Attendance <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ([['admin/attendance/student_attendance', 'bi-calendar-check', 'Student Attendance'], ['admin/attendance/attendance_report', 'bi-bar-chart-line-fill', 'Report']] as [$u, $i, $l])
                                    <li class="nav-item">
                                        <a href="{{ url($u) }}"
                                            class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                            <i class="nav-icon bi {{ $i }}"></i>
                                            <p>{{ $l }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif

                    {{-- Fee Management --}}
                    @if ($__u->canAccess('fee_collection') || $__u->canAccess('fee_report'))
                        <li class="nav-header">Finance</li>
                        @php $feE = request()->is(['admin/fee*','admin/fee_type*','admin/fee_group*']); @endphp
                        <li class="nav-item {{ $feE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $feE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-cash-coin"></i>
                                <p>Fee Management <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @if ($__u->canAccess('fee_collection'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/fee/list') }}"
                                            class="nav-link {{ request()->is('admin/fee/list*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-receipt-cutoff"></i>
                                            <p>Student Fees</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ url('admin/fee/add') }}"
                                            class="nav-link {{ request()->is('admin/fee/add*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-plus-circle-fill"></i>
                                            <p>Assign Fee</p>
                                        </a>
                                    </li>
                                @endif
                                @if ($__u->canAccess('fee_report'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/fee/report') }}"
                                            class="nav-link {{ request()->is('admin/fee/report*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-bar-chart-line-fill"></i>
                                            <p>Payment Report</p>
                                        </a>
                                    </li>
                                @endif
                                @if ($__u->canAccess('fee_type_manage'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/fee_type/list') }}"
                                            class="nav-link {{ request()->is('admin/fee_type*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-tags-fill"></i>
                                            <p>Fee Types</p>
                                        </a>
                                    </li>
                                @endif
                                @if ($__u->canAccess('fee_group_manage'))
                                    <li class="nav-item">
                                        <a href="{{ url('admin/fee_group/list') }}"
                                            class="nav-link {{ request()->is('admin/fee_group*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-collection-fill"></i>
                                            <p>Fee Groups</p>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    {{-- Library --}}
                    @if ($__u->canAccess('library'))
                        <li class="nav-header">Operations</li>
                        @php $lbE = request()->is('admin/library*'); @endphp
                        <li class="nav-item {{ $lbE ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $lbE ? 'active' : '' }}">
                                <i class="nav-icon bi bi-book-fill"></i>
                                <p>Library <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ([['admin/library/book/list', 'bi-journals', 'Books'], ['admin/library/issue/list', 'bi-journal-arrow-up', 'Issue / Return'], ['admin/library/fine/list', 'bi-cash-coin', 'Fines']] as [$u, $i, $l])
                                    <li class="nav-item">
                                        <a href="{{ url($u) }}"
                                            class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}">
                                            <i class="nav-icon bi {{ $i }}"></i>
                                            <p>{{ $l }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif

                    {{-- Communication --}}
                    @if ($__u->canAccess('notification') || $__u->canAccess('send_sms'))
                        <li class="nav-header">Communication</li>
                        <li class="nav-item">
                            <a href="{{ url('admin/chat') }}"
                                class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-chat-dots-fill"></i>
                                <p>Messages</p>
                            </a>
                        </li>
                        @if ($__u->canAccess('notification'))
                            <li class="nav-item">
                                <a href="{{ url('admin/communicate/notice_board') }}"
                                    class="nav-link {{ request()->is('admin/communicate/notice_board*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-pin-angle-fill"></i>
                                    <p>Notice Board</p>
                                </a>
                            </li>
                        @endif
                    @endif

                    {{-- Reports --}}
                    @if ($__u->canAccess('daily_report') || $__u->canAccess('analytics'))
                        <li class="nav-header">Reports</li>
                        @if ($__u->canAccess('daily_report'))
                            <li class="nav-item">
                                <a href="{{ url('admin/report/daily') }}"
                                    class="nav-link {{ request()->is('admin/report/daily*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-file-earmark-bar-graph-fill"></i>
                                    <p>Daily Report</p>
                                </a>
                            </li>
                        @endif
                        @if ($__u->canAccess('analytics'))
                            <li class="nav-item">
                                <a href="{{ url('admin/analytics') }}"
                                    class="nav-link {{ request()->is('admin/analytics*') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-graph-up-arrow"></i>
                                    <p>Analytics</p>
                                </a>
                            </li>
                        @endif
                    @endif

                    {{-- Account — always visible --}}
                    <li class="nav-header">Account</li>
                    <li class="nav-item">
                        <a href="{{ route('sms.employee.leaves') }}"
                            class="nav-link {{ request()->routeIs('sms.employee.leaves*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-calendar2-check-fill"></i>
                            <p>My Leave Request</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ url('admin/account') }}"
                            class="nav-link {{ request()->is('admin/account*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-person-circle"></i>
                            <p>My Account</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ url('admin/profile/change_password') }}"
                            class="nav-link {{ request()->is('admin/change_password*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-shield-lock-fill"></i>
                            <p>Change Password</p>
                        </a>
                    </li>
                @endif

                {{-- ══════════════════════════════════════════════════════
                     STUDENT (3)
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 3)
                    <li class="nav-header">Main</li>
                    @foreach ([['student/dashboard', 'bi-speedometer2', 'Dashboard', 'student/dashboard'], ['student/my_subject', 'bi-journal-bookmark-fill', 'My Subjects', 'student/my_subject*'], ['student/my_timetable', 'bi-calendar3-week', 'My Timetable', 'student/my_timetable*'], ['student/my_exam_timetable', 'bi-calendar-event-fill', 'Exam Timetable', 'student/my_exam_timetable*'], ['student/my_exam_result', 'bi-award-fill', 'Exam Results', 'student/my_exam_result*'], ['student/my_attendance', 'bi-calendar-check', 'My Attendance', 'student/my_attendance*'], ['student/my_notice_board', 'bi-pin-angle-fill', 'Notice Board', 'student/my_notice_board*'], ['student/my_homework', 'bi-pencil-square', 'My Homework', 'student/my_homework*'], ['student/my_submitted_homework', 'bi-check2-square', 'Submitted', 'student/my_submitted_homework*'], ['student/my_fees', 'bi-cash-coin', 'My Fees', 'student/my_fees*'], ['student/my_calender', 'bi-calendar3', 'My Calendar', 'student/my_calender*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                    <li class="nav-header">Library</li>
                    @foreach ([['student/library/my_books', 'bi-book-fill', 'My Books', 'student/library/my_books*'], ['student/library/my_fines', 'bi-cash-coin', 'Library Fines', 'student/library/my_fines*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                    <li class="nav-header">Communication</li>
                    <li class="nav-item"><a href="{{ url('admin/chat') }}"
                            class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-chat-dots-fill"></i>
                            <p>Messages</p>
                        </a></li>
                    <li class="nav-header">Account</li>
                    @foreach ([['student/account', 'bi-person-circle', 'My Account', 'student/account*'], ['student/profile/change_password', 'bi-shield-lock-fill', 'Change Password', 'student/change_password*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                @endif

                {{-- ══════════════════════════════════════════════════════
                     PARENT (4)
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 4)
                    <li class="nav-header">Main</li>
                    @foreach ([['parent/dashboard', 'bi-speedometer2', 'Dashboard', 'parent/dashboard'], ['parent/my_student', 'bi-people-fill', 'My Children', 'parent/my_student*'], ['parent/my_notice_board', 'bi-pin-angle-fill', 'Notice Board', 'parent/my_notice_board*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                    <li class="nav-header">Communication</li>
                    <li class="nav-item"><a href="{{ url('admin/chat') }}"
                            class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-chat-dots-fill"></i>
                            <p>Messages</p>
                        </a></li>
                    <li class="nav-header">Account</li>
                    @foreach ([['parent/account', 'bi-person-circle', 'My Account', 'parent/account*'], ['parent/profile/change_password', 'bi-shield-lock-fill', 'Change Password', 'parent/change_password*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                @endif

                {{-- ══════════════════════════════════════════════════════
                     ACCOUNTANT (5)
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 5)
                    <li class="nav-header">Main</li>
                    <li class="nav-item"><a href="{{ url('accountant/dashboard') }}"
                            class="nav-link {{ request()->is('accountant/dashboard*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a></li>
                    <li class="nav-header">Fee Management</li>
                    @foreach ([['accountant/fee/list', 'bi-cash-coin', 'Fee Collection', 'accountant/fee*'], ['accountant/fee/report', 'bi-bar-chart-line-fill', 'Payment Report', 'accountant/fee/report*'], ['admin/library/fine/list', 'bi-book-half', 'Library Fines', 'admin/library/fine*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                    <li class="nav-header">Communication</li>
                    <li class="nav-item"><a href="{{ url('admin/chat') }}"
                            class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-chat-dots-fill"></i>
                            <p>Messages</p>
                        </a></li>
                    <li class="nav-header">Account</li>
                    @foreach ([['accountant/account', 'bi-person-circle', 'My Account', 'accountant/account*'], ['accountant/profile/change_password', 'bi-shield-lock-fill', 'Change Password', 'accountant/change_password*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                @endif

                {{-- ══════════════════════════════════════════════════════
                     LIBRARIAN (6)
                     ══════════════════════════════════════════════════════ --}}
                @if ($__type == 6)
                    <li class="nav-header">Main</li>
                    <li class="nav-item"><a href="{{ url('librarian/dashboard') }}"
                            class="nav-link {{ request()->is('librarian/dashboard*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a></li>
                    <li class="nav-header">Book Management</li>
                    @php $lbBA=request()->is('admin/library*'); @endphp
                    <li class="nav-item {{ $lbBA ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $lbBA ? 'active' : '' }}"><i
                                class="nav-icon bi bi-book-fill"></i>
                            <p>Library <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ([['admin/library/book/list', 'bi-journals', 'Books'], ['admin/library/issue/list', 'bi-journal-arrow-up', 'Issue / Return'], ['admin/library/fine/list', 'bi-cash-coin', 'Fines'], ['admin/library/return_policy', 'bi-journal-text', 'Return Policy']] as [$u, $i, $l])
                                <li class="nav-item"><a href="{{ url($u) }}"
                                        class="nav-link {{ request()->is($u . '*') ? 'active' : '' }}"><i
                                            class="nav-icon bi {{ $i }}"></i>
                                        <p>{{ $l }}</p>
                                    </a></li>
                            @endforeach
                        </ul>
                    </li>
                    <li class="nav-header">Communication</li>
                    <li class="nav-item"><a href="{{ url('admin/chat') }}"
                            class="nav-link {{ request()->is('admin/chat*') ? 'active' : '' }}"><i
                                class="nav-icon bi bi-chat-dots-fill"></i>
                            <p>Messages</p>
                        </a></li>
                    <li class="nav-header">Account</li>
                    @foreach ([['librarian/account', 'bi-person-circle', 'My Account', 'librarian/account*'], ['librarian/profile/change_password', 'bi-shield-lock-fill', 'Change Password', 'librarian/change_password*']] as [$u, $i, $l, $m])
                        <li class="nav-item"><a href="{{ url($u) }}"
                                class="nav-link {{ request()->is($m) ? 'active' : '' }}"><i
                                    class="nav-icon bi {{ $i }}"></i>
                                <p>{{ $l }}</p>
                            </a></li>
                    @endforeach
                @endif

                {{-- Sign Out --}}
                <li class="nav-item logout-item"
                    style="margin-top:10px;border-top:1px solid rgba(255,255,255,.07);padding-top:6px;">
                    <a href="{{ route('logout', ['subdomain' => tenant('subdomain')]) }}" class="nav-link"
                        onclick="event.preventDefault();document.getElementById('sidebar-logout-form').submit();">
                        <i class="nav-icon bi bi-box-arrow-right"></i>
                        <p>Sign Out</p>
                    </a>
                </li>

            </ul>
        </nav>
    </div>
</aside>

<form id="sidebar-logout-form" action="{{ route('logout', ['subdomain' => tenant('subdomain')]) }}" method="POST"
    class="d-none">@csrf</form>

{{-- ════════════════════════════════════════════════════════════════════
     SCRIPTS
     ════════════════════════════════════════════════════════════════════ --}}
<script>
    (function() {

        /* ── Clock ─────────────────────────────────────────────────────── */
        function tick() {
            var el = document.getElementById('hdr-clock');
            if (el) el.textContent = new Date().toLocaleTimeString('en-US', {
                timeZone: 'Asia/Kathmandu',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            });
        }
        tick();
        setInterval(tick, 1000);

        /* ── Dark Mode ─────────────────────────────────────────────────── */
        window.vsToggleDark = function() {
            var html = document.documentElement;
            var isDark = html.classList.toggle('dark');
            localStorage.setItem('vs_theme', isDark ? 'dark' : 'light');
            updateDarkIcons(isDark);
        };

        function updateDarkIcons(isDark) {
            var sun = document.getElementById('darkIcon-sun');
            var moon = document.getElementById('darkIcon-moon');
            if (sun && moon) {
                sun.style.display = isDark ? 'block' : 'none';
                moon.style.display = isDark ? 'none' : 'block';
            }
            var pIcon = document.getElementById('profileDarkIcon');
            var pLabel = document.getElementById('profileDarkLabel');
            var pSub = document.getElementById('profileDarkSub');
            if (pIcon) pIcon.innerHTML = isDark ? '<i class="bi bi-sun-fill"></i>' :
                '<i class="bi bi-moon-fill"></i>';
            if (pLabel) pLabel.textContent = isDark ? 'Light Mode' : 'Dark Mode';
            if (pSub) pSub.textContent = isDark ? 'Switch to light' : 'Switch appearance';
        }

        // Sync icons with current state on load
        document.addEventListener('DOMContentLoaded', function() {
            var isDark = document.documentElement.classList.contains('dark');
            updateDarkIcons(isDark);
        });

        /* ── Unread messages ───────────────────────────────────────────── */
        function fetchUnreadMessages() {
            fetch('{{ url('admin/chat/global-unread') }}', {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(r => r.json())
                .then(res => {
                    var badge = document.getElementById('header_msg_badge');
                    var text = document.getElementById('header_msg_count_text');
                    var list = document.getElementById('header_msg_list');
                    if (!badge) return;
                    if (res.count > 0) {
                        badge.textContent = res.count > 99 ? '99+' : res.count;
                        badge.style.display = 'flex';
                        text.textContent = res.count + ' unread';
                    } else {
                        badge.style.display = 'none';
                        text.textContent = '0 unread';
                    }
                    list.innerHTML = res.html;
                }).catch(() => {});
        }

        /* ── Notifications ─────────────────────────────────────────────── */
        function fetchNotifications() {
            fetch('{{ url('admin/notifications/global') }}', {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(r => r.json())
                .then(res => {
                    var badge = document.getElementById('header_notif_badge');
                    var list = document.getElementById('header_notif_list');
                    if (!badge) return;
                    if (res.count > 0) {
                        badge.textContent = res.count > 99 ? '99+' : res.count;
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                    }
                    list.innerHTML = res.html;
                }).catch(() => {});
        }

        window.markAllNotifsRead = function() {
            fetch('{{ url('notifications/mark-read') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                }
            }).then(() => fetchNotifications()).catch(() => {});
        };

        document.addEventListener('DOMContentLoaded', function() {
            fetchUnreadMessages();
            fetchNotifications();
            setInterval(fetchUnreadMessages, 10000);
            setInterval(fetchNotifications, 30000);
            var msgBtn = document.getElementById('msgDropBtn');
            var notifBtn = document.getElementById('notifDropBtn');
            if (msgBtn) msgBtn.addEventListener('click', fetchUnreadMessages);
            if (notifBtn) notifBtn.addEventListener('click', fetchNotifications);
        });

    })();
</script>
