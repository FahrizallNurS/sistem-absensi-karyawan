@extends('owner.layouts.app')

@section('title', 'Tambah Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/tambah-admin.css') }}">
@endpush

@section('content')
@php
    $employeeIdsForAdminForm = collect($employees ?? [])->pluck('id')->filter()->values();
    $maxEmployeeNumberForAdminForm = $employeeIdsForAdminForm->reduce(function ($max, $id) {
        if (preg_match('/^EMP-(\d+)$/i', (string) $id, $matches)) {
            return max($max, (int) $matches[1]);
        }
        return $max;
    }, 0);
    $nextEmployeeIdForAdminForm = 'EMP-' . str_pad($maxEmployeeNumberForAdminForm + 1, 3, '0', STR_PAD_LEFT);

    $adminIdsForAdminForm = collect($admins ?? [])->pluck('id')->filter()->values();
    $maxAdminNumberForAdminForm = $adminIdsForAdminForm->reduce(function ($max, $id) {
        if (preg_match('/^ADM-(\d+)$/i', (string) $id, $matches)) {
            return max($max, (int) $matches[1]);
        }
        return $max;
    }, 0);
    $nextAdminIdForAdminForm = 'ADM-' . str_pad($maxAdminNumberForAdminForm + 1, 3, '0', STR_PAD_LEFT);

    $existingEmailsForAdminForm = collect($employees ?? [])->pluck('email')
        ->merge(collect($admins ?? [])->pluck('email'))
        ->merge(collect($admins ?? [])->pluck('account_email'))
        ->filter()
        ->map(function ($email) { return strtolower(trim((string) $email)); })
        ->unique()
        ->values();
@endphp

<div
    class="owner-add-admin-page"
    data-next-employee-id="{{ $nextEmployeeIdForAdminForm }}"
    data-next-admin-id="{{ $nextAdminIdForAdminForm }}"
    data-existing-admin-ids='@json($adminIdsForAdminForm)'
    data-existing-employee-ids='@json($employeeIdsForAdminForm)'
    data-existing-emails='@json($existingEmailsForAdminForm)'
