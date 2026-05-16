<style>
    #class-timetable-page {
        color: #111827;
        min-height: calc(100vh - 60px);
        background:
            linear-gradient(135deg, rgba(255, 255, 255, .58), rgba(240, 253, 250, .46)),
            linear-gradient(135deg, #f4f7ee 0%, #d7ece7 48%, #b8ebef 100%);
        padding-bottom: 36px;
    }

    #class-timetable-page .container-fluid {
        padding-left: clamp(28px, 2.2vw, 42px);
        padding-right: clamp(28px, 2.2vw, 42px);
    }

    #class-timetable-page h4,
    #class-timetable-page h6,
    #class-timetable-page .tt-card-header,
    #class-timetable-page .fw-semibold {
        color: #111827 !important;
    }

    #class-timetable-page .text-muted,
    #class-timetable-page .small:not(.step-label) {
        color: #475569 !important;
    }

    #class-timetable-page .tt-page-head {
        padding: 20px 0 10px;
    }

    #class-timetable-page .tt-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #fee2e2;
        color: #dc2626;
        font-size: 1.2rem;
    }

    #class-timetable-page .tt-card {
        background: rgba(255, 255, 255, .96);
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, .08);
        overflow: hidden;
    }

    #class-timetable-page .tt-card-header {
        position: relative;
        border-bottom: 1px solid #e5e7eb;
        padding: 16px 20px;
        font-weight: 700;
        color: #111827;
        background: linear-gradient(180deg, #ffffff, #f9fbfd);
    }

    #class-timetable-page .tt-card-header::after {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 3px;
        background: linear-gradient(90deg, #ef4444, #f59e0b, #14b8a6);
    }

    #class-timetable-page label,
    #class-timetable-page .form-label,
    #class-timetable-page th,
    #class-timetable-page .fw-semibold {
        color: #111827 !important;
    }

    #class-timetable-page .form-control,
    #class-timetable-page .form-select {
        color: #111827 !important;
        background-color: #fff !important;
        border-color: #94a3b8 !important;
        border-radius: 10px;
        min-height: 44px;
        box-shadow: none !important;
        font-weight: 600;
    }

    #class-timetable-page .form-control:focus,
    #class-timetable-page .form-select:focus {
        border-color: #14b8a6 !important;
        box-shadow: 0 0 0 .2rem rgba(20, 184, 166, .14) !important;
    }

    #class-timetable-page .form-label {
        margin-bottom: 6px;
        font-size: .78rem;
    }

    #class-timetable-page .table-responsive {
        overflow-x: auto;
    }

    #class-timetable-page .schedule-table {
        min-width: 1120px;
        color: #111827;
        border-collapse: separate;
        border-spacing: 0;
    }

    #class-timetable-page .schedule-table thead th {
        background: #f8fafc;
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        padding: 14px 18px;
        border-color: #e5e7eb;
        color: #172033 !important;
    }

    #class-timetable-page .schedule-table td {
        padding: 12px 14px;
        border-color: #e5e7eb;
        background: #ffffff;
        vertical-align: middle;
    }

    #class-timetable-page .schedule-table th:first-child,
    #class-timetable-page .schedule-table td:first-child {
        padding-left: 24px;
        min-width: 88px;
    }

    #class-timetable-page .schedule-table tbody tr {
        transition: background .12s ease;
    }

    #class-timetable-page .schedule-table tbody tr:hover {
        background: #f8fafc;
    }

    #class-timetable-page .break-row,
    #class-timetable-page .break-row td {
        background: #fff7ed !important;
    }

    #class-timetable-page .row-has-error td {
        background: #fff1f2 !important;
        box-shadow: inset 4px 0 0 #ef4444;
    }

    #class-timetable-page .teacher-load {
        line-height: 1.35;
        color: #64748b !important;
    }

    #class-timetable-page .tt-inline-alert {
        border-radius: 12px;
        padding: 12px 14px;
        margin-bottom: 14px;
        font-weight: 600;
        border: 1px solid transparent;
    }

    #class-timetable-page .tt-alert-danger {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }

    #class-timetable-page .tt-alert-success {
        background: #ecfdf5;
        border-color: #bbf7d0;
        color: #166534;
    }

    #class-timetable-page .row-tools {
        border-top: 1px solid #e5e7eb;
        background: #f8fafc;
        padding: 18px 24px;
    }

    #class-timetable-page .rule-box {
        border: 1px solid #e2e8f0 !important;
        border-radius: 12px !important;
        background: #fbfdff;
        padding: 18px !important;
    }

    #class-timetable-page .apply-box {
        border: 1px solid #ccfbf1;
        background: #f0fdfa;
        border-radius: 10px;
        padding: 14px 18px 14px 3.6rem;
        margin-left: 0;
        overflow: visible;
    }

    #class-timetable-page .apply-box .form-check-input {
        margin-left: -2.55rem;
        margin-top: .2rem;
    }

    #class-timetable-page .btn-tt-dark {
        background: #111827;
        border-color: #111827;
        color: #fff;
        border-radius: 10px;
        font-weight: 700;
        min-height: 42px;
    }

    #class-timetable-page .btn-tt-dark:hover {
        background: #020617;
        border-color: #020617;
        color: #fff;
    }

    #class-timetable-page .btn-tt-outline {
        border-radius: 10px;
        font-weight: 700;
        min-height: 42px;
        color: #111827;
        border-color: #94a3b8;
        background: #fff;
    }

    #class-timetable-page .btn-tt-outline:hover {
        color: #020617;
        border-color: #14b8a6;
        background: #f0fdfa;
    }

    #class-timetable-page #add-break {
        color: #b45309;
        border-color: #f59e0b;
        background: #fffbeb;
    }

    #class-timetable-page #add-break:hover {
        color: #78350f;
        background: #fef3c7;
    }

    #class-timetable-page #add-row {
        color: #1f2937;
        background: #fff;
    }

    #class-timetable-page .btn-row-remove {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    #class-timetable-page .break-toggle {
        width: 1.15rem;
        height: 1.15rem;
        border-color: #94a3b8;
    }

    html.dark #class-timetable-page {
        background:
            linear-gradient(135deg, rgba(15, 23, 42, .92), rgba(6, 78, 59, .86)),
            #020617;
    }

    html.dark #class-timetable-page,
    html.dark #class-timetable-page label,
    html.dark #class-timetable-page .form-label,
    html.dark #class-timetable-page th,
    html.dark #class-timetable-page .fw-semibold,
    html.dark #class-timetable-page .tt-card-header {
        color: #f8fafc !important;
    }

    html.dark #class-timetable-page .tt-card,
    html.dark #class-timetable-page .tt-card-header,
    html.dark #class-timetable-page .row-tools {
        background: #111827;
        border-color: #374151;
    }

    html.dark #class-timetable-page .tt-card {
        box-shadow: 0 18px 34px rgba(0, 0, 0, .28);
    }

    html.dark #class-timetable-page .rule-box {
        background: #172033;
        border-color: #374151 !important;
    }

    html.dark #class-timetable-page .apply-box {
        background: rgba(20, 184, 166, .12);
        border-color: rgba(45, 212, 191, .35);
    }

    html.dark #class-timetable-page .form-control,
    html.dark #class-timetable-page .form-select {
        color: #f8fafc !important;
        background-color: #111827 !important;
        border-color: #64748b !important;
    }

    html.dark #class-timetable-page .text-muted,
    html.dark #class-timetable-page .small:not(.step-label) {
        color: #cbd5e1 !important;
    }

    html.dark #class-timetable-page .schedule-table {
        color: #f8fafc;
    }

    html.dark #class-timetable-page .schedule-table thead th {
        background: #111827;
        color: #f8fafc !important;
    }

    html.dark #class-timetable-page .schedule-table td {
        background: #0f172a;
        border-color: #263244;
    }

    html.dark #class-timetable-page .break-row,
    html.dark #class-timetable-page .break-row td {
        background: #2b2315 !important;
    }

    html.dark #class-timetable-page .schedule-table tbody tr:hover {
        background: #273449;
    }

    html.dark #class-timetable-page .row-has-error td {
        background: #311827 !important;
        box-shadow: inset 4px 0 0 #fb7185;
    }

    html.dark #class-timetable-page .teacher-load {
        color: #cbd5e1 !important;
    }

    html.dark #class-timetable-page .tt-alert-danger {
        background: rgba(127, 29, 29, .42);
        border-color: rgba(248, 113, 113, .42);
        color: #fecaca;
    }

    html.dark #class-timetable-page .tt-alert-success {
        background: rgba(6, 95, 70, .35);
        border-color: rgba(52, 211, 153, .38);
        color: #bbf7d0;
    }

    html.dark #class-timetable-page .btn-tt-outline {
        color: #f8fafc;
        background: #111827;
        border-color: #64748b;
    }
</style>
