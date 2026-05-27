<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>{{ tenant('name') ?? config('app.name') }}</title>

  {{-- Fonts & Icons --}}
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" />

  <style>
    /* ── Design tokens ─────────────────────────────── */
    :root {
      --vs-bg:       #07111C;
      --vs-surface:  #0C1B2E;
      --vs-card:     #0F2340;
      --vs-border:   rgba(0,200,168,0.13);
      --vs-teal:     #00C8A8;
      --vs-teal-bg:  rgba(0,200,168,0.11);
      --vs-green:    #34D399;
      --vs-blue:     #60A5FA;
      --vs-orange:   #FB923C;
      --vs-red:      #F87171;
      --vs-yellow:   #FCD34D;
      --vs-text:     #DCF0EC;
      --vs-sub:      #7AAEC0;
      --vs-muted:    #3D6680;
      --vs-header-h: 68px;
      --vs-bottom-h: 70px;
    }

    *, *::before, *::after { box-sizing: border-box; }

    html, body {
      margin: 0; padding: 0;
      height: 100%; width: 100%;
      font-family: 'Outfit', sans-serif;
      background: #030810;
      color: var(--vs-text);
      -webkit-font-smoothing: antialiased;
      overflow: hidden;
    }

    /* ── App shell ─────────────────────────────────── */
    .vs-app {
      height: 100dvh;
      max-width: 430px;
      margin: 0 auto;
      position: relative;
      background: var(--vs-bg);
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    /* ── Top Header ────────────────────────────────── */
    .vs-header {
      position: absolute;
      top: 0; left: 0; right: 0;
      height: var(--vs-header-h);
      background: linear-gradient(180deg, var(--vs-surface) 60%, transparent 100%);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border-bottom: 1px solid var(--vs-border);
      z-index: 100;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .vs-header-row {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 0 16px;
    }

    .vs-school-logo {
      width: 38px; height: 38px;
      border-radius: 11px;
      background: linear-gradient(135deg, #0E5C4A 0%, #00C8A8 100%);
      display: flex; align-items: center; justify-content: center;
      font-size: 12px; font-weight: 800; color: #fff;
      flex-shrink: 0;
    }

    .vs-school-info { flex: 1; min-width: 0; }
    .vs-school-name {
      font-size: 14px; font-weight: 700;
      color: var(--vs-text); line-height: 1.2;
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .vs-school-date { font-size: 10px; color: var(--vs-sub); margin-top: 1px; }

    .vs-header-actions { display: flex; gap: 8px; align-items: center; flex-shrink: 0; }

    .vs-icon-btn {
      width: 36px; height: 36px;
      border-radius: 10px;
      background: var(--vs-teal-bg);
      border: 1px solid var(--vs-border);
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; position: relative;
      text-decoration: none; color: var(--vs-teal);
      transition: background 0.15s;
    }
    .vs-icon-btn:hover { background: rgba(0,200,168,0.18); color: var(--vs-teal); }

    .vs-avatar-btn {
      width: 36px; height: 36px;
      border-radius: 10px;
      background: linear-gradient(135deg, #1A3A5C 0%, #2A5A8C 100%);
      border: 1px solid rgba(0,200,168,0.3);
      display: flex; align-items: center; justify-content: center;
      font-size: 11px; font-weight: 800; color: var(--vs-teal);
      cursor: pointer; text-decoration: none; flex-shrink: 0;
    }

    .vs-notif-badge {
      position: absolute; top: -3px; right: -3px;
      width: 16px; height: 16px;
      border-radius: 999px;
      background: var(--vs-red);
      border: 2px solid var(--vs-surface);
      font-size: 8px; font-weight: 800; color: #fff;
      display: flex; align-items: center; justify-content: center;
    }

    /* secondary row: exam pill + lang (hidden if not needed) */
    .vs-header-sub {
      padding: 0 16px 4px;
      display: flex; align-items: center; gap: 8px;
    }
    .vs-exam-pill {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 2px 10px; border-radius: 99px;
      background: rgba(255,255,255,0.06);
      border: 1px solid rgba(255,255,255,0.1);
      font-size: 10px; font-weight: 600;
      color: rgba(255,255,255,0.55);
      cursor: pointer; text-decoration: none; white-space: nowrap;
    }
    .vs-exam-pill:hover { color: var(--vs-teal); border-color: var(--vs-border); }

    /* ── Scrollable content ─────────────────────────── */
    .vs-content {
      flex: 1;
      overflow-y: auto;
      overflow-x: hidden;
      padding-top: var(--vs-header-h);
      padding-bottom: var(--vs-bottom-h);
      -webkit-overflow-scrolling: touch;
      scroll-behavior: smooth;
    }
    .vs-content::-webkit-scrollbar { width: 0; }

    /* ── Bottom Nav ─────────────────────────────────── */
    .vs-bottom-nav {
      position: absolute;
      bottom: 0; left: 0; right: 0;
      height: var(--vs-bottom-h);
      background: var(--vs-surface);
      border-top: 1px solid var(--vs-border);
      display: flex;
      align-items: flex-start;
      padding-top: 6px;
      z-index: 100;
    }

    .vs-tab {
      flex: 1;
      display: flex; flex-direction: column;
      align-items: center; gap: 3px;
      text-decoration: none; cursor: pointer;
      padding: 4px 2px;
    }
    .vs-tab-icon {
      width: 30px; height: 24px; border-radius: 7px;
      display: flex; align-items: center; justify-content: center;
      transition: background 0.15s;
    }
    .vs-tab.active .vs-tab-icon { background: var(--vs-teal-bg); }
    .vs-tab-label { font-size: 9px; font-weight: 400; color: var(--vs-muted); }
    .vs-tab.active .vs-tab-label { font-weight: 700; color: var(--vs-teal); }

    /* ── VS Components ──────────────────────────────── */
    .vs-card {
      background: var(--vs-card);
      border: 1px solid var(--vs-border);
      border-radius: 16px; padding: 14px 16px;
    }

    .vs-glow-card {
      background: linear-gradient(135deg, var(--vs-card) 0%, rgba(0,200,168,0.05) 100%);
      border: 1px solid rgba(0,200,168,0.22);
      border-radius: 18px; padding: 16px;
      box-shadow: 0 4px 24px rgba(0,200,168,0.06);
    }

    .vs-stat-box {
      flex: 1; background: var(--vs-card);
      border: 1px solid var(--vs-border);
      border-radius: 14px; padding: 12px; min-width: 0;
    }

    .vs-section-label {
      font-size: 11.5px; font-weight: 700;
      color: var(--vs-sub);
      letter-spacing: 0.8px; text-transform: uppercase;
      margin-bottom: 10px;
    }

    .vs-pill {
      display: inline-flex; align-items: center;
      padding: 2px 9px; border-radius: 999px;
      font-size: 10px; font-weight: 700; letter-spacing: 0.4px;
    }

    .vs-quick-action {
      display: flex; flex-direction: column;
      align-items: center; gap: 7px; flex: 1; cursor: pointer;
      text-decoration: none;
    }
    .vs-quick-action-icon {
      width: 50px; height: 50px; border-radius: 15px;
      display: flex; align-items: center; justify-content: center;
      transition: transform 0.12s;
    }
    .vs-quick-action:active .vs-quick-action-icon { transform: scale(0.93); }
    .vs-quick-action-label {
      font-size: 10px; color: var(--vs-sub);
      font-weight: 500; text-align: center; line-height: 1.2;
    }

    /* Secondary pages wrapper */
    .vs-page-body { padding: 16px; }
    .vs-page-title {
      font-size: 18px; font-weight: 800; color: var(--vs-text);
      margin-bottom: 4px;
    }
    .vs-page-sub { font-size: 12px; color: var(--vs-sub); margin-bottom: 16px; }

    /* Bootstrap overrides for dark theme */
    .table { --bs-table-color: var(--vs-text); --bs-table-bg: transparent; }
    .table td, .table th { color: var(--vs-sub); border-color: var(--vs-border); }
    .table thead th { color: var(--vs-sub); font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
    .form-control, .form-select {
      background: var(--vs-card); border-color: var(--vs-border);
      color: var(--vs-text); font-family: 'Outfit', sans-serif;
    }
    .form-control:focus, .form-select:focus {
      background: var(--vs-card); color: var(--vs-text);
      border-color: var(--vs-teal); box-shadow: 0 0 0 2px rgba(0,200,168,0.2);
    }
    .form-control::placeholder { color: var(--vs-muted); }
    .btn { font-family: 'Outfit', sans-serif; font-weight: 600; }
    .btn-teal {
      background: var(--vs-teal); color: #07111C;
      border: none; border-radius: 12px; font-weight: 700;
    }
    .btn-teal:hover { background: #00b096; color: #07111C; }

    /* ── AdminLTE compatibility shims ──────────────── */
    /* Makes legacy student pages look good under the VS layout */
    .app-content-header {
      padding: 16px 16px 8px;
    }
    .app-content-header .container-fluid { padding: 0; }
    .app-content-header h4 {
      font-size: 18px !important; font-weight: 800 !important;
      color: var(--vs-text) !important;
    }
    .app-content-header .text-muted { color: var(--vs-sub) !important; }
    .app-content-header .breadcrumb { display: none; }
    .app-content-header .col-sm-12 .row { margin: 0; }

    .vs-page-body { padding: 0 16px 16px; }
    .vs-page-body .container-fluid { padding: 0; }

    /* Cards dark-themed */
    .card {
      background: var(--vs-card) !important;
      border: 1px solid var(--vs-border) !important;
      border-radius: 16px !important; color: var(--vs-text);
    }
    .card-header {
      background: var(--vs-surface) !important;
      border-bottom: 1px solid var(--vs-border) !important;
      color: var(--vs-text) !important;
    }
    .card-header h6, .card-header h5, .card-header h4 { color: var(--vs-text) !important; }
    .card-body { color: var(--vs-text); }
    .text-dark { color: var(--vs-text) !important; }
    .text-muted { color: var(--vs-sub) !important; }
    .text-secondary { color: var(--vs-sub) !important; }
    .bg-light { background: var(--vs-surface) !important; }
    .border-bottom { border-color: var(--vs-border) !important; }
    .shadow-sm { box-shadow: 0 2px 12px rgba(0,0,0,0.3) !important; }

    /* Progress bars */
    .progress { background: rgba(255,255,255,0.08) !important; }

    /* Badges */
    .badge.bg-success { background: rgba(52,211,153,0.2) !important; color: #34D399 !important; border: 1px solid rgba(52,211,153,0.3); }
    .badge.bg-danger  { background: rgba(248,113,113,0.2) !important; color: #F87171 !important; border: 1px solid rgba(248,113,113,0.3); }
    .badge.bg-warning { background: rgba(251,146,60,0.2) !important; color: #FB923C !important; border: 1px solid rgba(251,146,60,0.3); }
    .badge.bg-info    { background: rgba(96,165,250,0.2) !important; color: #60A5FA !important; border: 1px solid rgba(96,165,250,0.3); }
    .badge.bg-primary { background: rgba(96,165,250,0.2) !important; color: #60A5FA !important; border: 1px solid rgba(96,165,250,0.3); }
    .badge.bg-secondary { background: rgba(61,102,128,0.3) !important; color: var(--vs-sub) !important; }

    /* Nav pills */
    .nav-pills .nav-link { color: var(--vs-sub) !important; background: var(--vs-surface); border: 1px solid var(--vs-border); border-radius: 10px; font-size: 13px; }
    .nav-pills .nav-link.active { background: var(--vs-teal) !important; color: #07111C !important; border-color: var(--vs-teal); }

    /* Alerts */
    .alert-info    { background: rgba(96,165,250,0.1) !important; border-color: rgba(96,165,250,0.3) !important; color: #60A5FA !important; }
    .alert-success { background: rgba(52,211,153,0.1) !important; border-color: rgba(52,211,153,0.3) !important; color: #34D399 !important; }
    .alert-warning { background: rgba(251,146,60,0.1) !important; border-color: rgba(251,146,60,0.3) !important; color: #FB923C !important; }
    .alert-danger  { background: rgba(248,113,113,0.1) !important; border-color: rgba(248,113,113,0.3) !important; color: #F87171 !important; }

    /* Buttons */
    .btn-warning { background: #FB923C !important; border-color: #FB923C !important; color: #07111C !important; }
    .btn-success { background: var(--vs-teal) !important; border-color: var(--vs-teal) !important; color: #07111C !important; }
    .btn-outline-secondary { border-color: var(--vs-border) !important; color: var(--vs-sub) !important; }
    .btn-outline-secondary:hover { background: var(--vs-card) !important; color: var(--vs-text) !important; }
    .btn-outline-warning { border-color: rgba(251,146,60,0.5) !important; color: #FB923C !important; }
    .btn-outline-info    { border-color: rgba(96,165,250,0.5) !important; color: #60A5FA !important; }
    .btn-outline-primary { border-color: rgba(96,165,250,0.5) !important; color: #60A5FA !important; }
    .btn-outline-success { border-color: rgba(0,200,168,0.5) !important; color: var(--vs-teal) !important; }
    .btn-primary { background: #60A5FA !important; border-color: #60A5FA !important; color: #07111C !important; }
    .btn-info    { background: rgba(96,165,250,0.8) !important; border-color: #60A5FA !important; color: #07111C !important; }

    /* Tables */
    .table-hover tbody tr:hover { background: rgba(0,200,168,0.05) !important; }
    .table-light { --bs-table-bg: var(--vs-surface) !important; }
    .table-responsive { border-radius: 12px; overflow: hidden; }

    /* Input groups */
    .input-group-text {
      background: var(--vs-surface) !important;
      border-color: var(--vs-border) !important;
      color: var(--vs-sub) !important;
    }

    @yield('style')
  </style>
  @yield('head')
</head>
<body>
<div class="vs-app">

  {{-- ── TOP HEADER ── --}}
  <header class="vs-header">
    <div class="vs-header-row">

      <div class="vs-school-logo">
        {{ strtoupper(substr(tenant('name') ?? tenant('subdomain') ?? 'VS', 0, 2)) }}
      </div>

      <div class="vs-school-info">
        <div class="vs-school-name">{{ tenant('name') ?? tenant('subdomain') ?? 'VidyaSetu' }}</div>
        <div class="vs-school-date">
          @php
            try { $vsSession = \App\Models\AcademicSessionModel::getCurrent(); } catch(\Throwable $e) { $vsSession = null; }
          @endphp
          Session {{ $vsSession?->session_name ?? date('Y') }}
        </div>
      </div>

      <div class="vs-header-actions">
        {{-- Exam Results quick link --}}
        <a href="{{ route('sms.student.exam-result') }}" class="vs-exam-pill" title="Exam Results">
          📊 Results
        </a>

        {{-- Bell --}}
        <a href="{{ route('sms.student.notices') }}" class="vs-icon-btn" title="Notices">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0"/>
          </svg>
        </a>

        {{-- Avatar --}}
        <a href="{{ route('sms.student.account') }}" class="vs-avatar-btn" title="My Account">
          {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}{{ strtoupper(substr(Auth::user()->last_name ?? '', 0, 1)) }}
        </a>
      </div>
    </div>
  </header>

  {{-- ── SCROLLABLE CONTENT ── --}}
  <div class="vs-content">
    @yield('content')
  </div>

  {{-- ── BOTTOM NAV ── --}}
  <nav class="vs-bottom-nav">
    @php
      $vsActive = function(string ...$patterns): string {
        foreach ($patterns as $p) { if (request()->routeIs($p)) return 'active'; }
        return '';
      };
    @endphp

    {{-- Home --}}
    @php $a = $vsActive('sms.student.dashboard'); @endphp
    <a href="{{ route('sms.student.dashboard') }}" class="vs-tab {{ $a }}">
      <div class="vs-tab-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="{{ $a ? '#00C8A8' : '#3D6680' }}" stroke-width="{{ $a ? '2.2' : '1.7' }}"
             stroke-linecap="round" stroke-linejoin="round">
          <path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
      </div>
      <span class="vs-tab-label">Home</span>
    </a>

    {{-- Attend. --}}
    @php $a = $vsActive('sms.student.attendance'); @endphp
    <a href="{{ route('sms.student.attendance') }}" class="vs-tab {{ $a }}">
      <div class="vs-tab-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="{{ $a ? '#00C8A8' : '#3D6680' }}" stroke-width="{{ $a ? '2.2' : '1.7' }}"
             stroke-linecap="round" stroke-linejoin="round">
          <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
        </svg>
      </div>
      <span class="vs-tab-label">Attend.</span>
    </a>

    {{-- Tasks --}}
    @php $a = $vsActive('student.homework.*', 'student.assignments.*'); @endphp
    <a href="{{ route('student.homework.index') }}" class="vs-tab {{ $a }}">
      <div class="vs-tab-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="{{ $a ? '#00C8A8' : '#3D6680' }}" stroke-width="{{ $a ? '2.2' : '1.7' }}"
             stroke-linecap="round" stroke-linejoin="round">
          <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
        </svg>
      </div>
      <span class="vs-tab-label">Tasks</span>
    </a>

    {{-- Timetable --}}
    @php $a = $vsActive('sms.student.timetable'); @endphp
    <a href="{{ route('sms.student.timetable') }}" class="vs-tab {{ $a }}">
      <div class="vs-tab-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="{{ $a ? '#00C8A8' : '#3D6680' }}" stroke-width="{{ $a ? '2.2' : '1.7' }}"
             stroke-linecap="round" stroke-linejoin="round">
          <path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
      </div>
      <span class="vs-tab-label">Timetable</span>
    </a>

    {{-- Notices --}}
    @php $a = $vsActive('sms.student.notices'); @endphp
    <a href="{{ route('sms.student.notices') }}" class="vs-tab {{ $a }}">
      <div class="vs-tab-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="{{ $a ? '#00C8A8' : '#3D6680' }}" stroke-width="{{ $a ? '2.2' : '1.7' }}"
             stroke-linecap="round" stroke-linejoin="round">
          <path d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
        </svg>
      </div>
      <span class="vs-tab-label">Notices</span>
    </a>
  </nav>

</div><!-- .vs-app -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')

{{-- Shikshara Bot --}}
@auth
    @include('tenant.sms.components.shikshara-bot')
@endauth

</body>
</html>
