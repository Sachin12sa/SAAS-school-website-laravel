<style>
    .reception-page {
        --rx-bg: rgba(255, 255, 255, .82);
        --rx-bg-soft: rgba(255, 255, 255, .58);
        --rx-border: rgba(15, 23, 42, .10);
        --rx-text: #0f172a;
        --rx-muted: #64748b;
        --rx-accent: #0d9488;
        --rx-accent-soft: rgba(13, 148, 136, .13);
        --rx-shadow: 0 18px 42px rgba(15, 23, 42, .11);
    }

    html.dark .reception-page {
        --rx-bg: rgba(9, 16, 33, .86);
        --rx-bg-soft: rgba(15, 23, 42, .68);
        --rx-border: rgba(148, 163, 184, .18);
        --rx-text: #f8fafc;
        --rx-muted: #94a3b8;
        --rx-accent: #22d3ee;
        --rx-accent-soft: rgba(34, 211, 238, .13);
        --rx-shadow: 0 20px 50px rgba(0, 0, 0, .32);
    }

    .reception-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
    }

    .reception-tabs a {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 13px;
        border: 1px solid var(--rx-border);
        border-radius: 10px;
        color: var(--rx-muted);
        background: var(--rx-bg-soft);
        text-decoration: none;
        font-size: .84rem;
        font-weight: 700;
        transition: all .15s ease;
    }

    .reception-tabs a:hover,
    .reception-tabs a.active {
        color: var(--rx-text);
        border-color: rgba(13, 148, 136, .35);
        background: var(--rx-accent-soft);
    }

    html.dark .reception-tabs a:hover,
    html.dark .reception-tabs a.active {
        border-color: rgba(34, 211, 238, .35);
    }

    .reception-grid {
        display: grid;
        grid-template-columns: minmax(320px, .9fr) minmax(420px, 1.35fr);
        gap: 18px;
    }

    .reception-card {
        border: 1px solid var(--rx-border);
        border-radius: 16px;
        background: var(--rx-bg);
        box-shadow: var(--rx-shadow);
        overflow: hidden;
        color: var(--rx-text);
    }

    .reception-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 18px;
        border-bottom: 1px solid var(--rx-border);
        background: linear-gradient(90deg, var(--rx-accent-soft), transparent);
    }

    .reception-card-header h2 {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
        color: var(--rx-text);
    }

    .reception-card-body {
        padding: 18px;
    }

    .reception-form label {
        font-size: .76rem;
        font-weight: 800;
        color: var(--rx-muted);
        margin-bottom: 6px;
    }

    .reception-form .form-control,
    .reception-form .form-select {
        min-height: 42px;
        border-radius: 10px;
        border-color: var(--rx-border);
        color: var(--rx-text);
        background-color: var(--rx-bg-soft);
    }

    .reception-form textarea.form-control {
        min-height: 84px;
    }

    .reception-table-wrap {
        overflow: auto;
    }

    .reception-table {
        width: 100%;
        min-width: 760px;
        margin: 0;
        color: var(--rx-text);
    }

    .reception-table th {
        font-size: .72rem;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: var(--rx-muted);
        background: var(--rx-bg-soft);
        border-bottom: 1px solid var(--rx-border);
        white-space: nowrap;
    }

    .reception-table td {
        vertical-align: middle;
        border-color: var(--rx-border);
        font-size: .84rem;
    }

    .reception-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border-radius: 999px;
        padding: 4px 9px;
        font-size: .72rem;
        font-weight: 800;
        color: var(--rx-accent);
        background: var(--rx-accent-soft);
    }

    .reception-actions {
        display: flex;
        gap: 6px;
        justify-content: flex-end;
    }

    .reception-actions .btn {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        border-radius: 9px;
    }

    .reception-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 18px;
    }

    .reception-stat {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px;
        border: 1px solid var(--rx-border);
        border-radius: 16px;
        background: var(--rx-bg);
        color: var(--rx-text);
        box-shadow: var(--rx-shadow);
    }

    .reception-stat-icon {
        width: 44px;
        height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        background: var(--rx-accent-soft);
        color: var(--rx-accent);
        font-size: 1.1rem;
        flex: 0 0 auto;
    }

    .reception-stat span {
        color: var(--rx-muted);
        font-size: .78rem;
        font-weight: 800;
    }

    .reception-stat strong {
        display: block;
        font-size: 1.6rem;
        line-height: 1.1;
    }

    @media (max-width: 1100px) {
        .reception-grid,
        .reception-stat-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
