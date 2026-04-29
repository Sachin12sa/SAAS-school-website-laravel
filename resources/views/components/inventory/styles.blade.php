<style>
    .inventory-shell {
        --inv-bg:
            radial-gradient(circle at top left, rgba(244, 231, 205, .55), transparent 34%),
            linear-gradient(135deg, #9eb9ad 0%, #72aaa6 45%, #bdeaf0 100%);
        --inv-panel: rgba(255, 255, 255, .72);
        --inv-panel-head: rgba(255, 255, 255, .38);
        --inv-border: rgba(255, 255, 255, .78);
        --inv-text: #172033;
        --inv-muted: #64748b;
        --inv-input: rgba(255, 255, 255, .88);
        --inv-table-head: rgba(241, 245, 249, .92);
        --inv-table-cell: rgba(255, 255, 255, .88);
        --inv-primary: #42bf72;
        --inv-accent: #0d9488;
        --inv-danger: #ef4444;
        min-height: calc(100vh - 120px);
        padding: 22px;
        background: var(--inv-bg);
        color: var(--inv-text);
    }

    html.dark .inventory-shell {
        --inv-bg:
            radial-gradient(circle at top left, rgba(20, 184, 166, .24), transparent 32%),
            radial-gradient(circle at bottom right, rgba(34, 197, 94, .16), transparent 34%),
            linear-gradient(135deg, #0f172a 0%, #102235 46%, #053233 100%);
        --inv-panel: rgba(15, 23, 42, .78);
        --inv-panel-head: rgba(255, 255, 255, .06);
        --inv-border: rgba(255, 255, 255, .12);
        --inv-text: rgba(255, 255, 255, .92);
        --inv-muted: rgba(226, 232, 240, .68);
        --inv-input: rgba(15, 23, 42, .82);
        --inv-table-head: rgba(2, 6, 23, .42);
        --inv-table-cell: rgba(15, 23, 42, .64);
        --inv-primary: #22c55e;
        --inv-accent: #2dd4bf;
    }

    .inventory-hero {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 20px;
        color: #fff;
    }

    .inventory-title {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .inventory-icon {
        width: 58px;
        height: 58px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, .22);
        color: var(--inv-accent);
        font-size: 1.55rem;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .34);
    }

    .inventory-title h3 {
        margin: 0;
        font-size: 1.75rem;
        font-weight: 800;
        letter-spacing: 0;
    }

    .inventory-title p {
        margin: 4px 0 0;
        color: rgba(255, 255, 255, .9);
        font-weight: 600;
    }

    .inventory-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .inventory-tabs a {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .20);
        color: #fff;
        border: 1px solid rgba(255, 255, 255, .28);
        text-decoration: none;
        font-weight: 800;
        box-shadow: 0 8px 18px rgba(15, 23, 42, .08);
    }

    .inventory-tabs a.active,
    .inventory-tabs a:hover {
        background: var(--inv-primary);
        border-color: var(--inv-primary);
        color: #fff;
    }

    .inventory-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    .inventory-stat,
    .inventory-panel {
        background: var(--inv-panel);
        border: 1px solid var(--inv-border);
        border-radius: 18px;
        box-shadow: 0 18px 38px rgba(15, 23, 42, .18);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        overflow: hidden;
    }

    html.dark .inventory-stat,
    html.dark .inventory-panel {
        box-shadow: 0 18px 42px rgba(0, 0, 0, .35);
    }

    .inventory-stat {
        padding: 18px;
        display: flex;
        gap: 13px;
        align-items: center;
    }

    .inventory-stat i {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(34, 197, 94, .15);
        color: var(--inv-accent);
        font-size: 1.2rem;
    }

    .inventory-stat span {
        display: block;
        color: var(--inv-muted);
        font-weight: 800;
        font-size: .82rem;
    }

    .inventory-stat strong {
        color: var(--inv-text);
        font-size: 1.1rem;
    }

    .inventory-panel__header {
        padding: 16px 20px;
        border-bottom: 1px solid var(--inv-border);
        background: var(--inv-panel-head);
        color: var(--inv-text);
        font-weight: 900;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .inventory-panel__body {
        padding: 20px;
    }

    .inventory-shell .form-label {
        color: var(--inv-text) !important;
        font-weight: 800;
        font-size: .86rem;
    }

    .inventory-shell .form-control,
    .inventory-shell .form-select {
        min-height: 48px;
        border-radius: 12px;
        border: 1px solid rgba(148, 163, 184, .45);
        background: var(--inv-input) !important;
        color: var(--inv-text) !important;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .05) inset;
    }

    .inventory-shell textarea.form-control { min-height: 104px; }
    .inventory-shell .form-control::placeholder { color: var(--inv-muted) !important; opacity: 1; }
    .inventory-shell .form-text,
    .inventory-shell .text-muted { color: var(--inv-muted) !important; }
    .inventory-shell .form-select option { background: var(--inv-input); color: var(--inv-text); }

    .inventory-shell .btn-success {
        background: var(--inv-primary);
        border-color: var(--inv-primary);
        border-radius: 12px;
        min-height: 44px;
        font-weight: 900;
    }

    .inventory-table {
        margin: 0;
        color: var(--inv-text);
    }

    .inventory-table thead th {
        background: var(--inv-table-head);
        color: #475569;
        border-color: rgba(226, 232, 240, .75);
        padding: 14px 16px;
        font-size: .78rem;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    html.dark .inventory-table thead th { color: rgba(226, 232, 240, .74); }

    .inventory-table tbody td {
        background: var(--inv-table-cell);
        color: var(--inv-text);
        border-color: rgba(226, 232, 240, .68);
        padding: 13px 16px;
        vertical-align: middle;
    }

    html.dark .inventory-table tbody td { border-color: rgba(148, 163, 184, .16); }

    .inventory-empty {
        padding: 42px 20px !important;
        text-align: center;
        color: var(--inv-muted) !important;
        font-weight: 800;
    }

    .inventory-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
    }

    .inventory-item-row {
        display: grid;
        grid-template-columns: 1.1fr 1.4fr .7fr .7fr .7fr 44px;
        gap: 10px;
        align-items: end;
        margin-bottom: 10px;
    }

    @media (max-width: 1199px) {
        .inventory-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .inventory-item-row { grid-template-columns: 1fr 1fr; }
    }

    @media (max-width: 767px) {
        .inventory-shell { padding: 14px; }
        .inventory-grid { grid-template-columns: 1fr; }
        .inventory-hero { align-items: flex-start; flex-direction: column; }
    }
</style>
