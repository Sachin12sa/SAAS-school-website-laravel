<style>
    /*
      Payroll pages must follow the same theme contract as the rest of SMS:
      no page-level background overrides, no global button recoloring, and
      explicit html.dark support for custom helper blocks.
    */
    .hr-panel {
        background: rgba(255, 255, 255, .72);
        border: 1px solid rgba(255, 255, 255, .55);
        border-radius: 12px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .08);
        overflow: hidden;
    }

    html.dark .hr-panel {
        background: rgba(15, 23, 42, .78);
        border-color: rgba(255, 255, 255, .10);
        box-shadow: 0 10px 30px rgba(0, 0, 0, .28);
    }

    .hr-panel .panel-head {
        padding: 14px 18px;
        border-bottom: 1px solid rgba(15, 23, 42, .08);
        background: rgba(255, 255, 255, .28);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    html.dark .hr-panel .panel-head {
        background: rgba(255, 255, 255, .04);
        border-bottom-color: rgba(255, 255, 255, .08);
    }

    .hr-panel .panel-title {
        margin: 0;
        color: #111827;
        font-size: .96rem;
        font-weight: 700;
    }

    html.dark .hr-panel .panel-title {
        color: rgba(255, 255, 255, .9);
    }

    .hr-panel .panel-title i {
        color: var(--role-color, #0d6efd);
    }

    .hr-panel .panel-body {
        padding: 18px;
    }

    .hr-panel .form-label {
        color: #334155;
        font-size: .82rem;
        font-weight: 700;
    }

    html.dark .hr-panel .form-label {
        color: rgba(255, 255, 255, .76);
    }

    .hr-panel .table {
        margin-bottom: 0;
    }

    .mini-table th {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        font-weight: 700;
    }

    .money {
        font-variant-numeric: tabular-nums;
    }

    .pay-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: .25rem .55rem;
        font-size: .72rem;
        font-weight: 700;
    }

    .payroll-action-row {
        display: flex;
        justify-content: flex-end;
        gap: .5rem;
    }

    /*
      Payroll screens contain dense tables and action buttons. Keep them stable:
      the global theme has hover lift/transition effects that can feel jittery
      while moving across rows or clicking Pay/Generate actions.
    */
    .payroll-stable .card,
    .payroll-stable .btn,
    .payroll-stable .table tbody tr,
    .hr-panel,
    .hr-panel .btn,
    .hr-panel .table tbody tr {
        transition: none !important;
    }

    .payroll-stable .card:hover,
    .payroll-stable .btn:hover,
    .hr-panel .btn:hover {
        transform: none !important;
    }
</style>