>

    <nav class="owner-add-admin-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('owner.admin') }}">Kelola Admin</a>
        <span aria-hidden="true">›</span>
        <a href="{{ route('owner.admin.tambah') }}" aria-current="page">Tambah Admin</a>
    </nav>
    <header class="owner-add-admin-heading">
        <div class="owner-add-admin-heading-copy">
            <div class="owner-add-admin-eyebrows">
                <span class="owner-add-admin-eyebrow">Formulir Pendaftaran</span>
                <span class="owner-add-admin-autosave"><span aria-hidden="true"></span> Mode Demo Aktif</span>
            </div>
            <h1>Tambah Admin</h1>
            <p>Lengkapi biodata, dokumen, dan informasi akun administrator baru.</p>
        </div>
        <div class="owner-add-admin-step-counter" id="add-admin-step-counter">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 17l5-6 4 3 7-8M15 6h4v4" /></svg>
            <span>Langkah 1 dari 3</span>
        </div>
    </header>

    <section class="owner-add-admin-progress" id="add-admin-progress" aria-label="Tahapan pendaftaran">
        <div class="owner-add-admin-progress-line" aria-hidden="true"><span id="add-admin-progress-fill"></span></div>
        <div class="owner-add-admin-progress-step is-current" data-step-indicator="1" aria-current="step">
            <span class="owner-add-admin-step-number">1</span>
            <strong>Biodata Admin</strong>
            <small>Sedang Diisi</small>
        </div>
        <div class="owner-add-admin-progress-step" data-step-indicator="2">
            <span class="owner-add-admin-step-number">2</span>
            <strong>Dokumen Pendukung</strong>
            <small>Belum Mulai</small>
        </div>
        <div class="owner-add-admin-progress-step" data-step-indicator="3">
            <span class="owner-add-admin-step-number">3</span>
            <strong>Pembuatan Akun</strong>
            <small>Kredensial</small>
        </div>
    </section>

    <div class="owner-add-admin-alert" id="add-admin-alert" role="status" aria-live="polite" hidden></div>

    <main class="owner-add-admin-wizard" id="add-admin-wizard">
        {{-- LANGKAH 1: BIODATA --}}
        <section class="owner-add-admin-card owner-add-admin-step-panel" data-step-panel="1" aria-labelledby="add-admin-biodata-title">
            <div class="owner-add-admin-card-heading">
                <h2 id="add-admin-biodata-title">Biodata Admin</h2>
                <p>Masukkan informasi biodata admin yang akan didaftarkan.</p>
            </div>

            <div class="owner-add-admin-fields">
                <div class="owner-add-admin-field">
                    <label for="add-admin-employee-id">ID Karyawan <span>*</span></label>
                    <input id="add-admin-employee-id" name="employee_id" type="text" value="{{ $nextEmployeeIdForAdminForm }}" readonly>
                    <small>ID dibuat otomatis oleh sistem.</small>
                </div>

                <div class="owner-add-admin-field">
                    <label for="add-admin-full-name">Nama Lengkap <span>*</span></label>
                    <input id="add-admin-full-name" name="name" type="text" placeholder="Masukkan nama lengkap sesuai identitas" autocomplete="name" maxlength="120" required>
                </div>

                <div class="owner-add-admin-field">
                    <label for="add-admin-gender">Jenis Kelamin <span>*</span></label>
                    <select id="add-admin-gender" name="gender" required>
                        <option value="">Pilih jenis kelamin</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>

                <div class="owner-add-admin-field">
                    <label for="add-admin-phone">Nomor HP (WhatsApp) <span>*</span></label>
                    <div class="owner-add-admin-phone-input">
                        <span>+62</span>
                        <input id="add-admin-phone" name="phone" type="tel" placeholder="81234567890" autocomplete="tel-national" inputmode="tel" maxlength="18" required>
                    </div>
                    <small>Masukkan nomor tanpa angka 0 di bagian awal.</small>
                </div>

                <div class="owner-add-admin-field owner-add-admin-field-full">
                    <label for="add-admin-address">Alamat Lengkap <span>*</span></label>
                    <textarea id="add-admin-address" name="address" rows="3" placeholder="Masukkan alamat sesuai identitas" autocomplete="street-address" maxlength="500" required></textarea>
                </div>

                <div class="owner-add-admin-field">
                    <label for="add-admin-position">Jabatan</label>
                    <input id="add-admin-position" type="text" value="Administrator" readonly>
                </div>

                <div class="owner-add-admin-field">
                    <label for="add-admin-office">Lokasi Kerja</label>
                    <input id="add-admin-office" type="text" value="CROG International" readonly>
                </div>
            </div>

            <div class="owner-add-admin-card-actions owner-add-admin-actions-end">
                <button type="button" class="owner-add-admin-button owner-add-admin-button-primary" data-next-step="2">Lanjut <span aria-hidden="true">→</span></button>
            </div>
        </section>

        {{-- LANGKAH 2: DOKUMEN --}}
        <section class="owner-add-admin-card owner-add-admin-step-panel" data-step-panel="2" aria-labelledby="add-admin-documents-title" hidden>
            <div class="owner-add-admin-card-heading owner-add-admin-documents-heading">
                <div>
                    <div class="owner-add-admin-inline-heading">
                        <h2 id="add-admin-documents-title">Dokumen Pendukung</h2>
                        <span class="owner-add-admin-required-tag">Wajib diisi</span>
                    </div>
                    <p>Unggah dokumen untuk melengkapi proses verifikasi. PDF, JPG, JPEG, dan PNG diterima sesuai ketentuan tiap dokumen.</p>
                </div>
                <span class="owner-add-admin-upload-count" id="add-admin-upload-count">0/3 File Terunggah</span>
            </div>

            <div class="owner-add-admin-document-list">
                <article class="owner-add-admin-document-row" data-document-row="photo">
                    <div class="owner-add-admin-document-preview" data-document-preview="photo" aria-hidden="true">
                        <span class="owner-add-admin-file-icon owner-add-admin-photo-placeholder">IMG</span>
                    </div>
                    <div class="owner-add-admin-document-copy">
                        <h3>Pas Foto Admin <span>*</span></h3>
                        <p class="owner-add-admin-file-name" data-document-name="photo">Belum ada file dipilih</p>
                        <div class="owner-add-admin-file-status" data-document-status="photo">JPG, JPEG, PNG · Maks. 2 MB</div>
                    </div>
                    <div class="owner-add-admin-document-actions">
                        <button type="button" class="owner-add-admin-button owner-add-admin-button-light" data-view-document="photo" hidden><span class="owner-add-admin-document-view-icon" aria-hidden="true">◉</span> Lihat Dokumen</button>
                        <button type="button" class="owner-add-admin-button owner-add-admin-button-outline" data-choose-document="photo"><span aria-hidden="true">↻</span> <span data-choose-label="photo">Pilih File</span></button>
                    </div>
                    <input class="owner-add-admin-file-input" id="add-admin-file-photo" name="documents[photo]" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-document-input="photo" tabindex="-1" aria-label="Unggah pas foto admin">
                </article>

                <article class="owner-add-admin-document-row" data-document-row="ktp">
                    <div class="owner-add-admin-document-preview" data-document-preview="ktp" aria-hidden="true">
                        <span class="owner-add-admin-file-icon">PDF</span>
                    </div>
                    <div class="owner-add-admin-document-copy">
                        <h3>Kartu Tanda Penduduk (KTP) <span>*</span></h3>
                        <p class="owner-add-admin-file-name" data-document-name="ktp">Belum ada file dipilih</p>
                        <div class="owner-add-admin-file-status" data-document-status="ktp">PDF, JPG, JPEG, PNG · Maks. 5 MB</div>
                    </div>
                    <div class="owner-add-admin-document-actions">
                        <button type="button" class="owner-add-admin-button owner-add-admin-button-light" data-view-document="ktp" hidden><span class="owner-add-admin-document-view-icon" aria-hidden="true">◉</span> Lihat Dokumen</button>
                        <button type="button" class="owner-add-admin-button owner-add-admin-button-outline" data-choose-document="ktp"><span aria-hidden="true">↻</span> <span data-choose-label="ktp">Pilih File</span></button>
                    </div>
                    <input class="owner-add-admin-file-input" id="add-admin-file-ktp" name="documents[ktp]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-document-input="ktp" tabindex="-1" aria-label="Unggah KTP">
                </article>

                <article class="owner-add-admin-document-row" data-document-row="kk">
                    <div class="owner-add-admin-document-preview" data-document-preview="kk" aria-hidden="true">
                        <span class="owner-add-admin-file-icon">PDF</span>
                    </div>
                    <div class="owner-add-admin-document-copy">
                        <h3>Kartu Keluarga (KK) <span>*</span></h3>
                        <p class="owner-add-admin-file-name" data-document-name="kk">Belum ada file dipilih</p>
                        <div class="owner-add-admin-file-status" data-document-status="kk">PDF, JPG, JPEG, PNG · Maks. 5 MB</div>
                    </div>
                    <div class="owner-add-admin-document-actions">
                        <button type="button" class="owner-add-admin-button owner-add-admin-button-light" data-view-document="kk" hidden><span class="owner-add-admin-document-view-icon" aria-hidden="true">◉</span> Lihat Dokumen</button>
                        <button type="button" class="owner-add-admin-button owner-add-admin-button-outline" data-choose-document="kk"><span aria-hidden="true">↻</span> <span data-choose-label="kk">Pilih File</span></button>
                    </div>
                    <input class="owner-add-admin-file-input" id="add-admin-file-kk" name="documents[kk]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-document-input="kk" tabindex="-1" aria-label="Unggah Kartu Keluarga">
                </article>
            </div>

            <div class="owner-add-admin-upload-note">
                <span aria-hidden="true">ⓘ</span>
                <p>Gunakan dokumen yang jelas dan dapat dibaca. Pada versi ini, pratinjau file berjalan di browser; file belum diunggah ke server.</p>
            </div>

            <div class="owner-add-admin-card-actions owner-add-admin-actions-between">
                <button type="button" class="owner-add-admin-button owner-add-admin-button-secondary" data-previous-step="1"><span aria-hidden="true">←</span> Kembali ke Biodata</button>
                <button type="button" class="owner-add-admin-button owner-add-admin-button-primary" data-next-step="3">Lanjut <span aria-hidden="true">→</span></button>
            </div>
        </section>

        {{-- LANGKAH 3: AKUN --}}
        <section class="owner-add-admin-card owner-add-admin-step-panel" data-step-panel="3" aria-labelledby="add-admin-account-title" hidden>
            <div class="owner-add-admin-card-heading">
                <h2 id="add-admin-account-title">Pembuatan Akun</h2>
                <p>Buat kredensial yang akan digunakan admin untuk masuk ke sistem.</p>
            </div>

            <div class="owner-add-admin-fields owner-add-admin-account-fields">
                <div class="owner-add-admin-field owner-add-admin-field-full">
                    <label for="add-admin-email">Email Admin <span>*</span></label>
                    <div class="owner-add-admin-input-with-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                        <input id="add-admin-email" name="email" type="email" placeholder="nama@perusahaan.com" autocomplete="email" maxlength="190" required>
                        <span class="owner-add-admin-input-valid" id="add-admin-email-valid" hidden aria-label="Email valid">✓</span>
                    </div>
                </div>

                <div class="owner-add-admin-field owner-add-admin-field-full">
                    <label for="add-admin-password">Password <span>*</span></label>
                    <div class="owner-add-admin-input-with-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>
                        <input id="add-admin-password" name="password" type="password" placeholder="Buat password minimal 8 karakter" autocomplete="new-password" minlength="8" required>
                        <button type="button" class="owner-add-admin-password-toggle" data-toggle-password="add-admin-password" aria-label="Tampilkan password"><span class="owner-add-admin-password-icon" aria-hidden="true">◉</span></button>
                    </div>
                    <small>Gunakan minimal 8 karakter, termasuk huruf dan angka.</small>
                </div>

                <div class="owner-add-admin-field owner-add-admin-field-full">
                    <label for="add-admin-password-confirm">Konfirmasi Password <span>*</span></label>
                    <div class="owner-add-admin-input-with-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        <input id="add-admin-password-confirm" name="password_confirmation" type="password" placeholder="Masukkan ulang password" autocomplete="new-password" required>
                        <button type="button" class="owner-add-admin-password-toggle" data-toggle-password="add-admin-password-confirm" aria-label="Tampilkan konfirmasi password"><span class="owner-add-admin-password-icon" aria-hidden="true">◉</span></button>
                    </div>
                    <small id="add-admin-password-match">Masukkan ulang kata sandi yang sama persis untuk memverifikasi.</small>
                </div>
            </div>

            <div class="owner-add-admin-upload-note owner-add-admin-security-note">
                <span aria-hidden="true">ⓘ</span>
                <p>Password tidak disimpan di browser. Pembuatan akun login yang sesungguhnya perlu dikirim ke backend agar password dapat di-hash dengan aman.</p>
            </div>

            <div class="owner-add-admin-card-actions owner-add-admin-actions-between">
                <button type="button" class="owner-add-admin-button owner-add-admin-button-secondary" data-previous-step="2"><span aria-hidden="true">←</span> Kembali</button>
                <button type="button" class="owner-add-admin-button owner-add-admin-button-primary" id="add-admin-finish">Selesai <span aria-hidden="true">→</span></button>
            </div>
        </section>
    </main>

    {{-- HALAMAN SUKSES --}}
    <section class="owner-add-admin-success" id="add-admin-success" hidden aria-labelledby="add-admin-success-title">
        <div class="owner-add-admin-success-glow" aria-hidden="true"></div>
        <div class="owner-add-admin-success-icon" aria-hidden="true"><svg viewBox="0 0 48 48"><circle cx="24" cy="24" r="22"/><path d="m14 24 7 7 14-15"/></svg></div>
        <h2 id="add-admin-success-title">Pendaftaran Admin Berhasil!</h2>
        <p class="owner-add-admin-success-description">Pendaftaran Admin berhasil dicatat. Setelah akun dapat digunakan, Admin dapat mendaftarkan sidik jari secara mandiri dengan memasukkan ID Karyawan yang tertera di bawah.</p>

        <div class="owner-add-admin-success-summary">
            <div class="owner-add-admin-success-summary-header">
                <h3><span aria-hidden="true">♢</span> Ringkasan Pendaftaran Admin</h3>
                <span id="add-admin-success-id">ID: EMP-061</span>
            </div>
            <div class="owner-add-admin-success-summary-body">
                <div class="owner-add-admin-success-avatar" id="add-admin-success-avatar">AD</div>
                <div class="owner-add-admin-success-person">
                    <small>Nama Lengkap</small>
                    <strong id="add-admin-success-name">Nama Admin</strong>
                    <small>Email Akun</small>
                    <span id="add-admin-success-email">nama@perusahaan.com</span>
                </div>
                <div class="owner-add-admin-success-meta">
                    <small>Jabatan</small>
                    <strong>Administrator</strong>
                    <small>Tanggal Pendaftaran</small>
                    <strong id="add-admin-success-date">-</strong>
                    <small>Pendaftaran Sidik Jari</small>
                    <strong id="add-admin-success-fingerprint">Dilakukan mandiri oleh Admin</strong>
                </div>
            </div>
            <div class="owner-add-admin-success-summary-footer"><span></span> Data pendaftaran demo tersimpan pada browser ini</div>
        </div>

        <div class="owner-add-admin-self-fingerprint-note">
            <strong>Langkah berikutnya: pendaftaran sidik jari mandiri</strong>
            <p>Admin dapat mendaftarkan sidik jari sendiri setelah akun selesai dibuat. Saat proses pendaftaran sidik jari, Admin cukup memasukkan ID Karyawan yang tercantum di atas. Owner tidak perlu melakukan pendaftaran sidik jari pada tahap pembuatan akun.</p>
        </div>

        <div class="owner-add-admin-success-actions">
            <a href="{{ route('owner.admin') }}" class="owner-add-admin-button owner-add-admin-button-secondary"><span aria-hidden="true">←</span> Kembali ke Kelola Admin</a>
            <button type="button" class="owner-add-admin-button owner-add-admin-button-primary" id="add-admin-create-another">Tambah Admin Lagi <span aria-hidden="true">→</span></button>
        </div>
    </section>
</div>

{{-- Modal pratinjau dokumen --}}
<div class="owner-add-admin-modal" id="add-admin-document-modal" hidden>
    <div class="owner-add-admin-modal-dialog owner-add-admin-document-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="add-admin-document-modal-title">
        <div class="owner-add-admin-document-modal-heading">
            <div><h2 id="add-admin-document-modal-title">Pratinjau Dokumen</h2><p id="add-admin-document-modal-name"></p></div>
            <button type="button" class="owner-add-admin-modal-close-inline" data-close-modal="document" aria-label="Tutup pratinjau">×</button>
        </div>
        <div class="owner-add-admin-document-viewer" id="add-admin-document-viewer"></div>
    </div>
</div>

<script src="{{ asset('owner/js/tambah-admin.js') }}" defer></script>
@endsection
