<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — Futurise 2026</title>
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
            max-width: 460px;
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
            gap: 1rem;
        }

        .account-fieldset {
            border: 0;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .account-fieldset > legend {
            padding: 0;
            margin-block-end: 0.125rem;
        }

        .account-radio-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.625rem;
        }

        .radio-card {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            min-block-size: 48px;
            padding: 0.6875rem 0.75rem;
            border: 1px solid var(--border-control);
            border-radius: var(--radius-md);
            background-color: var(--bg-surface);
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .radio-card:hover {
            border-color: var(--brand-navy);
        }

        .radio-card:has(input:checked) {
            border-color: var(--brand-accent);
            background-color: var(--brand-accent-soft);
            box-shadow: 0 0 0 2px rgba(1, 125, 199, 0.12);
        }

        .radio-card input[type="radio"] {
            margin-block-start: 0.1875rem;
            inline-size: 16px;
            block-size: 16px;
            accent-color: var(--brand-navy);
            flex-shrink: 0;
        }

        .radio-card-label {
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
            cursor: pointer;
            min-inline-size: 0;
        }

        .radio-card-title {
            font-size: 0.8125rem;
            font-weight: 700;
            color: var(--ink-primary);
            line-height: 1.3;
        }

        .radio-card-desc {
            font-size: 0.72rem;
            color: var(--ink-secondary);
            line-height: 1.35;
        }

        .field-error-msg {
            display: none;
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--status-danger-ink);
        }

        :is(select.ui-select:user-invalid, select.ui-select.user-invalid-fallback) ~ .field-error-msg,
        .is-field-invalid .field-error-msg {
            display: block;
        }

        @media (max-width: 480px) {
            .account-radio-grid {
                grid-template-columns: 1fr;
            }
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
        <section class="auth-card" aria-labelledby="register-heading">
            <header class="auth-brand">
                @include('partials.brand-logo')
                <div>
                    <h1 id="register-heading" class="auth-title">Buat Akun Futurise</h1>
                    <p class="auth-subtitle">Daftarkan akun untuk mengikuti rangkaian festival dan pameran karya.</p>
                </div>
            </header>

            @if ($errors->any())
                <div class="alert alert-error" role="alert" style="margin-bottom: 1.25rem;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <div class="alert-body">
                        <strong>Pendaftaran belum berhasil</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @php
                $selectedAccountType = old('account_type', request()->query('type') === 'pic' ? 'pic' : 'public');
                $selectedPicCategory = old('pic_category', '');
            @endphp

            <form method="POST" action="{{ route('register') }}" class="auth-form" aria-labelledby="register-heading">
                @csrf

                <fieldset class="account-fieldset">
                    <legend class="form-label">Jenis Pendaftaran Akun <span class="req" aria-hidden="true">*</span></legend>
                    <div class="account-radio-grid">
                        <div class="radio-card">
                            <input
                                id="account_type_public"
                                type="radio"
                                name="account_type"
                                value="public"
                                @checked($selectedAccountType !== 'pic')
                                data-account-type-radio
                            >
                            <label for="account_type_public" class="radio-card-label">
                                <span class="radio-card-title">Peserta / Pengunjung</span>
                                <span class="radio-card-desc">Tim mahasiswa, siswa, umum, atau pengunjung pameran.</span>
                            </label>
                        </div>

                        <div class="radio-card">
                            <input
                                id="account_type_pic"
                                type="radio"
                                name="account_type"
                                value="pic"
                                aria-controls="picCategoryGroup"
                                aria-expanded="{{ $selectedAccountType === 'pic' ? 'true' : 'false' }}"
                                @checked($selectedAccountType === 'pic')
                                data-account-type-radio
                            >
                            <label for="account_type_pic" class="radio-card-label">
                                <span class="radio-card-title">PIC Institusi / Mitra</span>
                                <span class="radio-card-desc">Koordinator kampus, sekolah, industri, atau sponsor.</span>
                            </label>
                        </div>
                    </div>
                </fieldset>

                <div id="picCategoryGroup" class="form-field" @if ($selectedAccountType !== 'pic') hidden @endif>
                    <label for="pic_category" class="form-label">Peran PIC Institusi <span class="req" aria-hidden="true">*</span></label>
                    <span id="pic-category-hint" class="field-hint">Akun PIC memerlukan persetujuan panitia setelah verifikasi OTP email.</span>
                    <select
                        id="pic_category"
                        name="pic_category"
                        class="ui-select"
                        aria-describedby="pic-category-hint"
                        data-error="pic-category-error"
                        @if ($selectedAccountType === 'pic') required @else disabled @endif
                    >
                        <button type="button"><selectedcontent></selectedcontent></button>
                        <option value="" disabled @selected($selectedPicCategory === '')>Pilih peran PIC institusi</option>
                        @foreach (\App\Models\User::PIC_REGISTRATION_CATEGORIES as $code => $label)
                            <option value="{{ $code }}" @selected($selectedPicCategory === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div id="pic-category-error" class="field-error-msg">Silakan pilih peran PIC institusi terlebih dahulu.</div>
                </div>

                <div class="form-field">
                    <label for="name" class="form-label">Nama Lengkap <span class="req" aria-hidden="true">*</span></label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        class="input-control"
                        required
                        autofocus
                        autocomplete="name"
                        enterkeyhint="next"
                    >
                </div>

                <div class="form-field">
                    <label for="email" class="form-label">Alamat Email <span class="req" aria-hidden="true">*</span></label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="input-control"
                        required
                        autocomplete="username"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="next"
                    >
                </div>

                <div class="form-field">
                    <label for="phone" class="form-label">Nomor Telepon / WhatsApp <span class="req" aria-hidden="true">*</span></label>
                    <span id="phone-hint" class="field-hint">Digunakan untuk koordinasi informasi festival dan OTP.</span>
                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        value="{{ old('phone') }}"
                        class="input-control"
                        aria-describedby="phone-hint"
                        required
                        autocomplete="tel"
                        inputmode="tel"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="next"
                    >
                </div>

                <div class="form-field">
                    <label for="password" class="form-label">Kata Sandi <span class="req" aria-hidden="true">*</span></label>
                    <span id="password-hint" class="field-hint">Minimal 8 karakter.</span>
                    <div class="password-wrap">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="input-control"
                            aria-describedby="password-hint"
                            minlength="8"
                            required
                            autocomplete="new-password"
                            enterkeyhint="next"
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="password"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-field">
                    <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi <span class="req" aria-hidden="true">*</span></label>
                    <div class="password-wrap">
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            class="input-control"
                            minlength="8"
                            required
                            autocomplete="new-password"
                            enterkeyhint="done"
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="password_confirmation"
                            aria-label="Tampilkan konfirmasi kata sandi"
                            aria-pressed="false"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 0.25rem;">
                    Buat Akun
                </button>
            </form>

            <div class="auth-footer">
                Sudah memiliki akun? <a href="{{ route('login') }}">Masuk di sini</a>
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

        const accountRadios = document.querySelectorAll('[data-account-type-radio]');
        const picRadio = document.getElementById('account_type_pic');
        const picGroup = document.getElementById('picCategoryGroup');
        const picSelect = document.getElementById('pic_category');

        const linkSelectError = (el, shown) => {
            const errorId = el?.dataset?.error;
            if (!errorId) return;
            const ids = (el.getAttribute('aria-describedby') || '')
                .split(/\s+/)
                .filter((id) => id && id !== errorId);
            if (shown) ids.push(errorId);
            if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
            else el.removeAttribute('aria-describedby');
        };

        const syncPicCategoryVisibility = () => {
            if (!picGroup || !picSelect) return;
            const isPic = Boolean(picRadio && picRadio.checked);
            picGroup.hidden = !isPic;
            picSelect.disabled = !isPic;
            picSelect.required = isPic;
            if (picRadio) {
                picRadio.setAttribute('aria-expanded', isPic ? 'true' : 'false');
            }
            if (!isPic) {
                picSelect.setAttribute('aria-invalid', 'false');
                picSelect.classList.remove('user-invalid-fallback');
                picGroup.classList.remove('is-field-invalid');
                linkSelectError(picSelect, false);
            }
        };

        if (picSelect) {
            picSelect.setAttribute('aria-invalid', 'false');
            const syncPicValidation = () => {
                if (picSelect.disabled) return;
                const invalid = !picSelect.validity.valid;
                picSelect.setAttribute('aria-invalid', invalid ? 'true' : 'false');
                picSelect.classList.toggle('user-invalid-fallback', invalid);
                picGroup?.classList.toggle('is-field-invalid', invalid);
                linkSelectError(picSelect, invalid);
            };
            picSelect.addEventListener('invalid', syncPicValidation);
            picSelect.addEventListener('change', syncPicValidation);
            picSelect.addEventListener('blur', () => {
                if (picSelect.matches(':user-invalid')) syncPicValidation();
            });
        }

        accountRadios.forEach((radio) => {
            radio.addEventListener('change', syncPicCategoryVisibility);
        });
        syncPicCategoryVisibility();
    </script>
</body>
</html>
