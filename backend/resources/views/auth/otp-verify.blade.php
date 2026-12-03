<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP Email — Futurise 2026</title>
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
            max-width: 440px;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-hairline);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: 2rem;
        }

        .otp-header {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .otp-icon {
            width: 42px;
            height: 42px;
            border-radius: var(--radius-md);
            background-color: var(--brand-accent-soft);
            color: var(--brand-navy);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .otp-title {
            font-size: 1.375rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .otp-desc {
            font-size: 0.875rem;
            color: var(--ink-secondary);
        }

        .otp-email {
            display: inline-block;
            margin-top: 0.375rem;
            padding: 0.25rem 0.625rem;
            border-radius: var(--radius-sm);
            background-color: var(--bg-subtle);
            border: 1px solid var(--border-hairline);
            font-family: var(--font-mono);
            font-size: 0.8125rem;
            color: var(--brand-navy);
        }

        .otp-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 0.5rem;
            margin: 1.25rem 0 0.75rem;
        }

        .otp-digit {
            height: 52px;
            text-align: center;
            font-family: var(--font-mono);
            font-size: 1.25rem;
            font-weight: 600;
            border: 1px solid var(--border-control);
            border-radius: var(--radius-md);
            background-color: var(--bg-surface);
            color: var(--ink-primary);
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }

        .otp-digit:focus {
            outline: none;
            border-color: var(--brand-accent);
            box-shadow: 0 0 0 3px rgba(1, 125, 199, 0.14);
        }

        .otp-digit.is-filled {
            border-color: var(--brand-navy);
            background-color: var(--bg-subtle);
        }

        .otp-expiry {
            font-size: 0.75rem;
            color: var(--ink-muted);
            text-align: center;
            margin-bottom: 1.25rem;
        }

        .otp-actions {
            margin-top: 1.25rem;
            padding-top: 1.25rem;
            border-top: 1px solid var(--border-hairline);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
            text-align: center;
            font-size: 0.875rem;
            color: var(--ink-secondary);
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 1.5rem;
            }
            .otp-digit {
                height: 46px;
                font-size: 1.125rem;
            }
        }
    </style>
</head>
<body>
    <main class="auth-page">
        <section class="auth-card" aria-labelledby="otp-heading">
            <header class="otp-header">
                <div class="otp-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                    </svg>
                </div>
                <div>
                    <h1 id="otp-heading" class="otp-title">Verifikasi Email Anda</h1>
                    <p class="otp-desc">Masukkan 6 digit kode verifikasi yang dikirimkan ke:</p>
                    <span class="otp-email">{{ auth()->user()?->email }}</span>
                </div>
            </header>

            @if (session('status'))
                <div class="alert alert-success" role="status" style="margin-bottom: 1rem;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <div class="alert-body">{{ session('status') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error" role="alert" style="margin-bottom: 1rem;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <div class="alert-body">{{ $errors->first() }}</div>
                </div>
            @endif

            <form id="otpForm" method="POST" action="{{ route('otp.verify') }}">
                @csrf
                <input type="hidden" name="otp" id="otpFullInput">

                <div class="otp-grid" role="group" aria-label="6 digit kode OTP">
                    @for ($i = 0; $i < 6; $i++)
                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="1"
                            class="otp-digit"
                            id="otp-digit-{{ $i }}"
                            aria-label="Digit OTP {{ $i + 1 }}"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            @if ($i === 0) autocomplete="one-time-code" autofocus @else autocomplete="off" @endif
                        >
                    @endfor
                </div>

                <p class="otp-expiry">Kode berlaku selama 10 menit sejak dikirimkan.</p>

                <button type="submit" id="submitOtpBtn" class="btn btn-primary btn-lg" style="width: 100%;" disabled>
                    Verifikasi Sekarang
                </button>
            </form>

            <div class="otp-actions">
                <div id="cooldownWrapper" style="{{ ($cooldown ?? 0) > 0 ? '' : 'display:none;' }}">
                    Kirim ulang kode dalam <strong id="countdown" class="mono-num">{{ $cooldown ?? 0 }}</strong> detik
                </div>

                <div id="resendWrapper" style="{{ ($cooldown ?? 0) > 0 ? 'display:none;' : '' }}">
                    <form method="POST" action="{{ route('otp.resend') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">
                            Kirim Ulang Kode OTP
                        </button>
                    </form>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">
                        Keluar dan ganti akun
                    </button>
                </form>
            </div>
        </section>
    </main>

    @include('partials.portal-scripts')
    <script>
        (function () {
            const digits = Array.from({ length: 6 }, (_, idx) => document.getElementById(`otp-digit-${idx}`));
            const hiddenInput = document.getElementById('otpFullInput');
            const submitBtn = document.getElementById('submitOtpBtn');

            function syncOtp() {
                const value = digits.map((el) => el.value.trim()).join('');
                hiddenInput.value = value;
                submitBtn.disabled = value.length !== 6;
                digits.forEach((el) => el.classList.toggle('is-filled', el.value.trim().length === 1));
            }

            digits.forEach((el, idx) => {
                el.addEventListener('input', (e) => {
                    const clean = e.target.value.replace(/\D/g, '');
                    e.target.value = clean.slice(-1);
                    syncOtp();
                    if (e.target.value && idx < 5) {
                        digits[idx + 1].focus();
                    }
                });

                el.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !el.value && idx > 0) {
                        digits[idx - 1].value = '';
                        digits[idx - 1].focus();
                        syncOtp();
                    } else if (e.key === 'ArrowLeft' && idx > 0) {
                        digits[idx - 1].focus();
                    } else if (e.key === 'ArrowRight' && idx < 5) {
                        digits[idx + 1].focus();
                    }
                });

                el.addEventListener('paste', (e) => {
                    e.preventDefault();
                    const text = (e.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 6);
                    text.split('').forEach((char, offset) => {
                        if (digits[offset]) digits[offset].value = char;
                    });
                    syncOtp();
                    const focusIdx = Math.min(text.length, 5);
                    digits[focusIdx]?.focus();
                });
            });

            let remaining = {{ (int) ($cooldown ?? 0) }};
            const countdownEl = document.getElementById('countdown');
            const cooldownWrapper = document.getElementById('cooldownWrapper');
            const resendWrapper = document.getElementById('resendWrapper');

            if (remaining > 0 && countdownEl && cooldownWrapper && resendWrapper) {
                const timer = setInterval(() => {
                    remaining -= 1;
                    countdownEl.textContent = String(Math.max(0, remaining));
                    if (remaining <= 0) {
                        clearInterval(timer);
                        cooldownWrapper.style.display = 'none';
                        resendWrapper.style.display = 'block';
                    }
                }, 1000);
            }
        })();
    </script>
</body>
</html>
