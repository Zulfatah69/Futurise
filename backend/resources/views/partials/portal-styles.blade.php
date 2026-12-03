<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    :root {
        --font-sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        --font-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;

        --bg-canvas: #F5F6FA;
        --bg-surface: #FFFFFF;
        --bg-subtle: #F9FAFC;
        --bg-hover: #F1F4F9;

        --ink-primary: #14172E;
        --ink-secondary: #4B5268;
        --ink-muted: #666E85;

        --border-hairline: #E3E6F0;
        --border-control: #8F98AE;
        --border-strong: #CBD2E3;

        --brand-navy: #23275B;
        --brand-navy-hover: #181B42;
        --brand-accent: #017DC7;
        --brand-accent-soft: #EEF6FD;
        --brand-cyan: #00A8C6;

        --status-success-bg: #EEFBF4;
        --status-success-border: #BBEAD0;
        --status-success-ink: #0F6B43;

        --status-warn-bg: #FFF9EB;
        --status-warn-border: #F5DA92;
        --status-warn-ink: #8A4F00;

        --status-info-bg: #EFF6FF;
        --status-info-border: #C5DCFC;
        --status-info-ink: #184E9E;

        --status-danger-bg: #FEF2F2;
        --status-danger-border: #FACACA;
        --status-danger-ink: #9E1C1C;

        --radius-lg: 12px;
        --radius-md: 8px;
        --radius-sm: 6px;

        --shadow-sm: 0 1px 2px rgba(20, 23, 46, 0.04);
        --shadow-md: 0 10px 26px -6px rgba(20, 23, 46, 0.12), 0 2px 6px -2px rgba(20, 23, 46, 0.05);

        interpolate-size: allow-keywords;
    }

    *, *::before, *::after {
        box-sizing: border-box;
    }

    html {
        font-family: var(--font-sans);
        color: var(--ink-primary);
        background-color: var(--bg-canvas);
        -webkit-font-smoothing: antialiased;
        text-rendering: optimizeLegibility;
    }

    body {
        margin: 0;
        min-height: 100dvh;
        line-height: 1.5;
        font-size: 0.9375rem;
        color: var(--ink-primary);
        background-color: var(--bg-canvas);
    }

    h1, h2, h3, h4, p, ul, ol, dl, dd, figure {
        margin: 0;
    }

    h1, h2, h3 {
        text-wrap: balance;
        letter-spacing: -0.02em;
        color: var(--ink-primary);
    }

    p {
        text-wrap: pretty;
    }

    button, input, select, textarea {
        font: inherit;
        color: inherit;
    }

    :where(a, button, input, select, textarea, summary, [tabindex]):focus-visible {
        outline: 2px solid var(--brand-accent);
        outline-offset: 2px;
    }

    .visually-hidden:where(:not(:focus-within, :active)) {
        position: absolute !important;
        clip-path: inset(50%) !important;
        overflow: hidden !important;
        width: 1px !important;
        height: 1px !important;
        margin: -1px !important;
        padding: 0 !important;
        border: 0 !important;
        white-space: nowrap !important;
    }

    .mono-num {
        font-family: var(--font-mono);
        font-variant-numeric: tabular-nums;
    }

    /* Buttons */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        min-block-size: 40px;
        padding: 0.5rem 1rem;
        border-radius: var(--radius-md);
        border: 1px solid transparent;
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.25;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.16s ease, border-color 0.16s ease, color 0.16s ease, box-shadow 0.16s ease;
    }

    .btn-lg {
        min-block-size: 48px;
        padding: 0.75rem 1.25rem;
        font-size: 0.9375rem;
    }

    .btn-sm {
        min-block-size: 34px;
        padding: 0.375rem 0.75rem;
        font-size: 0.8125rem;
    }

    .btn-primary {
        background-color: var(--brand-navy);
        color: #FFFFFF;
    }

    .btn-primary:hover:not(:disabled) {
        background-color: var(--brand-navy-hover);
    }

    .btn-accent {
        background-color: var(--brand-accent);
        color: #FFFFFF;
    }

    .btn-accent:hover:not(:disabled) {
        background-color: #0169A8;
    }

    .btn-outline {
        background-color: var(--bg-surface);
        border-color: var(--border-strong);
        color: var(--ink-primary);
    }

    .btn-outline:hover:not(:disabled) {
        background-color: var(--bg-subtle);
        border-color: var(--brand-navy);
        color: var(--brand-navy);
    }

    .btn-ghost {
        background-color: transparent;
        color: var(--ink-secondary);
    }

    .btn-ghost:hover:not(:disabled) {
        background-color: var(--bg-hover);
        color: var(--ink-primary);
    }

    .btn-danger-outline {
        background-color: var(--bg-surface);
        border-color: var(--status-danger-border);
        color: var(--status-danger-ink);
    }

    .btn-danger-outline:hover:not(:disabled) {
        background-color: var(--status-danger-bg);
    }

    .btn:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    /* Alerts (full subtle border + icon, no side-tab stripe) */
    .alert {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.875rem 1rem;
        border-radius: var(--radius-md);
        border: 1px solid transparent;
        font-size: 0.875rem;
        line-height: 1.5;
    }

    .alert svg {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
        margin-top: 0.125rem;
    }

    .alert-body {
        min-inline-size: 0;
        flex: 1;
    }

    .alert-body ul {
        padding-left: 1.125rem;
        margin-top: 0.375rem;
    }

    .alert-success {
        background-color: var(--status-success-bg);
        border-color: var(--status-success-border);
        color: var(--status-success-ink);
    }

    .alert-info {
        background-color: var(--status-info-bg);
        border-color: var(--status-info-border);
        color: var(--status-info-ink);
    }

    .alert-warning {
        background-color: var(--status-warn-bg);
        border-color: var(--status-warn-border);
        color: var(--status-warn-ink);
    }

    .alert-error {
        background-color: var(--status-danger-bg);
        border-color: var(--status-danger-border);
        color: var(--status-danger-ink);
    }

    /* Form Controls */
    .form-field {
        display: flex;
        flex-direction: column;
        gap: 0.375rem;
        position: relative;
        min-inline-size: 0;
    }

    .form-field.full {
        grid-column: 1 / -1;
    }

    .form-label {
        font-size: 0.8125rem;
        font-weight: 600;
        color: var(--ink-primary);
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }

    .req {
        color: #DC2626;
    }

    .field-hint {
        font-size: 0.75rem;
        color: var(--ink-muted);
        line-height: 1.45;
    }

    .input-control,
    textarea.input-control {
        width: 100%;
        min-block-size: 44px;
        padding: 0.625rem 0.875rem;
        border: 1px solid var(--border-control);
        border-radius: var(--radius-md);
        background-color: var(--bg-surface);
        color: var(--ink-primary);
        font-size: max(1rem, 0.9375rem);
        line-height: 1.4;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }

    textarea.input-control {
        min-block-size: 92px;
        resize: vertical;
    }

    .input-control:hover:not(:disabled) {
        border-color: var(--brand-navy);
    }

    .input-control:focus {
        border-color: var(--brand-accent);
        box-shadow: 0 0 0 3px rgba(1, 125, 199, 0.14);
        outline: none;
    }

    :is(.input-control, select.ui-select):is(:user-invalid, .user-invalid-fallback) {
        border-color: #DC2626;
        background-color: #FFFDFD;
    }

    .password-wrap {
        position: relative;
    }

    .password-wrap .input-control {
        padding-inline-end: 2.75rem;
    }

    .password-toggle {
        position: absolute;
        inset-inline-end: 0.5rem;
        inset-block-start: 50%;
        transform: translateY(-50%);
        width: 34px;
        height: 34px;
        border: none;
        border-radius: var(--radius-sm);
        background: transparent;
        color: var(--ink-muted);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .password-toggle:hover {
        color: var(--ink-primary);
        background-color: var(--bg-hover);
    }

    .password-toggle svg {
        width: 18px;
        height: 18px;
    }

    /* Modern Branded Select (Native Customizable Select + Progressive JS Fallback) */
    select.ui-select {
        width: 100%;
        min-block-size: 44px;
        padding: 0.625rem 2.5rem 0.625rem 0.875rem;
        border: 1px solid var(--border-control);
        border-radius: var(--radius-md);
        background-color: var(--bg-surface);
        color: var(--ink-primary);
        font-size: max(1rem, 0.9375rem);
        line-height: 1.4;
        cursor: pointer;
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2323275B' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.875rem center;
        background-size: 16px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    select.ui-select:hover:not(:disabled) {
        border-color: var(--brand-navy);
    }

    select.ui-select:focus {
        border-color: var(--brand-accent);
        box-shadow: 0 0 0 3px rgba(1, 125, 199, 0.14);
    }

    @supports (appearance: base-select) {
        select.ui-select,
        select.ui-select::picker(select) {
            appearance: base-select;
        }

        select.ui-select {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.625rem;
            padding: 0.625rem 0.875rem;
            background-image: none;
        }

        select.ui-select > button {
            display: contents;
            font: inherit;
            color: inherit;
        }

        select.ui-select selectedcontent {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        select.ui-select::picker-icon {
            color: var(--ink-secondary);
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        }

        select.ui-select:open::picker-icon {
            transform: rotate(180deg);
        }

        select.ui-select::picker(select) {
            background-color: var(--bg-surface);
            color: var(--ink-primary);
            border: 1px solid var(--border-strong);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-md);
            padding: 0.375rem;
            margin-block-start: 0.375rem;
            width: anchor-size(width);
            max-block-size: 280px;
            overflow-y: auto;
            opacity: 0;
            transform: translateY(-4px);
            transition: display, overlay, opacity 0.18s ease-out, transform 0.18s ease-out;
            transition-behavior: allow-discrete;
        }

        select.ui-select:open::picker(select) {
            opacity: 1;
            transform: translateY(0);
        }

        @starting-style {
            select.ui-select:open::picker(select) {
                opacity: 0;
                transform: translateY(-4px);
            }
        }

        select.ui-select option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5625rem 0.75rem;
            border-radius: var(--radius-sm);
            font-size: 0.875rem;
            color: var(--ink-primary);
            cursor: pointer;
            transition: background-color 0.12s ease;
        }

        select.ui-select option::checkmark {
            order: 1;
            margin-inline-start: auto;
            color: var(--brand-accent);
            font-weight: 700;
        }

        select.ui-select option:hover {
            background-color: var(--bg-hover);
        }

        select.ui-select option:checked {
            background-color: var(--brand-accent-soft);
            color: var(--brand-navy);
            font-weight: 600;
        }

        @media (prefers-reduced-motion: reduce) {
            select.ui-select::picker(select),
            select.ui-select::picker-icon {
                transition: none !important;
            }
        }
    }

    /* Progressive fallback select wrapper (for browsers without appearance: base-select) */
    .ui-select-fallback {
        position: relative;
        width: 100%;
    }

    .ui-select-trigger {
        width: 100%;
        min-block-size: 44px;
        padding: 0.625rem 0.875rem;
        border: 1px solid var(--border-control);
        border-radius: var(--radius-md);
        background-color: var(--bg-surface);
        color: var(--ink-primary);
        font-size: max(1rem, 0.9375rem);
        line-height: 1.4;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.625rem;
        cursor: pointer;
        text-align: left;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ui-select-trigger:hover {
        border-color: var(--brand-navy);
    }

    .ui-select-trigger[aria-expanded="true"] {
        border-color: var(--brand-accent);
        box-shadow: 0 0 0 3px rgba(1, 125, 199, 0.14);
    }

    .ui-select-fallback.is-invalid .ui-select-trigger {
        border-color: var(--status-danger-ink);
        box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.12);
    }

    .ui-select-trigger-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .ui-select-trigger-text.is-placeholder {
        color: var(--ink-muted);
    }

    .ui-select-chevron {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        color: var(--ink-secondary);
        transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .ui-select-trigger[aria-expanded="true"] .ui-select-chevron {
        transform: rotate(180deg);
    }

    .ui-select-menu {
        position: absolute;
        inset-inline: 0;
        inset-block-start: calc(100% + 6px);
        z-index: 80;
        background-color: var(--bg-surface);
        border: 1px solid var(--border-strong);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-md);
        padding: 0.375rem;
        max-block-size: 260px;
        overflow-y: auto;
        display: none;
    }

    .ui-select-menu.open-up {
        inset-block-start: auto;
        inset-block-end: calc(100% + 6px);
    }

    .ui-select-menu.is-open {
        display: block;
    }

    .ui-select-option {
        width: 100%;
        border: none;
        background: transparent;
        padding: 0.5625rem 0.75rem;
        border-radius: var(--radius-sm);
        font-size: 0.875rem;
        color: var(--ink-primary);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        text-align: left;
        cursor: pointer;
        transition: background-color 0.12s ease;
    }

    .ui-select-option:hover,
    .ui-select-option.is-active {
        background-color: var(--bg-hover);
    }

    .ui-select-option[aria-selected="true"] {
        background-color: var(--brand-accent-soft);
        color: var(--brand-navy);
        font-weight: 600;
    }

    .ui-select-check {
        width: 15px;
        height: 15px;
        color: var(--brand-accent);
        flex-shrink: 0;
        opacity: 0;
    }

    .ui-select-option[aria-selected="true"] .ui-select-check {
        opacity: 1;
    }

    /* Modern Drag-and-Drop File Dropzone */
    .ui-dropzone {
        position: relative;
        border: 1.5px dashed var(--border-strong);
        border-radius: var(--radius-md);
        background-color: var(--bg-subtle);
        padding: 1rem;
        transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
    }

    .ui-dropzone:hover,
    .ui-dropzone.is-dragover {
        border-color: var(--brand-accent);
        background-color: var(--brand-accent-soft);
    }

    .ui-dropzone:has(input:focus-visible) {
        outline: 2px solid var(--brand-accent);
        outline-offset: 2px;
    }

    .ui-dropzone-input {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
        z-index: 2;
    }

    .ui-dropzone-empty {
        display: flex;
        align-items: center;
        gap: 0.875rem;
        pointer-events: none;
    }

    .ui-dropzone-icon {
        width: 38px;
        height: 38px;
        border-radius: var(--radius-sm);
        background-color: var(--bg-surface);
        border: 1px solid var(--border-hairline);
        color: var(--brand-navy);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ui-dropzone-copy {
        min-inline-size: 0;
    }

    .ui-dropzone-title {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--ink-primary);
    }

    .ui-dropzone-title span {
        color: var(--brand-accent);
    }

    .ui-dropzone-meta {
        font-size: 0.75rem;
        color: var(--ink-muted);
        margin-top: 0.125rem;
    }

    .ui-dropzone-selected {
        position: relative;
        z-index: 3;
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        background-color: var(--bg-surface);
        border: 1px solid var(--border-hairline);
        border-radius: var(--radius-sm);
        padding: 0.625rem 0.75rem;
    }

    .ui-dropzone.has-file .ui-dropzone-empty {
        display: none;
    }

    .ui-dropzone.has-file .ui-dropzone-selected {
        display: flex;
    }

    .ui-dropzone.has-file {
        border-style: solid;
        border-color: var(--border-strong);
        background-color: var(--bg-surface);
        padding: 0.5rem;
    }

    .ui-dropzone-file {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        min-inline-size: 0;
    }

    .ui-dropzone-thumb {
        width: 36px;
        height: 36px;
        border-radius: var(--radius-sm);
        object-fit: cover;
        border: 1px solid var(--border-hairline);
        flex-shrink: 0;
        display: none;
    }

    .ui-dropzone-badge {
        min-width: 36px;
        height: 36px;
        padding: 0 0.375rem;
        border-radius: var(--radius-sm);
        background-color: var(--brand-accent-soft);
        color: var(--brand-navy);
        font-family: var(--font-mono);
        font-size: 0.6875rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ui-dropzone-file-meta {
        min-inline-size: 0;
    }

    .ui-dropzone-filename {
        font-size: 0.8125rem;
        font-weight: 600;
        color: var(--ink-primary);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 26ch;
    }

    .ui-dropzone-filesize {
        font-family: var(--font-mono);
        font-size: 0.75rem;
        color: var(--ink-muted);
    }

    .ui-dropzone-actions {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        flex-shrink: 0;
    }

    .ui-dropzone-error {
        display: none;
        margin-top: 0.375rem;
        font-size: 0.75rem;
        color: var(--status-danger-ink);
    }

    .ui-dropzone-error.is-visible {
        display: block;
    }

    .brand-lockup {
        display: inline-flex;
        align-items: center;
        gap: 0.625rem;
        text-decoration: none;
        color: var(--ink-primary);
    }

    .brand-lockup-mark {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        flex-shrink: 0;
        display: block;
    }

    .brand-lockup-text {
        font-size: 1.125rem;
        font-weight: 800;
        letter-spacing: -0.03em;
        line-height: 1;
        color: var(--brand-navy);
    }

    .brand-lockup-text span {
        color: var(--brand-accent);
    }

    @media (prefers-reduced-motion: reduce) {
        .btn,
        .input-control,
        select.ui-select,
        .ui-select-chevron,
        .ui-dropzone {
            transition: none;
        }
    }
</style>
