<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Dashboard — Futurise 2026</title>
    @include('partials.portal-styles')
    <style>
        .topbar {
            position: sticky;
            top: 0;
            z-index: 40;
            height: 62px;
            background-color: var(--bg-surface);
            border-bottom: 1px solid var(--border-hairline);
            padding: 0 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-inline-size: 0;
        }

        .topbar-logo {
            height: 30px;
            width: auto;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-inline-size: 0;
        }

        .topbar-user {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            min-inline-size: 0;
        }

        .topbar-username {
            font-weight: 600;
            color: var(--ink-primary);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 180px;
        }

        .menu-toggle {
            display: none;
            width: 38px;
            height: 38px;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-hairline);
            background-color: var(--bg-surface);
            color: var(--ink-primary);
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .dash-shell {
            display: grid;
            grid-template-columns: 248px minmax(0, 1fr);
            min-height: calc(100dvh - 62px);
        }

        .sidebar {
            background-color: var(--bg-surface);
            border-right: 1px solid var(--border-hairline);
            padding: 1.25rem 0.875rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 1.5rem;
        }

        .sidebar-label {
            font-size: 0.6875rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--ink-muted);
            padding: 0 0.75rem 0.5rem;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .nav-item {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 0.625rem;
            padding: 0.625rem 0.75rem;
            border: none;
            border-radius: var(--radius-md);
            background: transparent;
            color: var(--ink-secondary);
            font-size: 0.875rem;
            font-weight: 500;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.14s ease, color 0.14s ease;
        }

        .nav-item:hover {
            background-color: var(--bg-hover);
            color: var(--ink-primary);
        }

        .nav-item.is-active {
            background-color: var(--brand-accent-soft);
            color: var(--brand-navy);
            font-weight: 600;
        }

        .nav-item svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }

        .sidebar-foot {
            padding: 0.875rem;
            border-radius: var(--radius-md);
            background-color: var(--bg-subtle);
            border: 1px solid var(--border-hairline);
            font-size: 0.75rem;
            color: var(--ink-secondary);
        }

        .sidebar-foot strong {
            display: block;
            color: var(--ink-primary);
            font-size: 0.8125rem;
            margin-bottom: 0.125rem;
        }

        .dash-main {
            padding: 1.75rem clamp(1rem, 3vw, 2.25rem) 3rem;
            max-width: 1080px;
            width: 100%;
            margin-inline: auto;
        }

        .tab-panel[hidden] {
            display: none !important;
        }

        /* Compact Page Header (replaces double gradient banner) */
        .page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1.25rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--border-hairline);
        }

        .page-eyebrow {
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--brand-accent);
            margin-bottom: 0.25rem;
        }

        .page-title {
            font-size: clamp(1.375rem, 2.2vw, 1.625rem);
            font-weight: 700;
            line-height: 1.2;
        }

        .page-subtitle {
            font-size: 0.875rem;
            color: var(--ink-secondary);
            margin-top: 0.375rem;
            max-width: 62ch;
        }

        .quota-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            padding: 0.5rem 0.875rem;
            border-radius: var(--radius-md);
            background-color: var(--bg-surface);
            border: 1px solid var(--border-hairline);
            box-shadow: var(--shadow-sm);
        }

        .quota-label {
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--ink-muted);
        }

        .quota-value {
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--brand-navy);
        }

        /* Stat Strip */
        .stat-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.25rem;
        }

        .stat-cell {
            background-color: var(--bg-surface);
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-lg);
            padding: 1rem 1.25rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
        }

        .stat-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--ink-muted);
        }

        .stat-num {
            font-size: 1.375rem;
            font-weight: 700;
            color: var(--ink-primary);
            line-height: 1.2;
        }

        .progress-track {
            width: 100%;
            height: 5px;
            border-radius: 999px;
            background-color: var(--bg-hover);
            overflow: hidden;
            margin-top: 0.25rem;
        }

        .progress-fill {
            display: block;
            height: 100%;
            background-color: var(--brand-accent);
            border-radius: inherit;
        }

        /* Layout & Cards */
        .stack-lg {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .overview-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.25rem;
        }

        .card {
            background-color: var(--bg-surface);
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-lg);
            padding: 1.375rem 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.125rem;
        }

        .card-title {
            font-size: 1.0625rem;
            font-weight: 700;
            line-height: 1.3;
        }

        .card-desc {
            font-size: 0.8125rem;
            color: var(--ink-secondary);
            margin-top: 0.25rem;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.625rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.2;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .badge-neutral {
            background-color: var(--bg-subtle);
            border-color: var(--border-hairline);
            color: var(--ink-secondary);
        }

        .badge-info {
            background-color: var(--status-info-bg);
            border-color: var(--status-info-border);
            color: var(--status-info-ink);
        }

        .badge-success {
            background-color: var(--status-success-bg);
            border-color: var(--status-success-border);
            color: var(--status-success-ink);
        }

        .badge-warn {
            background-color: var(--status-warn-bg);
            border-color: var(--status-warn-border);
            color: var(--status-warn-ink);
        }

        .badge-danger {
            background-color: var(--status-danger-bg);
            border-color: var(--status-danger-border);
            color: var(--status-danger-ink);
        }

        /* Metadata Definition Lists */
        .meta-dl {
            display: grid;
            gap: 0.625rem;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 1rem;
            padding-bottom: 0.625rem;
            border-bottom: 1px solid var(--border-hairline);
            font-size: 0.875rem;
        }

        .meta-row:last-child {
            padding-bottom: 0;
            border-bottom: none;
        }

        .meta-row dt {
            color: var(--ink-muted);
            font-weight: 500;
            flex-shrink: 0;
        }

        .meta-row dd {
            color: var(--ink-primary);
            font-weight: 600;
            text-align: right;
            word-break: break-word;
        }

        /* Clean Dot Timeline (no border-left side-stripe slop) */
        .timeline-list {
            list-style: none;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 0.875rem;
        }

        .timeline-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }

        .timeline-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            margin-top: 0.375rem;
            background-color: var(--border-strong);
            flex-shrink: 0;
        }

        .timeline-item.is-active .timeline-dot {
            background-color: var(--brand-accent);
            box-shadow: 0 0 0 3px rgba(1, 125, 199, 0.16);
        }

        .timeline-body {
            flex: 1;
            min-inline-size: 0;
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
            font-size: 0.875rem;
        }

        .timeline-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .timeline-date {
            font-size: 0.75rem;
            color: var(--ink-muted);
        }

        .quick-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-lg);
            padding: 1.125rem 1.375rem;
            box-shadow: var(--shadow-sm);
        }

        .quick-bar strong {
            display: block;
            font-size: 0.9375rem;
            color: var(--ink-primary);
        }

        .quick-bar span {
            font-size: 0.8125rem;
            color: var(--ink-secondary);
        }

        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.625rem;
            flex-wrap: wrap;
            padding-top: 0.5rem;
        }

        .checkbox-row {
            display: flex;
            align-items: flex-start;
            gap: 0.625rem;
            font-size: 0.875rem;
            color: var(--ink-secondary);
            cursor: pointer;
        }

        .checkbox-row input[type="checkbox"] {
            width: 17px;
            height: 17px;
            margin-top: 0.125rem;
            flex-shrink: 0;
            accent-color: var(--brand-navy);
        }

        /* Autocomplete Dropdown */
        .autocomplete-wrap {
            position: relative;
        }

        .autocomplete-list {
            position: absolute;
            inset-inline: 0;
            inset-block-start: calc(100% + 4px);
            z-index: 60;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-strong);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-md);
            padding: 0.375rem;
            max-block-size: 240px;
            overflow-y: auto;
        }

        .autocomplete-list[hidden] {
            display: none;
        }

        .autocomplete-item {
            width: 100%;
            border: none;
            background: transparent;
            padding: 0.5rem 0.75rem;
            border-radius: var(--radius-sm);
            text-align: left;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
        }

        .autocomplete-item:hover,
        .autocomplete-item.is-active {
            background-color: var(--bg-hover);
        }

        .autocomplete-item strong {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--ink-primary);
        }

        .autocomplete-item span {
            font-size: 0.75rem;
            color: var(--ink-muted);
        }

        /* Works & Progressive Disclosure Drawers */
        .works-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .work-card {
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-md);
            background-color: var(--bg-subtle);
            padding: 1.125rem 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.875rem;
        }

        .work-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .work-card-info {
            min-inline-size: 0;
            flex: 1;
        }

        .work-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 0.375rem;
            margin-bottom: 0.5rem;
        }

        .work-title {
            font-size: 1.0625rem;
            font-weight: 700;
        }

        .work-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.375rem;
            font-size: 0.8125rem;
            color: var(--ink-secondary);
            margin-top: 0.25rem;
        }

        .work-desc {
            font-size: 0.875rem;
            color: var(--ink-secondary);
        }

        .work-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            flex-shrink: 0;
        }

        .work-drawers {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .sub-disclosure {
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-md);
            background-color: var(--bg-surface);
        }

        .sub-disclosure > summary {
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--ink-primary);
            cursor: pointer;
            list-style: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            user-select: none;
        }

        .summary-title {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .sub-disclosure > summary::-webkit-details-marker {
            display: none;
        }

        .sub-disclosure > summary::after {
            content: '';
            margin-inline-start: auto;
            width: 14px;
            height: 14px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%234B5268' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: center;
            transition: transform 0.18s ease;
            flex-shrink: 0;
        }

        .sub-disclosure[open] > summary {
            border-bottom: 1px solid var(--border-hairline);
        }

        .sub-disclosure[open] > summary::after {
            transform: rotate(180deg);
        }

        .sub-disclosure-body {
            padding: 1rem;
        }

        .item-list {
            list-style: none;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .item-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
            padding: 0.625rem 0.75rem;
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-sm);
            background-color: var(--bg-subtle);
            font-size: 0.875rem;
        }

        .item-sub {
            display: block;
            font-size: 0.75rem;
            color: var(--ink-muted);
            margin-top: 0.125rem;
        }

        /* Team Builder Rows */
        .team-builder-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 0.5rem;
        }

        .team-rows {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .team-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr)) auto;
            gap: 0.625rem;
            align-items: end;
            padding: 0.875rem;
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-md);
            background-color: var(--bg-subtle);
        }

        /* Showcase Cards */
        .showcase-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1rem;
        }

        .showcase-card {
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-md);
            background-color: var(--bg-subtle);
            padding: 1rem 1.125rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            align-items: flex-start;
        }

        .showcase-title {
            font-size: 0.9375rem;
            font-weight: 700;
        }

        .showcase-meta {
            font-size: 0.75rem;
            color: var(--ink-muted);
        }

        .showcase-desc {
            font-size: 0.8125rem;
            color: var(--ink-secondary);
        }

        .empty-box,
        .empty-note {
            padding: 1.5rem;
            border: 1px dashed var(--border-strong);
            border-radius: var(--radius-md);
            background-color: var(--bg-subtle);
            text-align: center;
            font-size: 0.875rem;
            color: var(--ink-secondary);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 62px 0 0 0;
            background-color: rgba(20, 23, 46, 0.35);
            z-index: 30;
        }

        @media (max-width: 960px) {
            .menu-toggle {
                display: inline-flex;
            }

            .dash-shell {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: fixed;
                inset-block: 62px 0;
                inset-inline-start: 0;
                width: 264px;
                z-index: 35;
                transform: translateX(-100%);
                transition: transform 0.2s ease;
                box-shadow: var(--shadow-md);
            }

            .sidebar.is-open {
                transform: translateX(0);
            }

            .sidebar-backdrop.is-open {
                display: block;
            }
        }

        @media (max-width: 720px) {
            .stat-strip,
            .overview-grid,
            .form-grid,
            .team-row {
                grid-template-columns: 1fr;
            }

            .topbar-username {
                display: none;
            }
        }
    </style>
