# Refactor Frontend Presensi Pintar

## Ruang lingkup

Ini adalah **paket source frontend dari ZIP awal**, bukan aplikasi Laravel lengkap. File seperti `artisan`, `composer.json`, `vendor/`, `node_modules/`, `.env`, dan konfigurasi Laravel tidak termasuk dalam ZIP awal dan **tidak ditambahkan**.

Refactor meliputi perbaikan bug, konsolidasi komponen Blade, perapian logika Livewire, konsistensi mock data, serta pemeriksaan kode. Tidak ada database, migration, API, autentikasi, ataupun koneksi ESP32 yang dibuat.

## Ringkasan perubahan

### 1. Perbaikan bug
- `history.blade.php` kini merujuk komponen identitas karyawan yang benar (`x-presensi.employee-card`).
- `attendance-table.blade.php` tidak lagi salah menampilkan isi kartu riwayat di halaman Monitoring. Tabel mendukung dua mode dengan susunan kolom yang sesuai.
- Ikon `chevron-down` dan `rotate-ccw` tersedia melalui komponen `x-ui.icon` existing.
- Route `/` sekarang mengarah ke `/admin/dashboard` karena view `welcome` tidak disertakan.
- Aksi Tambah Karyawan dan kartu Karyawan Aktif di Dashboard kini menuju halaman existing.
- URL riwayat menggunakan ID karyawan numerik, dengan validasi route dan 404 jika tidak ditemukan.

### 2. DRY: konsolidasi komponen
Satu set komponen presensi yang dipakai Monitoring dan Riwayat:
- `resources/views/components/presensi/attendance-card.blade.php` untuk kartu pembungkus
- `resources/views/components/presensi/attendance-filters.blade.php` untuk filter sesuai mode
- `resources/views/components/presensi/attendance-table.blade.php` untuk tabel sesuai mode

Komponen Karyawan yang berbeda tujuan dan layout tidak dipaksakan menjadi satu, agar API tetap jelas dan tidak overengineered.

### 3. Clean Code
- Penomoran dan pemotongan halaman dari array mock memakai satu helper `app/Support/ArrayPagination.php`; mendukung nomor halaman di luar rentang dengan aman.
- Pengecekan email duplikat dipusatkan dalam `EmployeeData::emailExists()` dan digunakan pada wizard Tambah Karyawan serta Edit Karyawan.
- Daftar field biodata wizard berbagi konstanta `EmployeeRegistrationDraft::BIODATA_FIELDS`.
- Class wizard 4 tahap dipertahankan sebagai koordinator Livewire. Tidak dipecah menjadi service atau class tambahan tanpa kebutuhan nyata.

### 4. Konsistensi mock data
- Monitoring dan Riwayat Presensi mengambil identitas, kode, jabatan, dan status akun dari satu sumber: `EmployeeData`.
- URL riwayat memakai ID karyawan yang sama dengan modul Karyawan, bukan `preview-1`, `preview-2`, dst.
- Dashboard memakai mock karyawan yang sama untuk nama/jabatan pemohon yang muncul pada pengajuan; data pengajuannya sendiri tetap simulasi.
- Data presensi simulasi mempertahankan lima baris dan pola jam/status. Nama dua baris pertama kini **James Hetfield** dan **Dave Mustaine** (menggantikan **Aditya Pratama** dan **Jamal**) agar sinkron dengan Daftar Karyawan. Baris kelima menjadi **Anita Wijaya** (sebelumnya Rina Amelia). Baris lain tetap Siti Rahmawati dan Dimas Pratama.
- Riwayat lima entri simulasi kini ada pada ID karyawan `49` (Dave Mustaine).
- Catatan tanggal di Presensi tetap contoh statis Oktober 2026, bukan monitoring real-time.

### 5. Pengujian
- `php -l`: **14/14** file PHP biasa lolos.
- Pemeriksaan referensi Blade: **93** pemanggilan komponen valid, tanpa referensi hilang.
- Pemeriksaan sintaks PHP inline pada template Volt, route bernama, ikon, dan keseimbangan direktif Blade dasar: **lolos**.
- Pengujian logika PHP terisolasi dengan stub untuk dependensi framework: **lolos** pada mock employee, relasi identitas, status, email, riwayat, dan pagination.
- **Belum dijalankan:** tes rendering Blade/Livewire lewat Laravel sebenarnya, klik browser, build Vite, dan pengujian E2E. Ini memerlukan project Laravel lengkap beserta dependensi lokal.

## File yang dibuang karena duplikat/tidak dipakai

Jika ZIP ini disalin/di-merge ke project lama (bukan menggantikan seluruh salinan source), **hapus manual** file lama berikut agar benar-benar bersih:

- `app/Support/Mock/Drafts/EmployeeRegistrationDraft.php`
- `resources/views/components/wizard/biodata.blade.php`
- `resources/views/components/wizard/progress.blade.php`
- `resources/views/components/presensi/history/card.blade.php`
- `resources/views/components/presensi/history/filters.blade.php`
- `resources/views/components/presensi/history/table.blade.php`
- `resources/views/components/presensi/monitoring-card.blade.php`

Dua file baru punya alasan konkret: `attendance-card.blade.php` menggantikan dua wrapper terpisah, dan `ArrayPagination.php` menghapus empat implementasi pagination array yang berulang.

## Cara menerapkan pada project development

1. Backup folder project Laravel yang saat ini berjalan.
2. Ekstrak ZIP ini dan salin folder `app/`, `resources/`, dan `routes/` ke root project Laravel, menggantikan file source dengan nama yang sama.
3. Hapus tujuh file legacy yang tercantum di atas **pada project asli** jika masih ada.
4. Dari terminal di folder project Laravel, jalankan `php artisan optimize:clear`, kemudian cek `php artisan route:list`. Gunakan `npm run build` bila dependensi Node telah terpasang.
5. Cek halaman `/`, `/admin/dashboard`, `/admin/karyawan`, `/admin/karyawan/tambah`, `/admin/karyawan/49`, `/admin/presensi`, dan `/admin/presensi/49/riwayat`.
6. Tes filter pencarian karyawan, pergantian halaman daftar/dashboard, edit data karyawan dan kembali ke daftar, pemulihan draft wizard, serta status dan link Riwayat.

## Batasan yang sengaja tidak diubah

- Filter Monitoring/Riwayat yang masih disabled tetap placeholder, tidak berpura-pura aktif.
- Simulasi dokumen tetap menyimpan nama file saja, bukan mengunggah kontennya.
- Penyelesaian wizard fingerprint tidak membuat akun sungguhan sebelum backend disepakati.
- Tombol Nonaktifkan, Hapus, Logout, dan fitur belum tersedia tetap nonaktif. Reset Password tetap berupa dialog **simulasi** yang tidak mengubah password akun.
- Alpa tidak dihitung dari status `unrecorded`, karena belum ada aturan jadwal kerja/backend yang mendasarinya.
