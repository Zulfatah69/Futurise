<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Futurise 2026 — Portal Inovasi & Festival</title>
    @include('partials.portal-styles')
    <style>
        .welcome-page {
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
        }

        .welcome-card {
            width: 100%;
            max-width: 720px;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: 2.25rem;
            display: flex;
            flex-direction: column;
            gap: 1.75rem;
        }

        .welcome-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .welcome-logo {
            height: 36px;
            width: auto;
        }

        .welcome-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            background-color: var(--brand-accent-soft);
            color: var(--brand-navy);
        }

        .welcome-title {
            font-size: 1.75rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .welcome-desc {
            font-size: 0.9375rem;
            color: var(--ink-secondary);
            margin-top: 0.5rem;
        }

        .welcome-pillars {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.875rem;
        }

        .welcome-pillar {
            padding: 1rem;
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-md);
            background-color: var(--bg-subtle);
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
        }

        .welcome-pillar h2 {
            font-size: 0.875rem;
            font-weight: 600;
        }

        .welcome-pillar p {
            font-size: 0.8125rem;
            color: var(--ink-secondary);
        }

        .welcome-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
    </style>
</head>
<body>
    <main class="welcome-page">
        <section class="welcome-card" aria-labelledby="welcome-heading">
            <div class="welcome-top">
                @include('partials.brand-logo')
                <span class="welcome-badge">Portal Festival & Kurasi</span>
            </div>

            <div>
                <h1 id="welcome-heading" class="welcome-title">Future Innovation and Technology Festival</h1>
                <p class="welcome-desc">
                    Platform terpusat untuk pendaftaran karya mahasiswa, pengelolaan koordinasi kampus, dan kolaborasi mitra Futurise 2026.
                </p>
            </div>

            <div class="welcome-pillars">
                <article class="welcome-pillar">
                    <h2>Kompetisi & Kurasi</h2>
                    <p>Pengajuan karya inovasi lengkap dengan proposal dan penilaian juri.</p>
                </article>
                <article class="welcome-pillar">
                    <h2>Koordinasi Kampus</h2>
                    <p>Pantau kuota, verifikasi tim mahasiswa, dan kelola keikutsertaan.</p>
                </article>
                <article class="welcome-pillar">
                    <h2>Kolaborasi Mitra</h2>
                    <p>Ruang akses terstruktur bagi sekolah, industri, dan sponsor resmi.</p>
                </article>
            </div>

            <div class="welcome-actions">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg">Buka Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary btn-lg">Masuk ke Portal</a>
                    <a href="{{ route('register') }}" class="btn btn-outline btn-lg">Daftar Akun Baru</a>
                @endauth
            </div>
        </section>
    </main>
</body>
</html>
