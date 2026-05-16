<style>
    .smart-tt .smart-panel {
        background: rgba(255, 255, 255, .76);
        border: 1px solid rgba(148, 163, 184, .24);
        border-radius: 12px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .08);
        overflow: hidden;
    }

    html.dark .smart-tt .smart-panel {
        background: rgba(15, 23, 42, .78);
        border-color: rgba(255, 255, 255, .10);
        box-shadow: 0 10px 30px rgba(0, 0, 0, .28);
    }

    .smart-tt .panel-head {
        padding: 14px 18px;
        border-bottom: 1px solid rgba(15, 23, 42, .08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    html.dark .smart-tt .panel-head {
        border-bottom-color: rgba(255, 255, 255, .08);
    }

    .smart-tt .panel-title {
        margin: 0;
        font-size: .98rem;
        font-weight: 700;
    }

    .smart-tt .panel-body {
        padding: 18px;
    }

    .smart-tt .form-label {
        font-size: .8rem;
        font-weight: 700;
    }

    .smart-tt .table th {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .smart-tt .stable-action,
    .smart-tt .smart-panel,
    .smart-tt .table tbody tr {
        transition: none !important;
    }

    .smart-tt .stable-action:hover {
        transform: none !important;
    }
</style>
