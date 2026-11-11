<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f5f7fc">
    <title>Lupa Password | Sistem Presensi Owner</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('owner/css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('owner/css/forgot-password.css') }}?v=8">
</head>
<body class="owner-login-body">
    <main class="owner-login-shell">
        <section class="owner-login-visual" aria-label="Informasi pemulihan akun Owner">

            <div class="owner-login-visual-content">
                <h1>Akses akun kembali dengan lebih <span>aman.</span></h1>
                <p>Gunakan alamat email yang terdaftar pada akun Owner untuk memulai proses pemulihan kata sandi.</p>

                <div class="owner-login-feature-list">
                    <div class="owner-login-feature">
                        <span class="owner-login-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                                <path d="m3 7 9 6 9-6"></path>
                            </svg>
                        </span>
                        <span><strong>Gunakan email terdaftar</strong><small>Pastikan alamat email masih dapat Anda akses.</small></span>
                    </div>
                    <div class="owner-login-feature">
                        <span class="owner-login-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3 4 6v5c0 5 3.4 8.3 8 10 4.6-1.7 8-5 8-10V6l-8-3Z"></path>
                                <path d="M9 12h6M12 9v6"></path>
                            </svg>
                        </span>
                        <span><strong>Proses pemulihan terarah</strong><small>Ikuti instruksi untuk membuat kata sandi baru.</small></span>
                    </div>
                    <div class="owner-login-feature">
                        <span class="owner-login-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 7v5l3 2"></path>
                            </svg>
                        </span>
                        <span><strong>Kode memiliki batas waktu</strong><small>Kode verifikasi berlaku 10 menit dan hanya dapat dipakai sekali.</small></span>
                    </div>
                </div>
            </div>

            <div class="owner-login-visual-footer">
                <span class="owner-login-footer-mark" aria-hidden="true"></span>
                <span>Keamanan akun dimulai dari proses pemulihan yang tepat.</span>
            </div>
            <span class="owner-login-orb owner-login-orb-one" aria-hidden="true"></span>
            <span class="owner-login-orb owner-login-orb-two" aria-hidden="true"></span>
            <span class="owner-login-grid-pattern" aria-hidden="true"></span>
        </section>

        <section class="owner-login-panel owner-forgot-panel">
            <div class="owner-login-panel-inner">
                <header class="owner-forgot-panel-header">
                    <div class="owner-login-mobile-brand">
                    <span class="owner-login-brand-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3.2c-4.85 0-8.8 3.94-8.8 8.8M12 6.3a5.7 5.7 0 0 0-5.7 5.7M12 9.4a2.6 2.6 0 0 0-2.6 2.6M12 3.2a8.8 8.8 0 0 1 8.8 8.8M12 6.3a5.7 5.7 0 0 1 5.7 5.7M12 9.4a2.6 2.6 0 0 1 2.6 2.6M9.4 12v2.2c0 2.2-1 4.1-2.6 5.5M12.5 12v3.1c0 2.1-.5 4.1-1.5 5.7M15.6 12v2.2c0 1.2.4 2.3 1.1 3.2"></path>
                        </svg>
                    </span>
                    <span class="owner-login-brand-copy"><strong>Presensi Pintar</strong><small>WORKFORCE SYSTEM</small></span>
                    </div>
                    <span class="owner-forgot-panel-badge">Owner Panel</span>
                </header>

                <div class="owner-login-heading">
                    <span class="owner-login-heading-badge">PEMULIHAN AKUN</span>
                    <h2 id="owner-forgot-title">Lupa password Owner?</h2>
                    <p>Jangan khawatir. Masukkan email yang terhubung dengan akun Owner Anda untuk memulai pemulihan password.</p>
                </div>

                <form class="owner-login-form owner-forgot-form" id="owner-forgot-form" method="POST"
                    data-send-url="{{ route('owner.password.send-code') }}"
                    data-reset-url="{{ route('owner.password.reset') }}" novalidate>
                    @csrf
                    <div class="owner-login-field">
                        <label for="owner-forgot-email">Email terdaftar</label>
                        <div class="owner-login-input-wrap" id="owner-forgot-email-wrap">
                            <svg class="owner-login-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                                <path d="m3 7 9 6 9-6"></path>
                            </svg>
                            <input id="owner-forgot-email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="nama@perusahaan.com" maxlength="100" required aria-describedby="owner-forgot-email-error">
                        </div>
                        <small class="owner-login-field-error" id="owner-forgot-email-error" data-error-for="email"></small>
                    </div>

                    <div id="owner-forgot-reset-fields" class="owner-forgot-reset-fields" hidden>
                        <div class="owner-login-field">
                            <label for="owner-forgot-code">Kode verifikasi</label>
                            <div class="owner-login-input-wrap">
                                <input id="owner-forgot-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" placeholder="Masukkan 6 angka" maxlength="6" pattern="[0-9]{6}">
                            </div>
                            <small class="owner-login-field-hint">Kode berlaku selama 10 menit.</small>
                        </div>
                        <div class="owner-login-field owner-forgot-password-field">
                            <label for="owner-forgot-password">Password baru <span class="owner-forgot-password-strength" id="owner-forgot-password-strength" data-level="empty">Kekuatan: <strong>Belum diisi</strong></span></label>
                            <div class="owner-login-input-wrap owner-forgot-password-input">
                                <input id="owner-forgot-password" name="password" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter" maxlength="72">
                                <button type="button" class="owner-forgot-password-toggle" data-password-toggle="owner-forgot-password" aria-label="Tampilkan password">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <small class="owner-login-field-hint">Gunakan minimal 8 karakter, terdiri dari huruf dan angka.</small>
                        </div>
                        <div class="owner-login-field owner-forgot-password-field">
                            <label for="owner-forgot-password-confirmation">Konfirmasi password baru <span class="owner-forgot-password-match" id="owner-forgot-password-match" hidden>✓ Password cocok</span></label>
                            <div class="owner-login-input-wrap owner-forgot-password-input">
                                <input id="owner-forgot-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Ulangi password baru" maxlength="72">
                                <button type="button" class="owner-forgot-password-toggle" data-password-toggle="owner-forgot-password-confirmation" aria-label="Tampilkan password">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                        <button type="button" class="owner-forgot-change-email" id="owner-forgot-change-email">Ganti email</button>
                    </div>

                    <div class="owner-login-feedback owner-forgot-feedback" id="owner-forgot-feedback" role="status" aria-live="polite" hidden></div>

                    <button type="submit" class="owner-login-submit" id="owner-forgot-submit">
                        <span id="owner-forgot-submit-label">Kirim kode verifikasi</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6"></path>
                        </svg>
                    </button>
                    <button type="button" class="owner-forgot-resend" id="owner-forgot-resend" hidden>Kirim ulang kode</button>
                </form>

                <p class="owner-login-security-note owner-forgot-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3 4 6v5c0 5 3.4 8.3 8 10 4.6-1.7 8-5 8-10V6l-8-3Z"></path>
                        <path d="m9 12 2 2 4-4"></path>
                    </svg>
                    Jangan bagikan kode verifikasi akun kepada orang lain.
                </p>

                <a class="owner-forgot-return" href="{{ route('owner.login') }}">
                    <span aria-hidden="true">←</span>
                    Kembali ke Login
                </a>
            </div>
            <footer class="owner-login-panel-footer">© {{ now('Asia/Jakarta')->year }} Sistem Presensi.</footer>
        </section>
    </main>

    <script src="{{ asset('owner/js/forgot-password.js') }}?v=5" defer></script>
</body>
</html>
