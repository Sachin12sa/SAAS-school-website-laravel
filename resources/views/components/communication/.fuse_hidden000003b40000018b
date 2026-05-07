@once
    <style>
        .comm-page {
            --comm-accent: #0f9f8f;
            --comm-accent-2: #06b6d4;
            --comm-warning: #f59e0b;
            --comm-card: rgba(255, 255, 255, .86);
            --comm-strong: #ffffff;
            --comm-border: rgba(15, 118, 110, .16);
            --comm-text: #14213d;
            --comm-muted: #64748b;
            --comm-soft: rgba(224, 242, 241, .72);
        }

        html.dark .comm-page {
            --comm-card: rgba(17, 24, 39, .84);
            --comm-strong: rgba(15, 23, 42, .96);
            --comm-border: rgba(125, 211, 252, .16);
            --comm-text: #f8fafc;
            --comm-muted: #cbd5e1;
            --comm-soft: rgba(20, 184, 166, .13);
        }

        .comm-page {
            color: var(--comm-text);
        }

        .comm-toolbar {
            background: var(--comm-card);
            border: 1px solid var(--comm-border);
            border-radius: 16px;
            box-shadow: 0 18px 42px rgba(15, 23, 42, .13);
            padding: 16px;
        }

        .comm-panel {
            background: var(--comm-card);
            border: 1px solid var(--comm-border);
            border-radius: 16px;
            box-shadow: 0 18px 42px rgba(15, 23, 42, .13);
            overflow: hidden;
        }

        .comm-panel__head {
            background: rgba(232, 245, 246, .88);
            border-bottom: 1px solid var(--comm-border);
            color: var(--comm-text);
            padding: 14px 18px;
            font-weight: 800;
        }

        html.dark .comm-panel__head {
            background: rgba(15, 23, 42, .92);
        }

        .comm-panel__body {
            padding: 18px;
        }

        .comm-page .form-control,
        .comm-page .form-select,
        .comm-page textarea {
            background: rgba(255, 255, 255, .92) !important;
            border: 1px solid rgba(148, 163, 184, .42) !important;
            border-radius: 10px !important;
            color: var(--comm-text) !important;
            min-height: 42px;
            box-shadow: none !important;
        }

        html.dark .comm-page .form-control,
        html.dark .comm-page .form-select,
        html.dark .comm-page textarea {
            background: rgba(15, 23, 42, .72) !important;
            border-color: rgba(148, 163, 184, .28) !important;
            color: #f8fafc !important;
        }

        .comm-page .form-control::placeholder,
        .comm-page textarea::placeholder {
            color: rgba(100, 116, 139, .78);
        }

        html.dark .comm-page .form-control::placeholder,
        html.dark .comm-page textarea::placeholder {
            color: rgba(203, 213, 225, .58);
        }

        .comm-page label,
        .comm-page .form-label {
            color: var(--comm-text) !important;
            font-weight: 700;
        }

        .comm-page .text-muted,
        .comm-page .form-text {
            color: var(--comm-muted) !important;
        }

        .comm-recipient {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 14px;
            border: 1px solid var(--comm-border);
            border-radius: 999px;
            background: var(--comm-soft);
            color: var(--comm-text);
            cursor: pointer;
            user-select: none;
            transition: background .15s ease, border-color .15s ease, color .15s ease;
        }

        .comm-recipient input {
            width: 15px;
            height: 15px;
        }

        .comm-recipient.is-checked {
            background: rgba(15, 159, 143, .16);
            border-color: rgba(15, 159, 143, .42);
            color: var(--comm-accent);
        }

        .comm-page .table {
            color: var(--comm-text);
            margin-bottom: 0;
        }

        .comm-page .table th,
        .comm-page .table td {
            border-color: var(--comm-border);
            vertical-align: middle;
        }

        .comm-page .table thead th {
            background: rgba(232, 245, 246, .82) !important;
            color: var(--comm-muted) !important;
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        html.dark .comm-page .table thead th {
            background: rgba(15, 23, 42, .92) !important;
        }

        .comm-empty {
            padding: 42px 18px;
            text-align: center;
            color: var(--comm-muted);
        }

        .comm-empty i {
            display: inline-flex;
            width: 48px;
            height: 48px;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: var(--comm-soft);
            color: var(--comm-accent);
            font-size: 1.35rem;
            margin-bottom: 10px;
        }

        .comm-page .note-editor,
        .comm-page .note-toolbar,
        .comm-page .note-editing-area,
        .comm-page .note-editable {
            background: var(--comm-strong) !important;
            color: var(--comm-text) !important;
            border-color: var(--comm-border) !important;
        }

        .comm-page .note-btn {
            color: var(--comm-text) !important;
        }

        .comm-page .select2-container--default .select2-selection--multiple {
            background: rgba(255, 255, 255, .92) !important;
            border: 1px solid rgba(148, 163, 184, .42) !important;
            border-radius: 10px !important;
            min-height: 42px;
            padding: 3px 6px;
        }

        html.dark .comm-page .select2-container--default .select2-selection--multiple {
            background: rgba(15, 23, 42, .72) !important;
            border-color: rgba(148, 163, 184, .28) !important;
        }

        .comm-page .select2-container--default .select2-selection__choice {
            background: var(--comm-soft) !important;
            border-color: var(--comm-border) !important;
            color: var(--comm-text) !important;
            border-radius: 999px !important;
            padding: 2px 8px !important;
        }
    </style>
@endonce
