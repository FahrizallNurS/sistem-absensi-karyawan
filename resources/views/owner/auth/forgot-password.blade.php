<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f7fc">
    <title>Lupa Password | Sistem Presensi Owner</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('owner/css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('owner/css/forgot-password.css') }}">
</head>
<body class="owner-login-body">
    <main class="owner-login-shell">
        <section class="owner-login-visual" aria-label="Informasi pemulihan akun Owner">
            <a class="owner-login-brand" href="{{ route('owner.login') }}" aria-label="Kembali ke login Sistem Presensi">
                <span class="owner-login-brand-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="3.5" width="16" height="17" rx="3"></rect>
                        <path d="M8 8h8M8 12h5M8 16h3"></path>
                        <path d="M8 2v3M16 2v3"></path>
                    </svg>
                </span>
                <span class="owner-login-brand-copy">
                    <strong>Sistem Presensi</strong>
                    <small>Panel Owner</small>
                </span>
            </a>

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
                        <span><strong>Tautan memiliki batas waktu</strong><small>Gunakan tautan pemulihan segera setelah diterima.</small></span>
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
                <div class="owner-login-mobile-brand">
                    <span class="owner-login-brand-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="3.5" width="16" height="17" rx="3"></rect>
                            <path d="M8 8h8M8 12h5M8 16h3"></path>
                            <path d="M8 2v3M16 2v3"></path>
                        </svg>
                    </span>
                    <span class="owner-login-brand-copy"><strong>Sistem Presensi</strong><small>Panel Owner</small></span>
                </div>

                <div class="owner-login-heading">
                    <span class="owner-login-heading-badge">PEMULIHAN AKUN</span>
                    <h2 id="owner-forgot-title">Lupa password?</h2>
                    <p>Jangan khawatir. Masukkan email yang terhubung dengan akun Owner Anda untuk memulai pemulihan password.</p>
                </div>

                <form class="owner-login-form owner-forgot-form" id="owner-forgot-form" action="#" method="POST" novalidate>
                    @csrf
                    <div class="owner-login-field">
                        <label for="owner-forgot-email">Email terdaftar</label>
                        <div class="owner-login-input-wrap" id="owner-forgot-email-wrap">
                            <svg class="owner-login-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                                <path d="m3 7 9 6 9-6"></path>
                            </svg>
                            <input id="owner-forgot-email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="nama@perusahaan.com" maxlength="254" required aria-describedby="owner-forgot-email-error">
                        </div>
                        <small class="owner-login-field-error" id="owner-forgot-email-error" data-error-for="email"></small>
                    </div>

                    <div class="owner-login-feedback owner-forgot-feedback" id="owner-forgot-feedback" role="status" aria-live="polite" hidden></div>

                    <button type="submit" class="owner-login-submit" id="owner-forgot-submit">
                        <span>Kirim instruksi reset</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6"></path>
                        </svg>
                    </button>
                </form>

                <section class="owner-forgot-success" id="owner-forgot-success" hidden aria-labelledby="owner-forgot-success-title">
                    <div class="owner-forgot-success-icon" aria-hidden="true">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="24" cy="24" r="21"></circle>
                            <path d="m14 24 7 7 14-15"></path>
                        </svg>
                    </div>
                    <h3 id="owner-forgot-success-title">Email berhasil divalidasi</h3>
                    <p>Form pemulihan sudah tervalidasi. Pengiriman email dan tautan reset password akan aktif setelah backend diintegrasikan.</p>
                    <a class="owner-forgot-back-link" href="{{ route('owner.login') }}">Kembali ke halaman login</a>
                </section>

                <p class="owner-login-security-note owner-forgot-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3 4 6v5c0 5 3.4 8.3 8 10 4.6-1.7 8-5 8-10V6l-8-3Z"></path>
                        <path d="m9 12 2 2 4-4"></path>
                    </svg>
                    Jangan bagikan tautan pemulihan akun kepada orang lain.
                </p>

                <a class="owner-forgot-return" href="{{ route('owner.login') }}">
                    <span aria-hidden="true">←</span>
                    Kembali ke Login
                </a>
            </div>
            <footer class="owner-login-panel-footer">© {{ now('Asia/Jakarta')->year }} Sistem Presensi.</footer>
        </section>
    </main>

    <script src="{{ asset('owner/js/forgot-password.js') }}" defer></script>
</body>
</html>
