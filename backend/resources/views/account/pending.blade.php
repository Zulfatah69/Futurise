<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menunggu Persetujuan Akun — Futurise 2026</title>
    @include('partials.portal-styles')
    <style>
        .pending-page {
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
        }

        .pending-card {
            width: 100%;
            max-width: 500px;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: 2rem;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .pending-header {
            display: flex;
            align-items: flex-start;
            gap: 0.875rem;
        }

        .pending-icon {
            width: 42px;
            height: 42px;
            border-radius: var(--radius-md);
            background-color: var(--status-warn-bg);
            border: 1px solid var(--status-warn-border);
            color: var(--status-warn-ink);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .pending-title {
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .pending-desc {
            font-size: 0.875rem;
            color: var(--ink-secondary);
            margin-top: 0.375rem;
        }

        .pending-meta {
            background-color: var(--bg-subtle);
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-md);
            padding: 1rem;
            display: grid;
            gap: 0.625rem;
        }

        .pending-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            font-size: 0.8125rem;
        }

        .pending-row dt {
            color: var(--ink-muted);
            font-weight: 500;
        }

        .pending-row dd {
            color: var(--ink-primary);
            font-weight: 600;
            text-align: right;
            word-break: break-word;
        }
    </style>
</head>
<body>
    @php
        $user = auth()->user();
        $picCategories = array_merge(\App\Models\User::PIC_REGISTRATION_CATEGORIES, [
            'kampus-sekolah' => 'Koordinator Kampus / Sekolah',
            'industri-sponsor' => 'Organisasi Industri / Sponsor',
            'universitas' => 'Koordinator Kampus / PT',
            'smk' => 'Koordinator Sekolah / SMK',
            'industri' => 'Organisasi Industri / Mitra',
            'sponsor' => 'Kemitraan & Sponsor',
            'juri' => 'Dewan Juri',
        ]);
    @endphp

    <main class="pending-page">
        <section class="pending-card" aria-labelledby="pending-heading">
            @if (session('status'))
                <div class="alert alert-success" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <div class="alert-body">{{ session('status') }}</div>
                </div>
            @endif

            <div class="pending-header">
                <div class="pending-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                    </svg>
                </div>
                <div>
                    <h1 id="pending-heading" class="pending-title">Akun Sedang Diverifikasi</h1>
                    <p class="pending-desc">
                        Email Anda sudah terverifikasi. Saat ini panitia Futurise sedang meninjau kelengkapan data peran yang diajukan.
                    </p>
                </div>
            </div>

            <dl class="pending-meta">
                <div class="pending-row">
                    <dt>Nama Akun</dt>
                    <dd>{{ $user?->name ?? '-' }}</dd>
                </div>
                <div class="pending-row">
                    <dt>Email</dt>
                    <dd class="mono-num">{{ $user?->email ?? '-' }}</dd>
                </div>
                @if (! empty($user?->pic_category))
                    <div class="pending-row">
                        <dt>Kategori Diajukan</dt>
                        <dd>{{ $picCategories[$user->pic_category] ?? strtoupper($user->pic_category) }}</dd>
                    </div>
                @endif
                <div class="pending-row">
                    <dt>Status</dt>
                    <dd style="color: var(--status-warn-ink);">Menunggu persetujuan panitia</dd>
                </div>
            </dl>

            <div class="alert alert-info">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
                </svg>
                <div class="alert-body">
                    Anda dapat memeriksa kembali halaman ini secara berkala atau menghubungi panitia resmi apabila membutuhkan aktivasi segera.
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline" style="width: 100%;">
                    Keluar dari Akun
                </button>
            </form>
        </section>
    </main>
</body>
</html>
