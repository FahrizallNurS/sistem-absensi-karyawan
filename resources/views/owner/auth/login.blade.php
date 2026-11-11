<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f7fc">
    <title>Masuk | Sistem Presensi Owner</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('owner/css/login.css') }}">
</head>
<body class="owner-login-body">
    <main class="owner-login-shell">
        <section class="owner-login-visual" aria-label="Informasi Sistem Presensi">
            <a class="owner-login-brand" href="{{ url('/') }}" aria-label="Sistem Presensi">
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
                <h1>Kelola operasional dengan lebih <span>terarah.</span></h1>
                <p>Masuk ke panel Owner untuk memantau presensi, mengelola karyawan, dan memastikan aktivitas operasional berjalan dengan baik.</p>

                <div class="owner-login-feature-list">
                    <div class="owner-login-feature">
                        <span class="owner-login-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 3v18h18"></path><path d="m19 9-5 5-4-4-4 4"></path>
                            </svg>
                        </span>
                        <span><strong>Pemantauan terpusat</strong><small>Ringkasan presensi dan aktivitas karyawan.</small></span>
                    </div>
                    <div class="owner-login-feature">
                        <span class="owner-login-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M19 8v6M16 11h6"></path>
                            </svg>
                        </span>
                        <span><strong>Pengelolaan karyawan</strong><small>Data karyawan dan akun administrator.</small></span>
                    </div>
                    <div class="owner-login-feature">
                        <span class="owner-login-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3 4 6v5c0 5 3.4 8.3 8 10 4.6-1.7 8-5 8-10V6l-8-3Z"></path><path d="m9 12 2 2 4-4"></path>
                            </svg>
                        </span>
                        <span><strong>Kontrol akses</strong><small>Kelola informasi dan pengajuan secara terstruktur.</small></span>
                    </div>
                </div>
            </div>

            <div class="owner-login-visual-footer">
                <span class="owner-login-footer-mark" aria-hidden="true"></span>
                <span>Lingkungan kerja yang tertata dimulai dari informasi yang tepat.</span>
            </div>
            <span class="owner-login-orb owner-login-orb-one" aria-hidden="true"></span>
            <span class="owner-login-orb owner-login-orb-two" aria-hidden="true"></span>
            <span class="owner-login-grid-pattern" aria-hidden="true"></span>
        </section>

        <section class="owner-login-panel">
            <div class="owner-login-panel-inner">
                <div class="owner-login-mobile-brand">
                    <span class="owner-login-brand-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="3.5" width="16" height="17" rx="3"></rect><path d="M8 8h8M8 12h5M8 16h3"></path><path d="M8 2v3M16 2v3"></path>
                        </svg>
                    </span>
                    <span class="owner-login-brand-copy"><strong>Sistem Presensi</strong><small>Panel Owner</small></span>
                </div>

                <div class="owner-login-heading">
                    <span class="owner-login-heading-badge">SELAMAT DATANG KEMBALI</span>
                    <h2>Masuk ke akun Owner</h2>
                    <p>Masukkan email dan password untuk melanjutkan ke panel Owner.</p>
                </div>

                <form class="owner-login-form" id="owner-login-form" action="{{ route('owner.login.submit') }}" method="POST" novalidate>
                    @csrf
                    <div class="owner-login-field">
                        <label for="owner-login-email">Email</label>
                        <div class="owner-login-input-wrap">
                            <svg class="owner-login-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7 9 6 9-6"></path>
                            </svg>
                            <input id="owner-login-email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="nama@perusahaan.com" required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                        </div>
                        <small class="owner-login-field-error" data-error-for="email">{{ $errors->first('email') }}</small>
                    </div>

                    <div class="owner-login-field">
                        <div class="owner-login-label-row">
                            <label for="owner-login-password">Password</label>
                        </div>
                        <div class="owner-login-input-wrap">
                            <svg class="owner-login-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path><path d="M12 14v3"></path>
                            </svg>
                            <input id="owner-login-password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan password" required>
                            <button type="button" class="owner-login-password-toggle" id="owner-login-password-toggle" aria-label="Tampilkan password" aria-pressed="false">
                                <svg class="owner-login-eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <small class="owner-login-field-error" data-error-for="password">{{ $errors->first('password') }}</small>
                    </div>

                    <div class="owner-login-options">
                        <label class="owner-login-remember">
                            <input type="checkbox" name="remember" id="owner-login-remember">
                            <span class="owner-login-checkbox" aria-hidden="true"></span>
                            <span>Ingat saya</span>
                        </label>
                        <a href="{{ route('owner.password.request') }}" class="owner-login-help owner-login-forgot-link">Lupa password?</a>
                    </div>

                    <div class="owner-login-feedback" id="owner-login-feedback" role="status" aria-live="polite" @if(!$errors->any()) hidden @endif>{{ $errors->first() }}</div>

                    <button type="submit" class="owner-login-submit">
                        <span>Masuk</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6"></path>
                        </svg>
                    </button>
                </form>

                <p class="owner-login-security-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3 4 6v5c0 5 3.4 8.3 8 10 4.6-1.7 8-5 8-10V6l-8-3Z"></path><path d="m9 12 2 2 4-4"></path>
                    </svg>
                    Akses halaman ini hanya untuk pengguna yang memiliki akun.
                </p>
            </div>
            <footer class="owner-login-panel-footer">© {{ now('Asia/Jakarta')->year }} Sistem Presensi.</footer>
        </section>
    </main>

    <script src="{{ asset('owner/js/login.js') }}" defer></script>
</body>
</html>