</head>
<body>
    @php
        $roleLabel = 'Pengunjung';
        if ($isJuri) {
            $roleLabel = 'JURI';
        } elseif ($isPicSponsor) {
            $roleLabel = 'PIC Sponsor';
        } elseif ($isPicKampus) {
            $roleLabel = 'PIC Kampus';
        } elseif ($isTimMahasiswa) {
            $roleLabel = 'Tim Mahasiswa';
        } elseif ($isPicSekolah) {
            $roleLabel = 'PIC Sekolah';
        } elseif ($isPicIndustri) {
            $roleLabel = 'PIC Industri';
        } elseif ($isAdminRole) {
            $roleLabel = 'Panitia';
        }

        $isParticipantPortal = $isPicKampus || $isTimMahasiswa;
        $requestedTab = request()->query('tab');
        if (in_array($requestedTab, ['ringkasan', 'profil', 'karya', 'dokumen'], true)) {
            $activeTab = $requestedTab;
        } elseif ($errors->hasAny(['judul', 'kategori', 'teknologi', 'deskripsi', 'proposal', 'url_demo', 'anggota_nama'])) {
            $activeTab = 'karya';
        } elseif ($errors->hasAny(['institusi', 'jenis_peserta', 'nomor_identitas', 'no_telepon', 'nama_lengkap'])) {
            $activeTab = 'profil';
        } elseif ($errors->hasAny(['file', 'jenis'])) {
            $activeTab = 'dokumen';
        } else {
            $activeTab = 'ringkasan';
        }
    @endphp

    <header class="topbar">
        <div class="topbar-left">
            <button type="button" id="menuToggleBtn" class="menu-toggle" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="dashSidebar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
            @include('partials.brand-logo', ['href' => route('dashboard')])
        </div>

        <div class="topbar-right">
            <div class="topbar-user">
                <span class="topbar-username">{{ $user->name }}</span>
                <span class="badge badge-info">{{ $roleLabel }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm">Keluar</button>
            </form>
        </div>
    </header>

    <div id="sidebarBackdrop" class="sidebar-backdrop" aria-hidden="true"></div>

    <div class="dash-shell">
        <aside id="dashSidebar" class="sidebar" aria-label="Navigasi Dashboard">
            <div>
                <div class="sidebar-label">Menu Portal</div>
                <nav class="sidebar-nav">
                    @if ($isParticipantPortal)
                        <button type="button" class="nav-item {{ $activeTab === 'ringkasan' ? 'is-active' : '' }}" data-tab-target="ringkasan" @if ($activeTab === 'ringkasan') aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                            </svg>
                            <span>Ringkasan</span>
                        </button>

                        <button type="button" class="nav-item {{ $activeTab === 'profil' ? 'is-active' : '' }}" data-tab-target="profil" @if ($activeTab === 'profil') aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                            </svg>
                            <span>{{ $isPicKampus ? 'Profil Kampus' : 'Profil Peserta' }}</span>
                        </button>

                        <button type="button" class="nav-item {{ $activeTab === 'karya' ? 'is-active' : '' }}" data-tab-target="karya" @if ($activeTab === 'karya') aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                            </svg>
                            <span>Karya &amp; Submisi</span>
                        </button>

                        <button type="button" class="nav-item {{ $activeTab === 'dokumen' ? 'is-active' : '' }}" data-tab-target="dokumen" @if ($activeTab === 'dokumen') aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            <span>Dokumen &amp; Lampiran</span>
                        </button>
                    @else
                        <span class="nav-item is-active" aria-current="page">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                            </svg>
                            <span>Ringkasan Portal</span>
                        </span>
                    @endif

                    @if ($isAdminRole)
                        <a href="{{ url('/admin') }}" class="nav-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            </svg>
                            <span>Panel Admin Filament</span>
                        </a>
                    @endif
                </nav>
            </div>

            <div class="sidebar-foot">
                <strong>{{ $activeFestival?->nama ?? 'Futurise 2026' }}</strong>
                <span>{{ $activeFestival ? 'Festival Aktif' : 'Menunggu jadwal aktif' }}</span>
            </div>
        </aside>

        <main class="dash-main">
            @if (session('status'))
                <div class="alert alert-success" role="status" style="margin-bottom: 1.25rem;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <div class="alert-body">{{ session('status') }}</div>
                </div>
            @endif

            @if (session('info'))
                <div class="alert alert-info" role="status" style="margin-bottom: 1.25rem;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
                    </svg>
                    <div class="alert-body">{{ session('info') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-error" role="alert" style="margin-bottom: 1.25rem;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <div class="alert-body">{{ session('error') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error" role="alert" style="margin-bottom: 1.25rem;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <div class="alert-body">
                        <strong>Periksa kembali pengisian formulir:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if ($isParticipantPortal)
                @include('dashboard.partials.role-participant')
            @else
                @include('dashboard.partials.role-other-portals')
            @endif
        </main>
    </div>

    @include('partials.portal-scripts')
    <script>
        (function () {
            // 1. Mobile Sidebar Drawer
            const menuBtn = document.getElementById('menuToggleBtn');
            const sidebar = document.getElementById('dashSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');

            function setSidebarOpen(open) {
                if (!sidebar || !backdrop || !menuBtn) return;
                sidebar.classList.toggle('is-open', open);
                backdrop.classList.toggle('is-open', open);
                menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            menuBtn?.addEventListener('click', () => {
                setSidebarOpen(!sidebar.classList.contains('is-open'));
            });
            backdrop?.addEventListener('click', () => setSidebarOpen(false));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') setSidebarOpen(false);
            });

            // 2. Dashboard Tab Switching
            const tabButtons = document.querySelectorAll('[data-tab-target]');
            const tabPanels = document.querySelectorAll('[data-tab-panel]');

            function activateTab(tabName) {
                if (!tabPanels.length) return;
                tabPanels.forEach((panel) => {
                    panel.hidden = panel.dataset.tabPanel !== tabName;
                });
                tabButtons.forEach((btn) => {
                    const active = btn.dataset.tabTarget === tabName;
                    btn.classList.toggle('is-active', active);
                    if (active) {
                        btn.setAttribute('aria-current', 'page');
                    } else {
                        btn.removeAttribute('aria-current');
                    }
                });

                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tabName);
                    window.history.replaceState({}, '', url);
                } catch {}

                setSidebarOpen(false);
            }

            tabButtons.forEach((btn) => {
                btn.addEventListener('click', () => activateTab(btn.dataset.tabTarget));
            });

            document.querySelectorAll('[data-switch-tab]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    activateTab(btn.dataset.switchTab);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            });

            // 3. Dynamic Identity Label/Hint/InputMode + Institution Category Sync
            const identityRules = {
                mahasiswa: {
                    label: 'NIM / NPM',
                    hint: 'Masukkan Nomor Induk Mahasiswa resmi dari perguruan tinggi.',
                    inputMode: 'text',
                    instCategory: 'perguruan_tinggi',
                },
                pic: {
                    label: 'NIDN / NIP / ID PIC',
                    hint: 'Masukkan nomor identitas koordinator resmi perguruan tinggi.',
                    inputMode: 'text',
                    instCategory: 'perguruan_tinggi',
                },
                siswa: {
                    label: 'NISN',
                    hint: '10 digit Nomor Induk Siswa Nasional.',
                    inputMode: 'numeric',
                    instCategory: 'smk',
                },
                siswa_smk: {
                    label: 'NISN',
                    hint: '10 digit Nomor Induk Siswa Nasional.',
                    inputMode: 'numeric',
                    instCategory: 'smk',
                },
                umum: {
                    label: 'NIK',
                    hint: '16 digit Nomor Induk Kependudukan sesuai KTP.',
                    inputMode: 'numeric',
                    instCategory: '',
                },
            };

            document.querySelectorAll('[data-identity-form]').forEach((formEl) => {
                const selectEl = formEl.querySelector('[data-jenis-select]');
                const labelEl = formEl.querySelector('[data-identity-label]');
                const hintEl = formEl.querySelector('[data-identity-hint]');
                const inputEl = formEl.querySelector('[data-identity-input]');
                const instEl = formEl.querySelector('[data-inst-autocomplete]');

                function syncRules() {
                    if (!selectEl) return;
                    const rule = identityRules[selectEl.value] || identityRules.mahasiswa;
                    if (labelEl) {
                        labelEl.innerHTML = `${rule.label} <span class="req" aria-hidden="true">*</span>`;
                    }
                    if (hintEl) {
                        hintEl.textContent = rule.hint;
                    }
                    if (inputEl) {
                        inputEl.setAttribute('inputmode', rule.inputMode);
                    }
                    if (instEl) {
                        instEl.dataset.instKategori = rule.instCategory;
                    }
                }

                selectEl?.addEventListener('change', syncRules);
                syncRules();
            });

            // 4. Institution Autocomplete with AbortController & Keyboard Navigation
            const searchEndpoint = @json(route('institusi.search'));

            document.querySelectorAll('[data-inst-autocomplete]').forEach((inputEl) => {
                const wrap = inputEl.closest('.autocomplete-wrap');
                const listEl = wrap?.querySelector('.autocomplete-list');
                if (!wrap || !listEl) return;

                let timerId = null;
                let controller = null;
                let activeIndex = -1;

                function closeList() {
                    listEl.hidden = true;
                    listEl.innerHTML = '';
                    activeIndex = -1;
                }

                function setActive(nextIndex) {
                    const items = Array.from(listEl.querySelectorAll('.autocomplete-item'));
                    if (!items.length) return;
                    activeIndex = (nextIndex + items.length) % items.length;
                    items.forEach((item, idx) => item.classList.toggle('is-active', idx === activeIndex));
                    items[activeIndex].scrollIntoView({ block: 'nearest' });
                }

                function renderItems(rows) {
                    listEl.innerHTML = '';
                    activeIndex = -1;
                    if (!Array.isArray(rows) || rows.length === 0) {
                        closeList();
                        return;
                    }

                    rows.slice(0, 8).forEach((row) => {
                        const name = typeof row === 'string' ? row : row.nama;
                        const locParts = typeof row === 'string'
                            ? []
                            : [row.kab_kota, row.provinsi].filter(Boolean);

                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'autocomplete-item';
                        btn.setAttribute('role', 'option');

                        const title = document.createElement('strong');
                        title.textContent = name;
                        btn.appendChild(title);

                        if (locParts.length) {
                            const sub = document.createElement('span');
                            sub.textContent = locParts.join(', ');
                            btn.appendChild(sub);
                        }

                        btn.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            inputEl.value = name;
                            closeList();
                        });

                        listEl.appendChild(btn);
                    });

                    listEl.hidden = false;
                }

                async function queryInstitutions(q) {
                    if (controller) controller.abort();
                    controller = new AbortController();

                    const params = new URLSearchParams({ q });
                    const kategori = inputEl.dataset.instKategori || '';
                    if (kategori) params.set('kategori', kategori);

                    try {
                        const res = await fetch(`${searchEndpoint}?${params.toString()}`, {
                            headers: { 'Accept': 'application/json' },
                            signal: controller.signal,
                        });
                        if (!res.ok) return;
                        const payload = await res.json();
                        renderItems(payload?.data || payload || []);
                    } catch (err) {
                        if (err.name !== 'AbortError') closeList();
                    }
                }

                inputEl.addEventListener('input', () => {
                    const q = inputEl.value.trim();
                    clearTimeout(timerId);
                    if (q.length < 2) {
                        closeList();
                        return;
                    }
                    timerId = setTimeout(() => queryInstitutions(q), 180);
                });

                inputEl.addEventListener('keydown', (e) => {
                    if (listEl.hidden) return;
                    const items = Array.from(listEl.querySelectorAll('.autocomplete-item'));
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        setActive(activeIndex + 1);
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        setActive(activeIndex - 1);
                    } else if (e.key === 'Enter' && activeIndex >= 0 && items[activeIndex]) {
                        e.preventDefault();
                        const selected = items[activeIndex].querySelector('strong')?.textContent;
                        if (selected) inputEl.value = selected;
                        closeList();
                    } else if (e.key === 'Escape') {
                        closeList();
                    }
                });

                inputEl.addEventListener('blur', () => {
                    setTimeout(closeList, 120);
                });
            });

            // 5. Quick Upload Target Work Switcher
            const quickForm = document.getElementById('quickUploadForm');
            const quickSelect = document.querySelector('[data-work-upload-target]');
            if (quickForm && quickSelect) {
                quickSelect.addEventListener('change', () => {
                    if (quickSelect.value) quickForm.action = quickSelect.value;
                });
            }

            // 6. Dynamic Team Member Row Builder (zero placeholders)
            const addRowBtn = document.getElementById('addTeamMemberRowBtn');
            const rowsContainer = document.getElementById('teamMembersContainer');
            let memberRowSeq = 0;

            if (addRowBtn && rowsContainer) {
                addRowBtn.addEventListener('click', () => {
                    memberRowSeq += 1;
                    const row = document.createElement('div');
                    row.className = 'team-row';

                    row.innerHTML = `
                        <div class="form-field">
                            <label for="newMemberNama-${memberRowSeq}" class="form-label">Nama Anggota <span class="req" aria-hidden="true">*</span></label>
                            <input id="newMemberNama-${memberRowSeq}" type="text" name="anggota_nama[]" class="input-control" required>
                        </div>
                        <div class="form-field">
                            <label for="newMemberPeran-${memberRowSeq}" class="form-label">Peran <span class="req" aria-hidden="true">*</span></label>
                            <input id="newMemberPeran-${memberRowSeq}" type="text" name="anggota_peran[]" class="input-control" required>
                        </div>
                        <div class="form-field">
                            <label for="newMemberEmail-${memberRowSeq}" class="form-label">Email Anggota</label>
                            <input id="newMemberEmail-${memberRowSeq}" type="email" name="anggota_email[]" class="input-control" autocorrect="off" autocapitalize="none" spellcheck="false">
                        </div>
                        <button type="button" class="btn btn-ghost btn-sm" data-remove-row>Hapus</button>
                    `;

                    row.querySelector('[data-remove-row]')?.addEventListener('click', () => row.remove());
                    rowsContainer.appendChild(row);
                    row.querySelector('input')?.focus();
                });
            }
        })();
    </script>
</body>
</html>
