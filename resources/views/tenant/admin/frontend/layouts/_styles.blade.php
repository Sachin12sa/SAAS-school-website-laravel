{{-- Shared CSS for all Frontend CMS admin pages. Included via @section('style') in each view. --}}
<style>
    /* ══════════════════════════════════════════════
       FRONTEND CMS — Design System
       Light + Dark mode via html.dark class
       (SMS layout toggles html.dark — no extra JS needed)
    ══════════════════════════════════════════════ */
    :root {
        --fe-bg:         #f4f6f9;
        --fe-card:       #ffffff;
        --fe-border:     #e3e8ef;
        --fe-border-s:   #d0d7e3;
        --fe-input-bg:   #f8fafc;
        --fe-input-bg-f: #ffffff;
        --fe-text:       #1e2636;
        --fe-text-m:     #64748b;
        --fe-text-d:     #94a3b8;
        --fe-primary:    #3b6fe8;
        --fe-primary-h:  #2955c4;
        --fe-primary-s:  rgba(59,111,232,.1);
        --fe-success:    #16a34a;
        --fe-success-s:  rgba(22,163,74,.1);
        --fe-danger:     #dc2626;
        --fe-danger-s:   rgba(220,38,38,.1);
        --fe-warning:    #d97706;
        --fe-warning-s:  rgba(217,119,6,.1);
        --fe-orange:     #ea580c;
        --fe-shadow-s:   0 1px 3px rgba(0,0,0,.06),0 1px 2px rgba(0,0,0,.04);
        --fe-shadow-m:   0 4px 12px rgba(0,0,0,.08),0 2px 6px rgba(0,0,0,.05);
        --fe-radius:     8px;
        --fe-radius-s:   5px;
        /* keep legacy refs working */
        --bg-card:       #ffffff;
        --bg-input:      #f8fafc;
        --border:        #e3e8ef;
        --border-light:  #d0d7e3;
        --text:          #1e2636;
        --text-muted:    #64748b;
        --text-dim:      #94a3b8;
        --red:           #3b6fe8;
        --red-dark:      #2955c4;
        --red-light:     #5b8ff9;
        --toggle-on:     #3b6fe8;
        --toggle-off:    #cbd5e1;
    }

    /* ── Page wrapper ── */
    .fe-wrap,
    .page-wrap { padding: 20px; }

    /* ══ CARDS ══ */
    .fe-card,
    .card {
        background: var(--fe-card) !important;
        border: 1px solid var(--fe-border) !important;
        border-radius: var(--fe-radius) !important;
        box-shadow: var(--fe-shadow-s) !important;
        margin-bottom: 18px;
    }
    .fe-card-header,
    .card-header {
        padding: 12px 18px !important;
        border-bottom: 1px solid var(--fe-border) !important;
        display: flex !important;
        align-items: center !important;
        gap: 9px !important;
        background: #fafbfd !important;
        border-radius: var(--fe-radius) var(--fe-radius) 0 0 !important;
    }
    .fe-card-title,
    .card-title {
        font-size: 13px;
        font-weight: 600;
        color: var(--fe-text);
    }
    .fe-card-body,
    .card-body { padding: 18px !important; }

    /* ── Card accent line ── */
    .fe-card-accent {
        border-top: 3px solid var(--fe-primary) !important;
        border-radius: 0 0 var(--fe-radius) var(--fe-radius) !important;
    }

    /* ══ FORM ELEMENTS ══ */
    .form-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--fe-text-m);
        margin-bottom: 5px;
        display: block;
    }
    .form-label .req { color: var(--fe-danger); margin-left: 2px; }

    .form-control {
        width: 100%;
        background: var(--fe-input-bg);
        border: 1px solid var(--fe-border);
        border-radius: var(--fe-radius-s);
        padding: 8px 11px;
        color: var(--fe-text);
        font-size: 13px;
        outline: none;
        transition: border .15s, box-shadow .15s, background .15s;
        font-family: inherit;
        box-shadow: inset 0 1px 2px rgba(0,0,0,.04);
    }
    .form-control:focus {
        border-color: var(--fe-primary);
        background: var(--fe-input-bg-f);
        box-shadow: 0 0 0 3px var(--fe-primary-s), inset 0 1px 2px rgba(0,0,0,.02);
    }
    .form-control::placeholder { color: var(--fe-text-d); }
    select.form-control { cursor: pointer; }
    textarea.form-control { resize: vertical; min-height: 80px; }

    .form-select-wrap { position: relative; }
    .form-select-wrap::after {
        content: '▾';
        font-size: 11px;
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--fe-text-d);
        pointer-events: none;
    }
    .form-select-wrap select { appearance: none; padding-right: 28px; }

    /* ── form-row-label layout ── */
    .form-row { display: grid; gap: 14px; }
    .form-row-2 { grid-template-columns: 1fr 1fr; }
    .form-row-3 { grid-template-columns: 1fr 1fr 1fr; }
    .form-row-label {
        display: grid;
        grid-template-columns: 220px 1fr;
        align-items: start;
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px solid rgba(227,232,239,.6);
    }
    .form-row-label:last-of-type { border-bottom: none; }
    .form-row-label label {
        font-size: 12.5px;
        color: var(--fe-text-m);
        font-weight: 500;
        padding-top: 8px;
    }
    .form-row-label label .req { color: var(--fe-danger); }
    @media(max-width:900px) { .form-row-label { grid-template-columns: 1fr; } }

    /* ══ RADIO ══ */
    .radio-group { display: flex; align-items: center; gap: 20px; padding-top: 8px; }
    .radio-item  { display: flex; align-items: center; gap: 6px; cursor: pointer; }
    .radio-item input[type=radio] {
        accent-color: var(--fe-primary);
        width: 14px;
        height: 14px;
        cursor: pointer;
    }
    .radio-item label { font-size: 13px; color: var(--fe-text); cursor: pointer; font-weight: 400; }
    .radio-dot { display: inline-block; width: 8px; height: 8px; background: var(--fe-primary); border-radius: 50%; margin-right: 4px; }

    /* ══ TOGGLE ══ */
    .toggle-wrap  { display: flex; align-items: center; gap: 8px; padding-top: 7px; }
    .toggle-switch,
    .toggle {
        position: relative;
        display: inline-block;
        width: 38px;
        height: 21px;
        flex-shrink: 0;
    }
    .toggle-switch input,
    .toggle input { opacity: 0; width: 0; height: 0; }
    .toggle-slider {
        position: absolute;
        cursor: pointer;
        inset: 0;
        background: var(--toggle-off);
        border-radius: 21px;
        transition: background .2s;
    }
    .toggle-slider::before {
        content: '';
        position: absolute;
        width: 15px;
        height: 15px;
        background: white;
        border-radius: 50%;
        left: 3px;
        top: 3px;
        transition: transform .2s;
        box-shadow: 0 1px 3px rgba(0,0,0,.2);
    }
    .toggle-switch input:checked + .toggle-slider,
    .toggle input:checked + .toggle-slider { background: var(--toggle-on); }
    .toggle-switch input:checked + .toggle-slider::before,
    .toggle input:checked + .toggle-slider::before { transform: translateX(17px); }

    /* ══ COLOR INPUT ══ */
    .color-input-group { display: flex; align-items: center; gap: 7px; }
    .color-input-group input[type=text] { flex: 1; }
    .color-input-group input[type=color] {
        width: 30px;
        height: 30px;
        padding: 2px;
        border: 1px solid var(--fe-border);
        border-radius: var(--fe-radius-s);
        background: var(--fe-input-bg);
        cursor: pointer;
    }

    /* ══ IMAGE UPLOAD ══ */
    .img-upload-box {
        background: var(--fe-input-bg);
        border: 2px dashed var(--fe-border-s);
        border-radius: var(--fe-radius);
        padding: 18px;
        text-align: center;
        min-height: 90px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 7px;
        cursor: pointer;
        transition: border-color .15s, background .15s;
        max-width: 220px;
    }
    .img-upload-box:hover { border-color: var(--fe-primary); background: var(--fe-primary-s); }
    .img-upload-box img { max-height: 64px; max-width: 160px; object-fit: contain; border-radius: 4px; }
    .img-upload-box .upload-icon { font-size: 26px; color: var(--fe-text-d); }
    .img-upload-box .upload-text  { font-size: 12px; color: var(--fe-text-d); }
    .img-upload-box input[type=file] { display: none; }

    /* ══ BUTTONS ══ */
    .fe-btn,
    .btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 18px;
        border-radius: var(--fe-radius-s);
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        border: none;
        transition: background .15s, opacity .15s, box-shadow .15s;
        font-family: inherit;
        text-decoration: none;
    }
    .fe-btn-primary,
    .btn-primary {
        background: var(--fe-primary) !important;
        color: white !important;
        border: none !important;
        box-shadow: 0 2px 6px rgba(59,111,232,.35) !important;
    }
    .fe-btn-primary:hover,
    .btn-primary:hover { background: var(--fe-primary-h) !important; box-shadow: 0 3px 10px rgba(59,111,232,.4) !important; }

    .fe-btn-outline,
    .btn-outline {
        background: transparent;
        border: 1px solid var(--fe-border-s) !important;
        color: var(--fe-text-m);
    }
    .fe-btn-outline:hover,
    .btn-outline:hover { border-color: var(--fe-primary) !important; color: var(--fe-primary); }

    .btn-save {
        background: var(--fe-card);
        border: 1px solid var(--fe-border-s) !important;
        color: var(--fe-text-m);
        min-width: 130px;
        justify-content: center;
        box-shadow: var(--fe-shadow-s);
    }
    .btn-save:hover { background: var(--fe-primary); color: white; border-color: var(--fe-primary) !important; box-shadow: 0 2px 8px rgba(59,111,232,.3); }
    .btn-save .btn-icon { color: var(--fe-primary); transition: color .15s; }
    .btn-save:hover .btn-icon { color: white; }

    .save-row { padding: 16px 0 4px; display: flex; justify-content: center; }

    /* ══ TABLES ══ */
    .fe-table-wrap,
    .table-wrap {
        background: var(--fe-card);
        border-radius: var(--fe-radius);
        overflow: hidden;
        border: 1px solid var(--fe-border);
        box-shadow: var(--fe-shadow-s);
    }
    .fe-table,
    .data-table { width: 100%; border-collapse: collapse; }
    .fe-table th,
    .data-table th {
        background: #f1f5fb;
        padding: 10px 14px;
        text-align: left;
        font-size: 11px;
        font-weight: 600;
        color: var(--fe-text-m);
        text-transform: uppercase;
        letter-spacing: .5px;
        border-bottom: 1px solid var(--fe-border);
    }
    .fe-table td,
    .data-table td {
        padding: 10px 14px;
        font-size: 13px;
        border-bottom: 1px solid rgba(227,232,239,.5);
        vertical-align: middle;
        color: var(--fe-text);
    }
    .fe-table tr:last-child td,
    .data-table tr:last-child td { border-bottom: none; }
    .fe-table tbody tr:hover td,
    .data-table tbody tr:hover td { background: #f8fafd; }

    /* ── Table toolbar / filter-row ── */
    .tbl-toolbar,
    .table-toolbar {
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid var(--fe-border);
        background: #fafbfd;
    }
    .filter-row {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding: 10px 20px;
    }
    .filter-btn {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 6px 14px;
        background: var(--fe-card);
        border: 1px solid var(--fe-border-s);
        border-radius: var(--fe-radius-s);
        font-size: 12px;
        color: var(--fe-text-m);
        cursor: pointer;
    }
    .filter-btn:hover { color: var(--fe-primary); border-color: var(--fe-primary); }

    .tbl-search,
    .search-input {
        background: var(--fe-input-bg);
        border: 1px solid var(--fe-border);
        color: var(--fe-text);
        padding: 6px 11px;
        border-radius: var(--fe-radius-s);
        font-size: 13px;
        outline: none;
        min-width: 200px;
        transition: border .15s, box-shadow .15s;
    }
    .tbl-search:focus,
    .search-input:focus {
        border-color: var(--fe-primary);
        box-shadow: 0 0 0 3px var(--fe-primary-s);
    }

    /* ── Rows per page ── */
    .rpp-wrap {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 12px;
        color: var(--fe-text-m);
    }
    .rpp-wrap select {
        background: var(--fe-input-bg);
        border: 1px solid var(--fe-border);
        border-radius: var(--fe-radius-s);
        padding: 4px 22px 4px 8px;
        font-size: 12px;
        color: var(--fe-text);
        outline: none;
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%2394a3b8' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14L2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 6px center;
    }

    /* ══ TABS ══ */
    .tabs {
        display: flex;
        border-bottom: 2px solid var(--fe-border);
        padding: 0;
        background: transparent;
        margin-bottom: 0;
    }
    .tab-item {
        padding: 10px 18px;
        font-size: 13px;
        font-weight: 500;
        color: var(--fe-text-m);
        cursor: pointer;
        border-bottom: 2px solid transparent;
        margin-bottom: -2px;
        transition: color .15s, border .15s;
        user-select: none;
    }
    .tab-item:hover { color: var(--fe-primary); }
    .tab-item.active { color: var(--fe-primary); border-bottom-color: var(--fe-primary); }

    .tab-content { display: none; }
    .tab-content.active { display: block; }

    /* legacy fe-tab aliases */
    .fe-tabs { display: flex; border-bottom: 2px solid var(--fe-border); padding: 0; background: var(--fe-card); }
    .fe-tab-item { padding: 10px 16px; font-size: 13px; font-weight: 500; color: var(--fe-text-m); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: color .15s, border .15s; }
    .fe-tab-item:hover { color: var(--fe-primary); }
    .fe-tab-item.active { color: var(--fe-primary); border-bottom-color: var(--fe-primary); }
    .fe-tab-content { display: none; }
    .fe-tab-content.active { display: block; }

    /* ══ PAGINATION ══ */
    .pagination {
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .page-btn {
        min-width: 30px;
        height: 30px;
        padding: 0 8px;
        background: var(--fe-card);
        border: 1px solid var(--fe-border);
        border-radius: var(--fe-radius-s);
        font-size: 12px;
        color: var(--fe-text-m);
        cursor: pointer;
        transition: all .15s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .page-btn:hover { border-color: var(--fe-primary); color: var(--fe-primary); }
    .page-btn.active { background: var(--fe-primary); border-color: var(--fe-primary); color: white; }
    .page-btn:disabled { opacity: .4; cursor: not-allowed; }

    /* ══ ACTION BUTTONS ══ */
    .action-btns { display: flex; align-items: center; gap: 5px; }
    .btn-icon-sm {
        width: 29px;
        height: 29px;
        border: none;
        border-radius: var(--fe-radius-s);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        transition: opacity .15s;
    }
    .btn-icon-sm:hover { opacity: .75; }
    .btn-edit { background: var(--fe-primary-s); color: var(--fe-primary); }
    .btn-del  { background: var(--fe-danger-s);  color: var(--fe-danger); }

    .action-btn {
        background: none;
        border: none;
        cursor: pointer;
        color: var(--fe-text-m);
        padding: 4px 6px;
        border-radius: var(--fe-radius-s);
        transition: color .15s, background .15s;
        font-size: 13px;
    }
    .action-btn:hover { color: var(--fe-primary); background: var(--fe-primary-s); }
    .action-btn.danger:hover { color: var(--fe-danger); background: var(--fe-danger-s); }

    /* ══ ALERTS ══ */
    .fe-alert-success,
    .alert-success {
        background: var(--fe-success-s);
        border: 1px solid rgba(22,163,74,.25);
        color: #15803d;
        padding: 11px 16px;
        border-radius: var(--fe-radius-s);
        font-size: 13px;
        margin-bottom: 14px;
        border-left: 3px solid var(--fe-success);
    }
    .fe-alert-danger,
    .alert-danger {
        background: var(--fe-danger-s);
        border: 1px solid rgba(220,38,38,.2);
        color: #b91c1c;
        padding: 11px 16px;
        border-radius: var(--fe-radius-s);
        font-size: 13px;
        margin-bottom: 14px;
        border-left: 3px solid var(--fe-danger);
    }
    .alert { padding: 11px 16px; border-radius: var(--fe-radius-s); font-size: 13px; margin-bottom: 12px; }

    /* ══ BADGES ══ */
    .fe-badge,
    .badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 500;
        letter-spacing: .2px;
    }
    .fe-badge-blue,
    .badge-system { background: rgba(59,111,232,.1); color: #2a56c6; }
    .fe-badge-green,
    .badge-custom { background: rgba(22,163,74,.1); color: #15803d; }

    /* ══ PAGE HEADER ══ */
    .page-header,
    .page-header2 {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }
    .page-title,
    .page-title2 { font-size: 15px; font-weight: 600; color: var(--fe-text); }

    /* ══ PAGE SECTIONS LAYOUT ══ */
    .ps-layout {
        display: flex;
        min-height: calc(100vh - 100px);
        overflow: hidden;
    }
    .ps-sidebar {
        width: 210px;
        min-width: 210px;
        background: var(--fe-card);
        border-right: 1px solid var(--fe-border);
        overflow-y: auto;
        flex-shrink: 0;
        padding: 8px 0;
    }
    .ps-main { flex: 1; overflow-y: auto; background: var(--fe-bg); }
    .ps-page-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        font-size: 13px;
        color: var(--fe-text-m);
        cursor: pointer;
        border-left: 3px solid transparent;
        transition: all .15s;
        text-decoration: none;
    }
    .ps-page-item:hover { background: rgba(59,111,232,.05); color: var(--fe-primary); }
    .ps-page-item.active {
        color: var(--fe-primary);
        border-left-color: var(--fe-primary);
        background: var(--fe-primary-s);
        font-weight: 500;
    }
    .ps-icon { font-size: 10px; opacity: .7; }

    /* ══ THEME / WIDGET BOXES ══ */
    .theme-box {
        background: var(--fe-input-bg);
        border: 1px solid var(--fe-border);
        border-radius: var(--fe-radius);
        padding: 16px;
    }
    .theme-title {
        font-size: 12px;
        font-weight: 600;
        color: var(--fe-text-m);
        margin-bottom: 14px;
        border-bottom: 1px solid var(--fe-border);
        padding-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: .5px;
    }
    .widget-box {
        border: 1px solid var(--fe-border);
        border-radius: var(--fe-radius-s);
        padding: 12px 16px;
        margin-bottom: 10px;
        background: var(--fe-card);
    }
    .widget-header {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        color: var(--fe-primary);
        margin-bottom: 10px;
    }

    /* ══ SELECT GROUND ══ */
    .select-ground {
        background: var(--fe-card);
        border-bottom: 2px solid var(--fe-primary);
        padding: 12px 20px;
        box-shadow: var(--fe-shadow-s);
    }
    .select-ground-title {
        font-size: 11px;
        font-weight: 600;
        color: var(--fe-text-m);
        text-transform: uppercase;
        letter-spacing: .5px;
        margin-bottom: 10px;
    }
    .ground-row { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }

    /* ══════════════════════════════════════════════
       DARK MODE OVERRIDES
       Triggered by html.dark (set by SMS admin layout)
    ══════════════════════════════════════════════ */
    html.dark {
        --fe-bg:          #0d1117;
        --fe-card:        #161b27;
        --fe-border:      #252e42;
        --fe-border-s:    #2d384f;
        --fe-input-bg:    #111623;
        --fe-input-bg-f:  #161b27;
        --fe-text:        #e2e8f0;
        --fe-text-m:      #94a3b8;
        --fe-text-d:      #64748b;
        --fe-primary:     #5b8ff9;
        --fe-primary-h:   #4a7af5;
        --fe-primary-s:   rgba(91,143,249,.15);
        --fe-success:     #22c55e;
        --fe-success-s:   rgba(34,197,94,.12);
        --fe-danger:      #f87171;
        --fe-danger-s:    rgba(248,113,113,.12);
        --fe-warning:     #fbbf24;
        --fe-warning-s:   rgba(251,191,36,.12);
        --fe-orange:      #fb923c;
        --fe-shadow-s:    0 1px 4px rgba(0,0,0,.4), 0 1px 2px rgba(0,0,0,.3);
        --fe-shadow-m:    0 4px 16px rgba(0,0,0,.5), 0 2px 8px rgba(0,0,0,.35);
        /* Legacy aliases */
        --bg-card:        #161b27;
        --bg-input:       #111623;
        --border:         #252e42;
        --border-light:   #2d384f;
        --text:           #e2e8f0;
        --text-muted:     #94a3b8;
        --text-dim:       #64748b;
        --red:            #5b8ff9;
        --red-dark:       #4a7af5;
        --red-light:      #7ca8fc;
        --toggle-on:      #5b8ff9;
        --toggle-off:     #2d384f;
    }

    /* ── Hardcoded light colors that need dark overrides ── */
    html.dark .fe-card-header,
    html.dark .card-header {
        background: rgba(255,255,255,.03) !important;
    }
    html.dark .data-table th,
    html.dark .fe-table th {
        background: rgba(255,255,255,.04);
    }
    html.dark .data-table tbody tr:hover td,
    html.dark .fe-table tbody tr:hover td {
        background: rgba(255,255,255,.03);
    }
    html.dark .tbl-toolbar,
    html.dark .table-toolbar {
        background: rgba(255,255,255,.02);
    }
    html.dark .form-row-label {
        border-bottom-color: rgba(255,255,255,.06);
    }
    html.dark .select-ground {
        background: var(--fe-card);
    }
    html.dark .ps-main {
        background: var(--fe-bg);
    }
    html.dark .ps-sidebar {
        background: var(--fe-card);
        border-right-color: var(--fe-border);
    }
    html.dark .page-wrap,
    html.dark .fe-wrap {
        background: transparent;
    }
    /* Ensure plain white text inputs render correctly in dark */
    html.dark .form-control {
        color: var(--fe-text);
        background: var(--fe-input-bg);
        border-color: var(--fe-border);
    }
    html.dark .form-control::placeholder {
        color: var(--fe-text-d);
    }
    html.dark .alert-success { color: #4ade80; }
    html.dark .alert-danger  { color: #fca5a5; }
    html.dark .fe-alert-success { color: #4ade80; }
    html.dark .fe-alert-danger  { color: #fca5a5; }
</style>

{{-- ── Frontend CMS shared JS utilities ── --}}
<script>
/**
 * showTab(containerId, tabKey)
 */
function showTab(containerId, tabKey) {
    const container = document.getElementById(containerId);
    if (!container) return;
    // Deactivate all tab headers
    container.querySelectorAll('.tab-item, .fe-tab-item').forEach(function(el) {
        el.classList.remove('active');
    });
    // Deactivate all tab bodies
    container.querySelectorAll('.tab-content, .fe-tab-content').forEach(function(el) {
        el.classList.remove('active');
    });
    // Activate selected header
    const activeHeader = container.querySelector('[data-tab="' + tabKey + '"]');
    if (activeHeader) activeHeader.classList.add('active');
    // Activate selected body
    const activeBody = document.getElementById('tab-' + tabKey);
    if (activeBody) activeBody.classList.add('active');
}

/**
 * previewInBox(input)
 * Shows a preview inside the .img-upload-box after file selection.
 * Also wires up drag-and-drop on all .img-upload-box elements.
 */
function previewInBox(input) {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const box = input.closest('label');
        if (!box) return;
        const nm = input.name;
        box.innerHTML =
            '<img src="' + e.target.result + '" style="max-height:80px;max-width:160px;object-fit:cover;border-radius:4px;">' +
            '<span class="upload-text" style="margin-top:4px;font-size:10px;">Click to change</span>' +
            '<input type="file" name="' + nm + '" accept="image/*" onchange="previewInBox(this)" style="display:none">';
    };
    reader.readAsDataURL(file);
}

/* Wire drag-and-drop on img-upload-box elements after DOM ready */
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.img-upload-box').forEach(function(box) {
        box.addEventListener('dragover', function(e) {
            e.preventDefault();
            box.style.borderColor = 'var(--fe-primary)';
            box.style.background  = 'var(--fe-primary-s)';
        });
        box.addEventListener('dragleave', function() {
            box.style.borderColor = '';
            box.style.background  = '';
        });
        box.addEventListener('drop', function(e) {
            e.preventDefault();
            box.style.borderColor = '';
            box.style.background  = '';
            const input = box.querySelector('input[type=file]');
            if (input && e.dataTransfer.files.length) {
                const dt = new DataTransfer();
                dt.items.add(e.dataTransfer.files[0]);
                input.files = dt.files;
                previewInBox(input);
            }
        });
    });
});
</script>
