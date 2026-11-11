@extends('owner.layouts.app')

@section('title', 'Kelola Profil')

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/kelola-profil.css') }}?v=8">
@endpush

@section('content')
<div class="owner-profile-page" data-owner-profile-page
    data-profile-display-name="{{ $profile['display_name'] }}"
    data-profile-name="{{ $profile['full_name'] }}"
    data-profile-email="{{ $profile['email'] }}"
    data-profile-gender="{{ $profile['gender'] }}"
    data-profile-phone="{{ $profile['phone'] }}"
    data-profile-address="{{ $profile['address'] }}"
    data-profile-position="{{ $profile['position'] }}"
    data-profile-update-url="{{ route('owner.profil.update') }}"
    data-profile-password-url="{{ route('owner.profil.password') }}"
    data-profile-photo-url="{{ $profile['photo_url'] }}"
    data-profile-photo-upload-url="{{ route('owner.profil.photo.update') }}">

    <header class="owner-profile-heading">
        <div class="owner-profile-heading-copy">
            <h1>Profil Saya</h1>
            <p>Kelola informasi pribadi dan keamanan akun Anda.</p>
        </div>

    </header>

    <section class="owner-profile-identity-card" aria-label="Identitas akun">
        <div class="owner-profile-avatar">
            <span data-profile-initials aria-hidden="true">OP</span>
            <img data-profile-photo alt="Foto profil Owner" hidden>
        </div>
        <div class="owner-profile-identity-copy">
            <h2 data-profile-display-name>{{ $profile['display_name'] }}</h2>
            <div class="owner-profile-identity-meta">
                <span data-profile-position>{{ $profile['position'] }}</span>
                <span class="owner-profile-meta-dot" aria-hidden="true"></span>
                <span data-profile-email>{{ $profile['email'] }}</span>
            </div>
        </div>
    </section>

    <section class="owner-profile-card owner-profile-photo-card" id="owner-profile-photo-card" aria-labelledby="owner-profile-photo-title" hidden>
        <div class="owner-profile-card-heading">
            <div>
                <h2 id="owner-profile-photo-title">Foto Profil</h2>
                <p>Unggah foto profil untuk akun Owner Anda.</p>
            </div>
        </div>
        <form id="owner-profile-photo-form" class="owner-profile-photo-form" novalidate>
            <input id="owner-profile-photo-input" type="file" accept="image/jpeg,image/png,image/webp" hidden>
            <label for="owner-profile-photo-input" class="owner-profile-button owner-profile-button-outline">Pilih Foto</label>
            <span id="owner-profile-photo-name">Belum ada foto baru dipilih.</span>
            <button type="submit" class="owner-profile-button owner-profile-button-primary" id="owner-profile-photo-save" disabled>Simpan Foto</button>
            <small>JPG, PNG, atau WebP. Ukuran maksimal 2 MB.</small>
            <div id="owner-profile-photo-alert" class="owner-profile-photo-alert" role="alert" hidden>
                Ukuran foto melebihi batas 2 MB. Pilih foto dengan ukuran lebih kecil.
            </div>
            <div id="owner-profile-photo-status" class="owner-profile-photo-status" role="status" aria-live="polite" hidden></div>
        </form>
    </section>

    <div class="owner-profile-feedback" id="owner-profile-feedback" role="status" aria-live="polite" hidden></div>

    <section class="owner-profile-card owner-profile-personal-card" aria-labelledby="owner-profile-personal-title">
        <div class="owner-profile-card-heading">
            <div>
                <h2 id="owner-profile-personal-title">Informasi Pribadi</h2>
                <p>Informasi identitas dan biodata Anda.</p>
            </div>
            <div class="owner-profile-action-group">
                <button type="button" class="owner-profile-button owner-profile-button-outline"
                    id="owner-profile-edit" aria-pressed="false">
                    <span class="owner-profile-button-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M13.5 5.25H5.75A1.75 1.75 0 0 0 4 7v11.25A1.75 1.75 0 0 0 5.75 20h11.5A1.75 1.75 0 0 0 19 18.25V11"/><path d="m10 14 1-.15 8.55-8.55a1.77 1.77 0 0 0-2.5-2.5L8.5 11.35 8.35 12.5 10 14Z"/></svg>
                    </span>
                    <span id="owner-profile-edit-label">Edit Profil</span>
                </button>
                <button type="button" class="owner-profile-button owner-profile-button-primary"
                    id="owner-profile-save" hidden>
                    <span class="owner-profile-button-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M5 3.75h12l3.25 3.3v13.2H3.75V3.75H5Z"/><path d="M7.5 3.75v6h9v-6M7.5 20.25v-7h9v7"/></svg>
                    </span>
                    Simpan Perubahan
                </button>
            </div>
        </div>

        <form id="owner-profile-form" class="owner-profile-information" novalidate>
            <div class="owner-profile-row" data-profile-row="full_name">
                <label for="owner-profile-full-name">Nama Lengkap</label>
                <div class="owner-profile-row-value">
                    <strong data-profile-value="full_name">{{ $profile['full_name'] }}</strong>
                    <input id="owner-profile-full-name" name="full_name" type="text"
                        value="{{ $profile['full_name'] }}" maxlength="100" autocomplete="name"
                        data-profile-input="full_name" hidden>
                </div>
            </div>

            <div class="owner-profile-row" data-profile-row="gender">
                <label for="owner-profile-gender">Jenis Kelamin</label>
                <div class="owner-profile-row-value">
                    <strong data-profile-value="gender">{{ $profile['gender'] }}</strong>
                    <select id="owner-profile-gender" name="gender" data-profile-input="gender" hidden>
                        <option value="Laki-laki" @selected($profile['gender'] === 'Laki-laki')>Laki-laki</option>
                        <option value="Perempuan" @selected($profile['gender'] === 'Perempuan')>Perempuan</option>
                    </select>
                </div>
            </div>

            <div class="owner-profile-row" data-profile-row="phone">
                <label for="owner-profile-phone">Nomor HP</label>
                <div class="owner-profile-row-value">
                    <strong data-profile-value="phone">{{ $profile['phone'] ? '+62' . $profile['phone'] : '—' }}</strong>
                    <div class="owner-profile-phone-input" data-profile-input-wrapper="phone" hidden>
                        <span>+62</span>
                        <input class="owner-profile-phone-local" id="owner-profile-phone" name="phone" type="tel"
                            value="{{ $profile['phone'] }}" maxlength="13" autocomplete="tel-national"
                            inputmode="numeric" pattern="8[0-9]{7,12}" placeholder="812345678"
                            data-profile-input="phone">
                    </div>
                    <small class="owner-profile-phone-help" data-profile-input-hint="phone" hidden>Masukkan 8–13 digit mulai angka 8, tanpa 0 atau +62.</small>
                </div>
            </div>

            <div class="owner-profile-row" data-profile-row="address">
                <label for="owner-profile-address">Alamat</label>
                <div class="owner-profile-row-value">
                    <strong data-profile-value="address">{{ $profile['address'] }}</strong>
                    <textarea id="owner-profile-address" name="address" rows="2" maxlength="255"
                        autocomplete="street-address" data-profile-input="address" hidden>{{ $profile['address'] }}</textarea>
                </div>
            </div>

            <div class="owner-profile-row" data-profile-row="email">
                <span>Email Login</span>
                <div class="owner-profile-row-value">
                    <strong data-profile-value="email">{{ $profile['email'] }}</strong>
                    <small class="owner-profile-readonly-note">Email akun yang digunakan untuk masuk.</small>
                </div>
            </div>

            <div class="owner-profile-row owner-profile-row-last" data-profile-row="position">
                <span>Jabatan</span>
                <div class="owner-profile-row-value">
                    <strong>{{ $profile['position'] }}</strong>
                    <small class="owner-profile-readonly-note">Jabatan akun tidak dapat diubah.</small>
                </div>
            </div>
        </form>
    </section>

    <section class="owner-profile-card owner-profile-security-card" aria-labelledby="owner-profile-security-title">
        <div class="owner-profile-card-heading">
            <div>
                <h2 id="owner-profile-security-title">Kredensial Akun</h2>
                <p>Kelola kata sandi akun Anda.</p>
            </div>
            <div class="owner-profile-password-actions owner-profile-password-heading-actions">
                <button type="button" class="owner-profile-button owner-profile-button-outline"
                    id="owner-profile-password-edit" aria-expanded="false" aria-controls="owner-profile-password-panel">
                    <span class="owner-profile-button-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M13.5 5.25H5.75A1.75 1.75 0 0 0 4 7v11.25A1.75 1.75 0 0 0 5.75 20h11.5A1.75 1.75 0 0 0 19 18.25V11"/><path d="m10 14 1-.15 8.55-8.55a1.77 1.77 0 0 0-2.5-2.5L8.5 11.35 8.35 12.5 10 14Z"/></svg>
                    </span>
                    Edit Password
                </button>
                <button type="button" class="owner-profile-button owner-profile-button-quiet"
                    id="owner-profile-password-cancel" hidden>Batal</button>
                <button type="submit" form="owner-profile-password-panel"
                    class="owner-profile-button owner-profile-button-primary" id="owner-profile-password-save" hidden>
                    Simpan Password Baru
                </button>
            </div>
        </div>

        <form class="owner-profile-password-panel" id="owner-profile-password-panel" hidden novalidate>
            <div class="owner-profile-password-fields">
                <div class="owner-profile-field">
                    <label for="owner-profile-current-password">Password Saat Ini</label>
                    <div class="owner-profile-password-input">
                        <input id="owner-profile-current-password" type="password" autocomplete="current-password"
                            maxlength="72" placeholder="Masukkan password saat ini" required>
                        <button type="button" class="owner-profile-password-toggle" data-profile-password-toggle="owner-profile-current-password" aria-label="Tampilkan password">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="owner-profile-field owner-profile-password-field">
                    <label for="owner-profile-new-password">Password Baru <span class="owner-profile-password-strength" id="owner-profile-password-strength" data-level="empty">Kekuatan: <strong>Belum diisi</strong></span></label>
                    <div class="owner-profile-password-input">
                        <input id="owner-profile-new-password" type="password" autocomplete="new-password"
                            minlength="8" maxlength="72" placeholder="Minimal 8 karakter" required>
                        <button type="button" class="owner-profile-password-toggle" data-profile-password-toggle="owner-profile-new-password" aria-label="Tampilkan password">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <small class="owner-profile-password-hint">Minimal 8 karakter, mengandung huruf dan angka.</small>
                </div>
                <div class="owner-profile-field owner-profile-password-field">
                    <label for="owner-profile-confirm-password">Konfirmasi Password Baru <span class="owner-profile-password-match" id="owner-profile-password-match" hidden>✓ Password cocok</span></label>
                    <div class="owner-profile-password-input">
                        <input id="owner-profile-confirm-password" type="password" autocomplete="new-password"
                            minlength="8" maxlength="72" placeholder="Ulangi password baru" required>
                        <button type="button" class="owner-profile-password-toggle" data-profile-password-toggle="owner-profile-confirm-password" aria-label="Tampilkan password">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <small class="owner-profile-password-hint">Masukkan ulang password yang sama persis.</small>
                </div>
            </div>
            <p class="owner-profile-password-note">
                Gunakan password saat ini untuk mengonfirmasi perubahan keamanan akun.
            </p>
        </form>
        <div class="owner-profile-feedback owner-profile-password-feedback" id="owner-profile-password-feedback" role="status" aria-live="polite" hidden></div>
    </section>

</div>

<script src="{{ asset('owner/js/kelola-profil.js') }}?v=12" defer></script>
@endsection
