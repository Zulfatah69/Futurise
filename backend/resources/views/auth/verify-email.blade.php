<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email — Futurise 2026</title>
    @include('partials.portal-styles')
    <style>
        .auth-page {
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
        }

        .auth-card {
            width: 100%;
            max-width: 440px;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: 2rem;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .verify-icon {
            width: 42px;
            height: 42px;
            border-radius: var(--radius-md);
            background-color: var(--brand-accent-soft);
            color: var(--brand-navy);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .verify-title {
            font-size: 1.375rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .verify-desc {
            font-size: 0.875rem;
            color: var(--ink-secondary);
        }
    </style>
</head>
<body>
    <main class="auth-page">
        <section class="auth-card" aria-labelledby="verify-notice-heading">
            <div class="verify-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 13V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v12c0 1.1.9 2 2 2h8"/>
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                    <path d="m16 19 2 2 4-4"/>
                </svg>
            </div>

            <div>
                <h1 id="verify-notice-heading" class="verify-title">Verifikasi Email Diperlukan</h1>
                <p class="verify-desc" style="margin-top: 0.375rem;">
                    Sebelum mengakses portal festival, silakan selesaikan verifikasi email melalui kode OTP 6 digit.
                </p>
            </div>

            @if (session('status'))
                <div class="alert alert-success" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <div class="alert-body">{{ session('status') }}</div>
                </div>
            @endif

            <a href="{{ route('otp.show') }}" class="btn btn-primary btn-lg" style="width: 100%;">
                Masukkan Kode OTP
            </a>

            @auth
                <form method="POST" action="{{ route('logout') }}" style="text-align: center;">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Keluar dari akun ini</button>
                </form>
            @endauth
        </section>
    </main>
</body>
</html>
