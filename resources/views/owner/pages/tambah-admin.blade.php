@extends('owner.layouts.app')

@section('title', 'Tambah Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/tambah-admin.css') }}?v=4">
@endpush

@section('content')
<div class="owner-add-admin-page" data-fingerprint-check-url="{{ route('owner.admin.fingerprint-slot.check', ['slot' => '001']) }}" data-store-url="{{ route('owner.admin.store') }}">
    <nav class="owner-add-admin-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('owner.admin') }}">Kelola Admin</a><span aria-hidden="true">/</span><span aria-current="page">Tambah Admin</span>
    </nav>

    <header class="owner-add-admin-heading">
        <div class="owner-add-admin-heading-copy">
            <div class="owner-add-admin-eyebrows">
                <span class="owner-add-admin-eyebrow">Formulir Pendaftaran</span>
                <span class="owner-add-admin-autosave" id="add-admin-draft-status"><span></span>Draft tersimpan otomatis</span>
            </div>
            <h1>Tambah Admin</h1>
            <p>Lengkapi informasi untuk membuat akun administrator.</p>
        </div>
        <div class="owner-add-admin-step-counter" id="add-admin-step-counter"><span>Langkah 1 dari 4</span></div>
    </header>

    <section class="owner-add-admin-progress" id="add-admin-progress" aria-label="Tahapan pendaftaran">
        <div class="owner-add-admin-progress-line"><span id="add-admin-progress-fill"></span></div>
        @foreach (['Biodata', 'Dokumen Pendukung', 'Pembuatan Akun', 'Review'] as $index => $step)
            <div class="owner-add-admin-progress-step{{ $index === 0 ? ' is-current' : '' }}" data-step-indicator="{{ $index + 1 }}" @if($index === 0) aria-current="step" @endif>
                <span class="owner-add-admin-step-number">{{ $index + 1 }}</span>
                <strong>{{ $step }}</strong>
                <small>{{ ['Sedang Diisi', 'Dokumen', 'Kredensial & Slot', 'Konfirmasi'][$index] }}</small>
            </div>
        @endforeach
    </section>

    <div class="owner-add-admin-alert" id="add-admin-alert" role="alert" hidden></div>

    <div id="add-admin-wizard">
        <section class="owner-add-admin-card" data-step-panel="1">
            <header class="owner-add-admin-card-heading"><h2>Biodata Admin</h2><p>Masukkan informasi dasar administrator.</p></header>
            <div class="owner-add-admin-fields">
                <div class="owner-add-admin-field owner-add-admin-field-full"><label for="add-admin-full-name">Nama Lengkap <span>*</span></label><input id="add-admin-full-name" name="name" autocomplete="name" maxlength="100" placeholder="Masukkan nama lengkap" required></div>
                <div class="owner-add-admin-field"><label for="add-admin-gender">Jenis Kelamin <span>*</span></label><select id="add-admin-gender" name="gender" required><option value="">Pilih jenis kelamin</option><option value="Laki-laki">Laki-laki</option><option value="Perempuan">Perempuan</option></select></div>
                <div class="owner-add-admin-field"><label for="add-admin-phone">Nomor HP (WhatsApp)</label><div class="owner-add-admin-phone-input"><span>+62</span><input id="add-admin-phone" name="phone" inputmode="numeric" autocomplete="tel-national" maxlength="13" pattern="8[0-9]{7,12}" placeholder="8123456789"></div><small>Masukkan 8–13 digit mulai angka 8. Angka 0 atau +62 akan disesuaikan otomatis.</small></div>
                <div class="owner-add-admin-field"><label for="add-admin-position">Jabatan <span>*</span></label><input id="add-admin-position" value="Administrator" readonly aria-readonly="true"></div>
                <div class="owner-add-admin-field owner-add-admin-field-full"><label for="add-admin-address">Alamat Lengkap <small>(opsional)</small></label><textarea id="add-admin-address" name="address" maxlength="255" placeholder="Masukkan alamat lengkap"></textarea></div>
            </div>
            <div class="owner-add-admin-card-actions owner-add-admin-actions-end"><button class="owner-add-admin-button owner-add-admin-button-primary" type="button" data-next-step="2">Lanjut <span aria-hidden="true">›</span></button></div>
        </section>

        <section class="owner-add-admin-card" data-step-panel="2" hidden>
            <header class="owner-add-admin-card-heading owner-add-admin-documents-heading"><div><h2>Dokumen Pendukung <span class="owner-add-admin-required-tag">Wajib</span></h2><p>Unggah seluruh dokumen sebelum melanjutkan pendaftaran.</p></div><span class="owner-add-admin-upload-count" id="add-admin-upload-count">0/3 File Terunggah</span></header>
            <div class="owner-add-admin-document-list">
                @foreach ([['photo', 'Pas Foto Admin', 'Foto profil akun Admin'], ['ktp', 'Kartu Tanda Penduduk (KTP)', 'Dokumen identitas'], ['kk', 'Kartu Keluarga (KK)', 'Dokumen keluarga']] as [$key, $label, $description])
                    <article class="owner-add-admin-document-row">
                        <div class="owner-add-admin-document-preview" data-document-preview="{{ $key }}"><span class="owner-add-admin-file-icon">{{ $key === 'photo' ? 'IMG' : 'PDF' }}</span></div>
                        <div class="owner-add-admin-document-copy"><h3>{{ $label }} <span>(wajib)</span></h3><p class="owner-add-admin-file-name is-empty" data-document-name="{{ $key }}">Belum ada file dipilih</p><small class="owner-add-admin-file-status" data-document-status="{{ $key }}">{{ $key === 'photo' ? 'JPG, JPEG, PNG · Maks. 2 MB' : 'PDF, JPG, JPEG, PNG · Maks. 5 MB' }}</small></div>
                        <div class="owner-add-admin-document-actions"><button class="owner-add-admin-button owner-add-admin-button-light" type="button" data-view-document="{{ $key }}" hidden>Lihat Dokumen</button><button class="owner-add-admin-button owner-add-admin-button-primary" type="button" data-choose-document="{{ $key }}"><span data-choose-label="{{ $key }}">Pilih File</span></button></div>
                        <input class="owner-add-admin-file-input" type="file" data-document-input="{{ $key }}" accept="{{ $key === 'photo' ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png' }}" aria-label="Unggah {{ $label }}">
                    </article>
                @endforeach
            </div>
            <div class="owner-add-admin-card-actions owner-add-admin-actions-between"><button class="owner-add-admin-button owner-add-admin-button-secondary" type="button" data-previous-step="1">‹ Kembali ke Biodata</button><button class="owner-add-admin-button owner-add-admin-button-primary" type="button" data-next-step="3">Lanjut <span aria-hidden="true">›</span></button></div>
        </section>

        <section class="owner-add-admin-card" data-step-panel="3" hidden>
            <header class="owner-add-admin-card-heading"><h2>Pembuatan Akun</h2><p>Buat kredensial login dan tentukan ID-Slot fingerprint admin.</p></header>
            <div class="owner-add-admin-fields owner-add-admin-account-fields">
                <div class="owner-add-admin-field owner-add-admin-field-full"><label for="add-admin-email">Email Admin <span>*</span></label><div class="owner-add-admin-input-with-icon"><input id="add-admin-email" type="email" autocomplete="email" maxlength="100" placeholder="nama@email.com" required><span id="add-admin-email-valid" class="owner-add-admin-input-valid" hidden>✓</span></div><small>Gunakan email yang akan dipakai untuk masuk.</small></div>
                <div class="owner-add-admin-field owner-add-admin-field-full"><label for="add-admin-fingerprint-slot">ID-Slot Fingerprint <span>*</span></label><div class="owner-add-admin-input-with-icon"><input id="add-admin-fingerprint-slot" inputmode="numeric" maxlength="3" placeholder="001" required></div><small class="owner-add-admin-fingerprint-status" id="add-admin-fingerprint-status" data-state="idle">Masukkan ID 3 digit antara 001 dan 127.</small></div>
                <div class="owner-add-admin-field"><label for="add-admin-password">Password <span>*</span></label><div class="owner-add-admin-input-with-icon"><input id="add-admin-password" type="password" autocomplete="new-password" minlength="8" required><button class="owner-add-admin-password-toggle" type="button" data-toggle-password="add-admin-password" aria-label="Tampilkan password">◉</button></div><small>Minimal 8 karakter, mengandung huruf dan angka.</small></div>
                <div class="owner-add-admin-field"><label for="add-admin-password-confirm">Konfirmasi Password <span>*</span></label><div class="owner-add-admin-input-with-icon"><input id="add-admin-password-confirm" type="password" autocomplete="new-password" minlength="8" required><button class="owner-add-admin-password-toggle" type="button" data-toggle-password="add-admin-password-confirm" aria-label="Tampilkan password">◉</button></div><small id="add-admin-password-match">Masukkan ulang password yang sama persis.</small></div>
            </div>
            <div class="owner-add-admin-upload-note owner-add-admin-security-note"><span>i</span><p>Password tidak disimpan ke draft dan harus diisi kembali jika halaman dimuat ulang.</p></div>
            <div class="owner-add-admin-card-actions owner-add-admin-actions-between"><button class="owner-add-admin-button owner-add-admin-button-secondary" type="button" data-previous-step="2">‹ Kembali</button><button class="owner-add-admin-button owner-add-admin-button-primary" type="button" data-next-step="4">Lanjut ke Review <span aria-hidden="true">›</span></button></div>
        </section>

        <div class="owner-add-admin-step-review" data-step-panel="4" hidden>
            <section class="owner-add-admin-card">
            <header class="owner-add-admin-card-heading owner-add-admin-review-heading"><div><h2>Review Pendaftaran</h2><p>Pastikan semua data benar sebelum membuat akun.</p></div><span>Belum Difinalisasi</span></header>
            <div class="owner-add-admin-review-summary" id="add-admin-review"></div>
            </section>
            <section class="owner-add-admin-review-confirmation"><h3>Konfirmasi Pendaftaran</h3><p>Setelah Buat Akun ditekan, data tidak bisa diedit lagi dari wizard ini. Pastikan seluruh informasi dan dokumen sudah sesuai.</p><p>Data biodata, akun, ID-Slot Fingerprint, pas foto, KTP, dan KK akan disimpan saat pendaftaran difinalisasi.</p></section>
            <div class="owner-add-admin-card-actions owner-add-admin-actions-between"><button class="owner-add-admin-button owner-add-admin-button-secondary" type="button" data-previous-step="3">‹ Kembali</button><button class="owner-add-admin-button owner-add-admin-button-primary" type="button" id="add-admin-finish">Buat Akun <span aria-hidden="true">✓</span></button></div>
        </div>
    </div>

    <section class="owner-add-admin-success" id="add-admin-success" hidden>
        <span class="owner-add-admin-success-glow"></span><div class="owner-add-admin-success-icon" aria-hidden="true"><svg viewBox="0 0 56 56"><circle cx="28" cy="28" r="25"/><path d="m16 28 8 8 17-18"/></svg></div>
        <span class="owner-add-admin-required-tag">Akun Tersimpan</span><h2>Pendaftaran Berhasil!</h2><p class="owner-add-admin-success-description">Akun Admin berhasil dibuat dan seluruh data telah tersimpan.</p>
        <div class="owner-add-admin-success-summary"><header class="owner-add-admin-success-summary-header"><h3><span>✓</span> Ringkasan Pendaftaran</h3><span id="add-admin-success-id"></span></header><div class="owner-add-admin-success-summary-body"><div class="owner-add-admin-success-avatar" id="add-admin-success-avatar">AD</div><div class="owner-add-admin-success-person"><strong id="add-admin-success-name"></strong><span id="add-admin-success-email"></span></div><div class="owner-add-admin-success-meta"><small>Dibuat</small><strong id="add-admin-success-date"></strong></div></div><footer class="owner-add-admin-success-summary-footer"><span></span><p id="add-admin-success-fingerprint"></p></footer></div>
        <div class="owner-add-admin-success-actions"><a class="owner-add-admin-button owner-add-admin-button-outline" href="{{ route('owner.admin') }}">Kembali ke Kelola Admin →</a><button class="owner-add-admin-button owner-add-admin-button-primary" id="add-admin-create-another" type="button">Tambah Admin Lagi</button></div>
    </section>

    <div class="owner-add-admin-modal" id="add-admin-document-modal" hidden role="dialog" aria-modal="true" aria-labelledby="add-admin-document-modal-title"><div class="owner-add-admin-modal-dialog owner-add-admin-document-modal-dialog"><header class="owner-add-admin-document-modal-heading"><div><h2 id="add-admin-document-modal-title">Pratinjau Dokumen</h2><p id="add-admin-document-modal-name"></p></div><button class="owner-add-admin-modal-close-inline" type="button" data-close-modal="document" aria-label="Tutup">×</button></header><div class="owner-add-admin-document-viewer" id="add-admin-document-viewer"></div></div></div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('owner/js/tambah-admin.js') }}?v=5" defer></script>
@endpush
