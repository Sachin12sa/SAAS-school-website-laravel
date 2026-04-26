<style>
    .office-shell {
        --office-page-bg:
            radial-gradient(circle at top left, rgba(244, 231, 205, .62), transparent 34%),
            linear-gradient(135deg, #9eb9ad 0%, #72aaa6 45%, #bdeaf0 100%);
        --office-panel-bg: rgba(255, 255, 255, .68);
        --office-panel-head: rgba(255, 255, 255, .36);
        --office-panel-border: rgba(255, 255, 255, .78);
        --office-panel-shadow: 0 18px 38px rgba(15, 23, 42, .18);
        --office-text: #172033;
        --office-muted: #64748b;
        --office-soft: rgba(255, 255, 255, .54);
        --office-input-bg: rgba(255, 255, 255, .86);
        --office-input-border: rgba(148, 163, 184, .45);
        --office-input-shadow: 0 2px 8px rgba(15, 23, 42, .05) inset;
        --office-table-head: rgba(241, 245, 249, .92);
        --office-table-cell: rgba(255, 255, 255, .88);
        --office-table-border: rgba(226, 232, 240, .72);
        --office-primary: #42bf72;
        --office-primary-dark: #15945c;
        --office-hero-text: #ffffff;
        --office-hero-muted: rgba(255, 255, 255, .88);
    }

    html.dark .office-shell {
        --office-page-bg:
            radial-gradient(circle at top left, rgba(20, 184, 166, .24), transparent 32%),
            radial-gradient(circle at bottom right, rgba(34, 197, 94, .16), transparent 34%),
            linear-gradient(135deg, #0f172a 0%, #102235 46%, #053233 100%);
        --office-panel-bg: rgba(15, 23, 42, .78);
        --office-panel-head: rgba(255, 255, 255, .06);
        --office-panel-border: rgba(255, 255, 255, .12);
        --office-panel-shadow: 0 18px 42px rgba(0, 0, 0, .35);
        --office-text: rgba(255, 255, 255, .92);
        --office-muted: rgba(226, 232, 240, .68);
        --office-soft: rgba(15, 23, 42, .72);
        --office-input-bg: rgba(15, 23, 42, .82);
        --office-input-border: rgba(148, 163, 184, .28);
        --office-input-shadow: 0 2px 10px rgba(0, 0, 0, .18) inset;
        --office-table-head: rgba(2, 6, 23, .42);
        --office-table-cell: rgba(15, 23, 42, .64);
        --office-table-border: rgba(148, 163, 184, .16);
        --office-primary: #22c55e;
        --office-primary-dark: #16a34a;
        --office-hero-text: rgba(255, 255, 255, .95);
        --office-hero-muted: rgba(226, 232, 240, .78);
    }

    .office-shell {
        min-height: calc(100vh - 120px);
        padding: 22px;
        background: var(--office-page-bg);
        transition: background .2s ease;
    }

    .office-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 22px;
        color: var(--office-hero-text);
    }

    .office-title {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .office-icon {
        width: 58px;
        height: 58px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, .22);
        color: var(--office-primary-dark);
        font-size: 1.55rem;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .35);
    }

    .office-title h3 {
        margin: 0;
        font-size: 1.75rem;
        font-weight: 800;
        letter-spacing: 0;
    }

    .office-title p {
        margin: 4px 0 0;
        color: var(--office-hero-muted);
        font-weight: 600;
    }

    .office-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 22px;
    }

    .office-stat,
    .office-panel {
        background: var(--office-panel-bg);
        border: 1px solid var(--office-panel-border);
        border-radius: 18px;
        box-shadow: var(--office-panel-shadow);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        overflow: hidden;
    }

    .office-stat {
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .office-stat .stat-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(34, 197, 94, .14);
        color: var(--office-primary-dark);
        font-size: 1.3rem;
    }

    .office-stat span {
        display: block;
        color: var(--office-muted);
        font-weight: 700;
        font-size: .86rem;
    }

    .office-stat strong {
        display: block;
        color: var(--office-text);
        font-size: 1.15rem;
        margin-top: 2px;
    }

    .office-panel + .office-panel {
        margin-top: 22px;
    }

    .office-panel .panel-head {
        padding: 17px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        border-bottom: 1px solid var(--office-panel-border);
        background: var(--office-panel-head);
    }

    .office-panel .panel-title {
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--office-text);
        font-weight: 800;
    }

    .office-panel .panel-body {
        padding: 22px;
    }

    .office-panel .form-label {
        color: var(--office-text);
        font-weight: 800;
        font-size: .86rem;
    }

    .office-panel .form-control,
    .office-panel .form-select {
        min-height: 48px;
        border-radius: 12px;
        border: 1px solid var(--office-input-border);
        background: var(--office-input-bg);
        color: var(--office-text);
        box-shadow: var(--office-input-shadow);
    }

    .office-panel .form-control::placeholder {
        color: var(--office-muted);
    }

    .office-panel .form-control:focus,
    .office-panel .form-select:focus {
        border-color: rgba(34, 197, 94, .72);
        box-shadow: 0 0 0 .2rem rgba(34, 197, 94, .16);
    }

    .office-panel .form-text,
    .office-panel .text-muted,
    .office-shell .text-muted {
        color: var(--office-muted) !important;
    }

    .office-panel textarea.form-control {
        min-height: 112px;
    }

    .office-panel .btn-success {
        background: var(--office-primary);
        border-color: var(--office-primary);
        border-radius: 12px;
        min-height: 48px;
        font-weight: 800;
        box-shadow: 0 10px 22px rgba(34, 197, 94, .25);
    }

    .office-panel .btn-success:hover,
    .office-hero .btn-success:hover {
        background: var(--office-primary-dark);
        border-color: var(--office-primary-dark);
    }

    .office-panel .btn-outline-secondary,
    .office-panel .btn-outline-danger,
    .office-panel .btn-outline-primary {
        border-radius: 10px;
    }

    .office-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
    }

    .office-tabs a {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 14px;
        border-radius: 999px;
        color: var(--office-text);
        background: var(--office-soft);
        text-decoration: none;
        font-weight: 800;
        border: 1px solid rgba(255, 255, 255, .72);
    }

    .office-tabs a.active {
        background: var(--office-primary);
        color: #fff;
        border-color: var(--office-primary);
        box-shadow: 0 10px 20px rgba(34, 197, 94, .24);
    }

    .office-table {
        margin: 0;
        color: var(--office-text);
    }

    .office-table thead th {
        background: var(--office-table-head);
        color: var(--office-muted);
        font-size: .78rem;
        letter-spacing: .04em;
        text-transform: uppercase;
        border-bottom: 1px solid var(--office-table-border);
        white-space: nowrap;
    }

    .office-table tbody td {
        vertical-align: middle;
        background: var(--office-table-cell);
        border-color: var(--office-table-border);
        color: var(--office-text);
    }

    .office-table tbody tr:hover td {
        background: color-mix(in srgb, var(--office-table-cell) 86%, var(--office-primary) 14%);
    }

    .qr-thumb {
        width: 58px;
        height: 58px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid var(--office-input-border);
        background: #fff;
    }

    .office-empty {
        padding: 42px 20px;
        text-align: center;
        background: var(--office-table-cell);
        color: var(--office-muted);
        font-weight: 700;
    }

    .office-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: .28rem .62rem;
        font-size: .75rem;
        font-weight: 800;
    }

    .office-shell .modal-content {
        background: var(--office-panel-bg);
        border: 1px solid var(--office-panel-border);
        border-radius: 18px;
        color: var(--office-text);
        box-shadow: var(--office-panel-shadow);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
    }

    .office-shell .modal-header,
    .office-shell .modal-footer {
        border-color: var(--office-panel-border);
    }

    .office-shell .modal-title,
    .office-shell .form-label {
        color: var(--office-text);
    }

    html.dark .office-icon {
        color: #86efac;
        background: rgba(255, 255, 255, .10);
    }

    html.dark .office-tabs a {
        border-color: rgba(255, 255, 255, .12);
    }

    html.dark .office-panel .btn-outline-secondary,
    html.dark .office-panel .btn-outline-primary,
    html.dark .office-panel .btn-outline-danger {
        background: rgba(255, 255, 255, .06);
    }

    html.dark .office-shell .btn-close {
        filter: invert(1) grayscale(100%);
    }

    @media (max-width: 992px) {
        .office-shell { padding: 16px; }
        .office-grid { grid-template-columns: 1fr; }
        .office-hero { align-items: flex-start; flex-direction: column; }
    }
</style>
