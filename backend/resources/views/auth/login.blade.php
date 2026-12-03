<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Futurise 2026</title>
    @include('partials.portal-styles')
    <style>
        .auth-page {
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
            gap: 1.5rem;
        }

        .auth-card {
            width: 100%;
            max-width: 420px;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: 2rem;
        }

        .auth-brand {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-bottom: 1.75rem;
        }

        .auth-logo {
            height: 36px;
            width: auto;
            align-self: flex-start;
        }

        .auth-title {
            font-size: 1.375rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .auth-subtitle {
            font-size: 0.875rem;
            color: var(--ink-secondary);
            margin-top: 0.25rem;
        }

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 1.125rem;
        }

        .auth-remember {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: var(--ink-secondary);
            cursor: pointer;
            user-select: none;
        }

        .auth-remember input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--brand-navy);
            cursor: pointer;
        }

        .auth-footer {
            margin-top: 1.5rem;
            padding-top: 1.25rem;
            border-top: 1px solid var(--border-hairline);
            text-align: center;
            font-size: 0.875rem;
            color: var(--ink-secondary);
        }

        .auth-footer a {
            color: var(--brand-accent);
            font-weight: 600;
            text-decoration: none;
        }

        .auth-footer a:hover {
            text-decoration: underline;
        }

        .auth-copyright {
            font-size: 0.75rem;
            color: var(--ink-muted);
            text-align: center;
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <main class="auth-page">
        <section class="auth-card" aria-labelledby="login-heading">
            <header class="auth-brand">
                @include('partials.brand-logo')
                <div>
                    <h1 id="login-heading" class="auth-title">Masuk ke Portal Futurise</h1>
                    <p class="auth-subtitle">Akses pendaftaran karya, verifikasi peserta, dan status festival.</p>
                </div>
            </header>

            @if (session('status'))
                <div class="alert alert-success" role="status" style="margin-bottom: 1.25rem;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <div class="alert-body">{{ session('status') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error" role="alert" style="margin-bottom: 1.25rem;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <div class="alert-body">
                        <strong>Login belum berhasil</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="auth-form">
                @csrf

                <div class="form-field">
                    <label for="email" class="form-label">Alamat Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="input-control"
                        required
                        autofocus
                        autocomplete="email"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                    >
                </div>

                <div class="form-field">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <div class="password-wrap">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="input-control"
                            required
                            autocomplete="current-password"
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="password"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                        >
                            <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <label class="auth-remember">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    <span>Ingat sesi saya di perangkat ini</span>
                </label>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 0.25rem;">
                    Masuk
                </button>
            </form>

            <div class="auth-footer">
                Belum memiliki akun? <a href="{{ route('register') }}">Daftar sekarang</a>
            </div>
        </section>

        <p class="auth-copyright">&copy; {{ date('Y') }} Futurise — Future Innovation and Technology Festival</p>
    </main>

    @include('partials.portal-scripts')
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.togglePassword);
                if (!input) return;
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            });
        });
    </script>
</body>
</html>
