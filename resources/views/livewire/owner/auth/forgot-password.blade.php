<main class="owner-login-shell">
    <section class="owner-login-visual" aria-label="Informasi pemulihan akun Owner">
        <div class="owner-login-visual-content">
            <h1>Akses akun kembali dengan lebih <span>aman.</span></h1>
            <p>Gunakan alamat email yang terdaftar pada akun Owner untuk memulai proses pemulihan kata sandi.</p>
            <div class="owner-login-feature-list">
                <div class="owner-login-feature"><span class="owner-login-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span><span><strong>Gunakan email terdaftar</strong><small>Pastikan alamat email masih dapat Anda akses.</small></span></div>
                <div class="owner-login-feature"><span class="owner-login-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v5c0 5 3.4 8.3 8 10 4.6-1.7 8-5 8-10V6l-8-3Z"/><path d="M9 12h6M12 9v6"/></svg></span><span><strong>Proses pemulihan terarah</strong><small>Ikuti instruksi untuk membuat kata sandi baru.</small></span></div>
                <div class="owner-login-feature"><span class="owner-login-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><span><strong>Kode memiliki batas waktu</strong><small>Kode verifikasi berlaku 10 menit dan hanya dapat dipakai sekali.</small></span></div>
            </div>
        </div>
        <div class="owner-login-visual-footer"><span class="owner-login-footer-mark" aria-hidden="true"></span><span>Keamanan akun dimulai dari proses pemulihan yang tepat.</span></div>
        <span class="owner-login-orb owner-login-orb-one" aria-hidden="true"></span><span class="owner-login-orb owner-login-orb-two" aria-hidden="true"></span><span class="owner-login-grid-pattern" aria-hidden="true"></span>
    </section>

    <section class="owner-login-panel owner-forgot-panel">
        <div class="owner-login-panel-inner">
            <header class="owner-forgot-panel-header">
                <div class="owner-login-mobile-brand"><span class="owner-login-brand-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.2c-4.85 0-8.8 3.94-8.8 8.8M12 6.3a5.7 5.7 0 0 0-5.7 5.7M12 9.4a2.6 2.6 0 0 0-2.6 2.6M12 3.2a8.8 8.8 0 0 1 8.8 8.8M12 6.3a5.7 5.7 0 0 1 5.7 5.7M12 9.4a2.6 2.6 0 0 1 2.6 2.6M9.4 12v2.2c0 2.2-1 4.1-2.6 5.5M12.5 12v3.1c0 2.1-.5 4.1-1.5 5.7M15.6 12v2.2c0 1.2.4 2.3 1.1 3.2"/></svg></span><span class="owner-login-brand-copy"><strong>Presensi Pintar</strong><small>WORKFORCE SYSTEM</small></span></div>
                <span class="owner-forgot-panel-badge">Owner Panel</span>
            </header>

            <div class="owner-login-heading">
                <span class="owner-login-heading-badge">PEMULIHAN AKUN</span>
                <h2 id="owner-forgot-title">Lupa password Owner?</h2>
                <p>Jangan khawatir. Masukkan email yang terhubung dengan akun Owner Anda untuk memulai pemulihan password.</p>
            </div>

            <form class="owner-login-form owner-forgot-form" wire:submit.prevent="{{ $codeRequested ? 'resetPassword' : 'sendCode' }}" x-data="{ showPassword: false, showConfirmation: false, strength(value) { if (!value) return 'Belum diisi'; const letter = /[A-Za-z]/.test(value), digit = /\d/.test(value), upper = /[A-Z]/.test(value), lower = /[a-z]/.test(value), symbol = /[^A-Za-z0-9]/.test(value); if (value.length < 8 || !letter || !digit) return 'Lemah'; if (value.length >= 12 && upper && lower && digit && symbol) return 'Kuat'; if (value.length >= 9 || (value.length >= 8 && upper && lower && digit && symbol)) return 'Baik'; return 'Sedang'; } }">
                <div class="owner-login-field">
                    <label for="owner-forgot-email">Email terdaftar</label>
                    <div class="owner-login-input-wrap" id="owner-forgot-email-wrap">
                        <svg class="owner-login-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input id="owner-forgot-email" wire:model="email" type="email" autocomplete="email" inputmode="email" placeholder="nama@perusahaan.com" maxlength="100" required @readonly($codeRequested) aria-describedby="owner-forgot-email-error">
                    </div>
                    @error('email')<small class="owner-login-field-error">{{ $message }}</small>@enderror
                </div>

                @if ($codeRequested)
                    <div class="owner-forgot-reset-fields">
                        <div class="owner-login-field">
                            <label for="owner-forgot-code">Kode verifikasi</label>
                            <div class="owner-login-input-wrap"><input id="owner-forgot-code" wire:model="code" type="text" inputmode="numeric" autocomplete="one-time-code" placeholder="Masukkan 6 angka" maxlength="6"></div>
                            <small class="owner-login-field-hint">Kode berlaku selama 10 menit.</small>
                            @error('code')<small class="owner-login-field-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="owner-login-field owner-forgot-password-field">
                            <label for="owner-forgot-password"><span>Password baru</span><span class="owner-forgot-password-strength">Kekuatan: <strong x-text="strength($wire.password)" :class="strength($wire.password) === 'Lemah' ? 'text-[#d12d36]' : (strength($wire.password) === 'Sedang' ? 'text-[#bd7800]' : (strength($wire.password) === 'Baik' ? 'text-[#087b42]' : (strength($wire.password) === 'Kuat' ? 'text-[#075e36]' : 'text-[#778296]')))" class="font-semibold"></strong></span></label>
                            <div class="owner-login-input-wrap owner-forgot-password-input">
                                <input id="owner-forgot-password" wire:model="password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Minimal 8 karakter" maxlength="72">
                                <button type="button" class="owner-forgot-password-toggle" @click="showPassword = !showPassword" :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"><svg x-show="!showPassword" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg x-show="showPassword" x-cloak viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.9M6.2 6.3C3.5 8.1 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg></button>
                            </div>
                            <small class="owner-login-field-hint">Gunakan minimal 8 karakter, terdiri dari huruf dan angka.</small>
                            @error('password')<small class="owner-login-field-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="owner-login-field owner-forgot-password-field">
                            <label for="owner-forgot-password-confirmation"><span>Konfirmasi password baru</span><span x-show="$wire.passwordConfirmation && $wire.password === $wire.passwordConfirmation" x-cloak class="owner-forgot-password-match">✓ Password cocok</span></label>
                            <div class="owner-login-input-wrap owner-forgot-password-input">
                                <input id="owner-forgot-password-confirmation" wire:model="passwordConfirmation" :type="showConfirmation ? 'text' : 'password'" autocomplete="new-password" placeholder="Ulangi password baru" maxlength="72">
                                <button type="button" class="owner-forgot-password-toggle" @click="showConfirmation = !showConfirmation" :aria-label="showConfirmation ? 'Sembunyikan password' : 'Tampilkan password'"><svg x-show="!showConfirmation" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg x-show="showConfirmation" x-cloak viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.9M6.2 6.3C3.5 8.1 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg></button>
                            </div>
                            @error('passwordConfirmation')<small class="owner-login-field-error">{{ $message }}</small>@enderror
                        </div>
                        <button type="button" class="owner-forgot-change-email" wire:click="changeEmail">Ganti email</button>
                    </div>
                @endif

                @if ($feedback)
                    <div wire:key="forgot-feedback-{{ md5($feedback) }}" x-data x-init="{{ $feedbackType === 'success' ? 'setTimeout(() => $wire.clearFeedback(), 5000)' : '' }}" class="owner-login-feedback owner-forgot-feedback {{ $feedbackType === 'error' ? 'is-error' : 'is-success' }}" role="status" aria-live="polite">{{ $feedback }}</div>
                @endif

                <button type="submit" class="owner-login-submit" wire:loading.attr="disabled" wire:target="sendCode,resetPassword">
                    <span>{{ $codeRequested ? 'Ubah Password' : 'Kirim kode verifikasi' }}</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
                @if ($codeRequested)
                    <button type="button" class="owner-forgot-resend" wire:click="resendCode" wire:loading.attr="disabled" wire:target="resendCode">Kirim ulang kode</button>
                @endif
            </form>

            <p class="owner-login-security-note owner-forgot-note"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.4 8.3 8 10 4.6-1.7 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>Jangan bagikan kode verifikasi akun kepada orang lain.</p>
            <a class="owner-forgot-return" href="{{ route('owner.login') }}"><span aria-hidden="true">←</span>Kembali ke Login</a>
        </div>
        <footer class="owner-login-panel-footer">© {{ now('Asia/Jakarta')->year }} Sistem Presensi.</footer>
    </section>
</main>
