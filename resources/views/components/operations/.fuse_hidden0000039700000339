@once
    <style>
        .ops-page {
            --ops-surface: rgba(255, 255, 255, .86);
            --ops-surface-strong: #ffffff;
            --ops-soft: rgba(224, 242, 241, .78);
            --ops-border: rgba(15, 118, 110, .16);
            --ops-text: #14213d;
            --ops-muted: #64748b;
            --ops-head: rgba(232, 245, 246, .92);
            --ops-accent: #0f9f8f;
            --ops-danger: #f66f74;
        }

        html.dark .ops-page {
            --ops-surface: rgba(17, 24, 39, .82);
            --ops-surface-strong: #111827;
            --ops-soft: rgba(15, 23, 42, .74);
            --ops-border: rgba(125, 211, 252, .16);
            --ops-text: #f8fafc;
            --ops-muted: #cbd5e1;
            --ops-head: rgba(15, 23, 42, .92);
            --ops-accent: #2dd4bf;
            --ops-danger: #fb7185;
        }

        .ops-page .app-content {
            color: var(--ops-text) !important;
        }

        .ops-hero {
            background:
                radial-gradient(circle at top left, rgba(255,255,255,.46), transparent 34%),
                linear-gradient(135deg, rgba(212, 206, 184, .72), rgba(168, 224, 226, .88) 54%, rgba(83, 140, 137, .72));
            border-bottom: 1px solid var(--ops-border);
            padding: 18px 0 20px;
            margin-bottom: 18px;
        }

        html.dark .ops-hero {
            background:
                radial-gradient(circle at top left, rgba(59,130,246,.22), transparent 30%),
                linear-gradient(135deg, #07111f, #10253a 48%, #073935);
        }

        .ops-title {
            color: #ffffff;
            font-weight: 800;
            letter-spacing: 0;
            text-shadow: 0 2px 16px rgba(0,0,0,.18);
        }

        .ops-subtitle {
            color: rgba(255,255,255,.86);
            font-weight: 600;
        }

        .ops-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            background: rgba(255,255,255,.28);
            color: var(--ops-accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.45rem;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.36);
        }

        .ops-panel,
        .ground-card,
        .form-section,
        .ops-page .card {
            background: var(--ops-surface);
            border: 1px solid var(--ops-border) !important;
            border-radius: 14px !important;
            box-shadow: 0 18px 42px rgba(15, 23, 42, .13);
            overflow: hidden;
            color: var(--ops-text) !important;
        }

        .ops-panel__header,
        .ground-card .gc-header,
        .form-section .fs-head,
        .ops-page .card-header {
            background: var(--ops-head) !important;
            border-bottom: 1px solid var(--ops-border) !important;
            color: var(--ops-text) !important;
            font-weight: 800;
        }

        .ground-card .gc-header,
        .form-section .fs-head {
            border-bottom: 2px solid var(--ops-danger) !important;
        }

        .ops-panel__body {
            padding: 20px;
        }

        .ops-page .table,
        .ops-page .table tbody,
        .ops-page .table td,
        .ops-page .table th {
            color: var(--ops-text);
            border-color: var(--ops-border);
        }

        .ops-page .table thead th,
        .ops-page .table-light,
        .student-table thead th,
        .emp-table thead th {
            background: var(--ops-head) !important;
            color: var(--ops-muted) !important;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .ops-page .table tbody tr:hover,
        .student-table tbody tr:hover,
        .emp-table tbody tr:hover {
            background: rgba(45, 212, 191, .10) !important;
        }

        .ops-page .form-control,
        .ops-page .form-select,
        .ops-page textarea,
        .ops-page input[type="file"] {
            background: rgba(255,255,255,.92) !important;
            border: 1px solid rgba(148, 163, 184, .42) !important;
            border-radius: 10px !important;
            color: var(--ops-text) !important;
            min-height: 42px !important;
            box-shadow: none !important;
        }

        .ops-page label,
        .ops-page .form-label,
        .ops-page .form-check-label {
            color: var(--ops-text) !important;
            font-weight: 700 !important;
        }

        .ops-page .form-control::placeholder,
        .ops-page textarea::placeholder {
            color: rgba(100, 116, 139, .78) !important;
        }

        .ops-page .form-select option,
        .ops-page select option {
            background: #ffffff !important;
            color: #14213d !important;
        }

        html.dark .ops-page .form-control,
        html.dark .ops-page .form-select,
        html.dark .ops-page textarea,
        html.dark .ops-page input[type="file"] {
            background: rgba(15, 23, 42, .72) !important;
            border-color: rgba(148, 163, 184, .28) !important;
            color: #f8fafc !important;
        }

        html.dark .ops-page label,
        html.dark .ops-page .form-label,
        html.dark .ops-page .form-check-label {
            color: #f8fafc !important;
        }

        html.dark .ops-page .form-control::placeholder,
        html.dark .ops-page textarea::placeholder {
            color: rgba(203, 213, 225, .58) !important;
        }

        html.dark .ops-page .form-select option,
        html.dark .ops-page select option {
            background: #111827 !important;
            color: #f8fafc !important;
        }

        .ops-page .text-muted,
        .ops-page .form-text,
        .ops-page .field-label,
        .ops-page .small.text-muted {
            color: var(--ops-muted) !important;
        }

        .ops-page .btn-primary,
        .ops-page .btn-success {
            background: #35bf73;
            border-color: #35bf73;
            color: #fff;
            box-shadow: 0 10px 22px rgba(53, 191, 115, .22);
        }

        .ops-page .btn-outline-primary,
        .ops-page .btn-outline-success,
        .ops-page .btn-outline-info {
            border-color: var(--ops-accent);
            color: var(--ops-accent);
            background: transparent;
        }

        .ops-page .btn-outline-primary:hover,
        .ops-page .btn-outline-success:hover,
        .ops-page .btn-outline-info:hover {
            background: var(--ops-accent);
            color: #fff;
        }

        .ops-page .field-row {
            border-bottom: 1px solid var(--ops-border) !important;
        }

        .ops-page .upload-btn,
        .ops-page .generate-bar {
            background: var(--ops-soft) !important;
            border-color: var(--ops-border) !important;
            color: var(--ops-text) !important;
        }

        .ops-page .note-editor,
        .ops-page .note-toolbar,
        .ops-page .note-editing-area,
        .ops-page .note-editable {
            background: var(--ops-surface-strong) !important;
            color: var(--ops-text) !important;
            border-color: var(--ops-border) !important;
        }

        @media (max-width: 768px) {
            .ops-page .field-row {
                grid-template-columns: 1fr !important;
                gap: 8px;
            }
        }
    </style>
@endonce
