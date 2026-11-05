@extends('owner.layouts.app')

@section('title', 'Kelola Profil')

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/kelola-profil.css') }}">
@endpush

@section('content')
@php
    $profile = array_merge([
        'display_name' => 'Jamal Pratama',
        'full_name' => 'Jamal Pratama',
        'email' => 'jamalpratama@gmail.com',
        'gender' => 'Laki-laki',
        'phone' => '0812-3456-7890',
        'address' => 'Jl. Contoh No. 12, Yogyakarta',
        'position' => 'Owner',
    ], $profile ?? []);
@endphp

<div class="owner-profile-page" data-owner-profile-page
    data-profile-display-name="{{ $profile['display_name'] }}"
    data-profile-name="{{ $profile['full_name'] }}"
    data-profile-email="{{ $profile['email'] }}"
    data-profile-gender="{{ $profile['gender'] }}"
    data-profile-phone="{{ $profile['phone'] }}"
    data-profile-address="{{ $profile['address'] }}"
    data-profile-position="{{ $profile['position'] }}">

    <header class="owner-profile-heading">
        <div class="owner-profile-heading-copy">
            <h1>Profil Saya</h1>
            <p>Kelola informasi pribadi dan keamanan akun Anda.</p>
        </div>

        <button type="button" class="owner-profile-button owner-profile-button-primary"
            id="owner-profile-save" hidden>
            <span class="owner-profile-button-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"><path d="M5 3.75h12l3.25 3.3v13.2H3.75V3.75H5Z"/><path d="M7.5 3.75v6h9v-6M7.5 20.25v-7h9v7"/></svg>
            </span>
            Simpan Perubahan
        </button>
    </header>

    <section class="owner-profile-identity-card" aria-label="Identitas akun">
        <div class="owner-profile-avatar" data-profile-initials aria-hidden="true">JP</div>
        <div class="owner-profile-identity-copy">
            <h2 data-profile-display-name>{{ $profile['display_name'] }}</h2>
            <div class="owner-profile-identity-meta">
                <span data-profile-position>{{ $profile['position'] }}</span>
                <span class="owner-profile-meta-dot" aria-hidden="true"></span>
                <span data-profile-email>{{ $profile['email'] }}</span>
            </div>
        </div>
    </section>

    <section class="owner-profile-card owner-profile-personal-card" aria-labelledby="owner-profile-personal-title">
        <div class="owner-profile-card-heading">
            <div>
                <h2 id="owner-profile-personal-title">Informasi Pribadi</h2>
                <p>Informasi identitas dan biodata Anda.</p>
            </div>
            <button type="button" class="owner-profile-button owner-profile-button-outline"
                id="owner-profile-edit" aria-pressed="false">
                <span class="owner-profile-button-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M13.5 5.25H5.75A1.75 1.75 0 0 0 4 7v11.25A1.75 1.75 0 0 0 5.75 20h11.5A1.75 1.75 0 0 0 19 18.25V11"/><path d="m10 14 1-.15 8.55-8.55a1.77 1.77 0 0 0-2.5-2.5L8.5 11.35 8.35 12.5 10 14Z"/></svg>
                </span>
                <span id="owner-profile-edit-label">Edit Profil</span>
            </button>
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
                    <strong data-profile-value="phone">{{ $profile['phone'] }}</strong>
                    <input id="owner-profile-phone" name="phone" type="tel"
                        value="{{ $profile['phone'] }}" maxlength="20" autocomplete="tel"
                        inputmode="tel" pattern="[0-9+() .-]{8,20}"
                        data-profile-input="phone" hidden>
                </div>
            </div>

            <div class="owner-profile-row" data-profile-row="address">
                <label for="owner-profile-address">Alamat</label>
                <div class="owner-profile-row-value">
                    <strong data-profile-value="address">{{ $profile['address'] }}</strong>
                    <textarea id="owner-profile-address" name="address" rows="2" maxlength="300"
                        autocomplete="street-address" data-profile-input="address" hidden>{{ $profile['address'] }}</textarea>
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
            <button type="button" class="owner-profile-button owner-profile-button-outline"
                id="owner-profile-password-edit" aria-expanded="false" aria-controls="owner-profile-password-panel">
                <span class="owner-profile-button-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M13.5 5.25H5.75A1.75 1.75 0 0 0 4 7v11.25A1.75 1.75 0 0 0 5.75 20h11.5A1.75 1.75 0 0 0 19 18.25V11"/><path d="m10 14 1-.15 8.55-8.55a1.77 1.77 0 0 0-2.5-2.5L8.5 11.35 8.35 12.5 10 14Z"/></svg>
                </span>
                Edit Password
            </button>
        </div>

        <form class="owner-profile-password-panel" id="owner-profile-password-panel" hidden novalidate>
            <div class="owner-profile-password-fields">
                <div class="owner-profile-field">
                    <label for="owner-profile-new-password">Password Baru</label>
                    <input id="owner-profile-new-password" type="password" autocomplete="new-password"
                        minlength="8" maxlength="72" placeholder="Minimal 8 karakter" required>
                </div>
                <div class="owner-profile-field">
                    <label for="owner-profile-confirm-password">Konfirmasi Password Baru</label>
                    <input id="owner-profile-confirm-password" type="password" autocomplete="new-password"
                        minlength="8" maxlength="72" placeholder="Ulangi password baru" required>
                </div>
            </div>
            <p class="owner-profile-password-note">
                Password tidak disimpan di browser. Simpan password melalui autentikasi backend saat halaman ini diintegrasikan.
            </p>
            <div class="owner-profile-password-actions">
                <button type="button" class="owner-profile-button owner-profile-button-quiet" id="owner-profile-password-cancel">Batal</button>
                <button type="submit" class="owner-profile-button owner-profile-button-primary">Validasi Password</button>
            </div>
        </form>
    </section>

    <div class="owner-profile-feedback" id="owner-profile-feedback" role="status" aria-live="polite" hidden></div>
</div>

<script src="{{ asset('owner/js/kelola-profil.js') }}" defer></script>
@endsection
