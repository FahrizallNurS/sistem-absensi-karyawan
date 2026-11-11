<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <title>Password Berhasil Diubah | Presensi Pintar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('owner/css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('owner/css/forgot-password.css') }}?v=8">
</head>
<body class="owner-login-body">
    <main class="owner-login-shell">
        <section class="owner-login-panel owner-forgot-panel owner-password-success-panel">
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

                <section class="owner-password-success-card" aria-labelledby="owner-password-success-title">
                    <span class="owner-password-success-icon" aria-hidden="true">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="24" cy="24" r="21"></circle>
                            <path d="m14 24 7 7 14-15"></path>
                        </svg>
                    </span>
                    <span class="owner-login-heading-badge">PASSWORD DIPERBARUI</span>
                    <h1 id="owner-password-success-title">Password berhasil diubah</h1>
                    <p>Password akun Owner Anda sudah diperbarui. Silakan masuk kembali menggunakan password baru.</p>
                    <a class="owner-login-submit" href="{{ route('owner.login') }}">Kembali ke Login</a>
                </section>
            </div>
            <footer class="owner-login-panel-footer">© {{ now('Asia/Jakarta')->year }} Sistem Presensi.</footer>
        </section>

        <section class="owner-login-visual" aria-label="Presensi Pintar">
            <div class="owner-forgot-visual-label"><span aria-hidden="true"></span>Portal Administrasi Terpadu</div>
            <div class="owner-login-visual-content">
                <h1>Password Anda telah diperbarui dengan <span>aman.</span></h1>
                <p>Gunakan password baru untuk masuk kembali ke Panel Owner dan melanjutkan pengelolaan sistem.</p>
                <div class="owner-login-feature-list">
                    <div class="owner-login-feature">
                        <span class="owner-login-feature-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v5c0 5 3.4 8.3 8 10 4.6-1.7 8-5 8-10V6l-8-3Z"></path><path d="m9 12 2 2 4-4"></path></svg>
                        </span>
                        <span><strong>Akun terlindungi</strong><small>Password baru sudah tersimpan.</small></span>
                    </div>
                </div>
            </div>
            <div class="owner-login-visual-footer"><span class="owner-login-footer-mark" aria-hidden="true"></span><span>Presensi Pintar · Workforce System</span></div>
        </section>
    </main>
</body>
</html>
