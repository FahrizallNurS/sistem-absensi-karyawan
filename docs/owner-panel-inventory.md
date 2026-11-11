# Inventaris Panel Owner

Dokumen ini mencatat tampilan, interaksi, sumber data, dan fungsi Panel Owner sebelum refactor. Gunakan sebagai baseline supaya refactor tidak menghilangkan tampilan maupun fitur yang sudah dibangun.

## Batas refactor

- Cakupan perubahan adalah Panel Owner.
- Panel Admin berada di luar cakupan. Route, Livewire, layout, CSS, dan JavaScript Admin tidak boleh ikut berubah tanpa alasan teknis yang sudah ditinjau.
- Login adalah halaman bersama: `/login` memakai Livewire `App\Livewire\Auth\Login`, dengan pilihan mode Admin atau Owner. Login memeriksa role dan status akun, membatasi percobaan, lalu meregenerasi session.
- `resources/views/owner/auth/login.blade.php` masih ada, tetapi route `/owner/login` saat ini mengarahkan pengguna ke login bersama dengan `mode=owner`. Periksa apakah view lama masih dipakai sebelum memutuskan nasibnya.

## Bahasa visual yang perlu dipertahankan

- Font utama: Plus Jakarta Sans.
- Palet dasar di `public/owner/css/base.css`: biru utama `#2864ed`, biru gelap `#1749c5`, biru lembut `#eef4ff`, teks navy `#18243b`, teks sekunder `#8290a8`, garis `#e5eaf2`, latar `#f6f8fd`, dan putih.
- Pola umum: latar halaman biru keabu-abuan terang, kartu putih dengan border tipis dan sudut membulat, ruang antar elemen lega, label/status berbentuk badge, tombol utama biru, dan teks sekunder biru keabu-abuan.
- Layout Owner: sidebar lebar 248 px yang dapat diringkas menjadi 80 px dan mempertahankan ikon; tampilan layar kecil menggunakan sidebar/overlay. Navigasi Pengajuan mempunyai subnav; sidebar juga menampilkan profil dan dialog konfirmasi logout.
- Topbar berisi tombol sidebar dan identitas Owner yang menuju halaman Profil.
- CSS tiap halaman masih berupa berkas terpisah di `public/owner/css/`; perilaku interaktif halaman memakai berkas di `public/owner/js/`.
- Tailwind CSS 4 sudah tercantum di `package.json` dan plugin Vite ada di `vite.config.js`, tetapi stylesheet Owner yang tercatat di view masih dimuat dari `public/owner/css/`. Halaman Owner saat ini bukan kumpulan komponen Livewire; route dan sebagian besar halaman memakai Blade/controller/closure serta JavaScript.

## Inventaris halaman dan fitur

| Halaman/fungsi | UI dan interaksi yang sudah ada | Data dan backend saat ini | Aset utama |
|---|---|---|---|
| Login Owner | Mode login Owner/Admin, field email dan password, tombol lihat password, Ingat saya, tautan lupa password yang hanya muncul di mode Owner, pesan validasi | Livewire bersama; pemeriksaan role aktif, rate limit, session regeneration | `resources/views/livewire/auth/login.blade.php`, `public/owner/css/login.css`, `public/owner/js/login.js` |
| Lupa password Owner | Form email, kirim kode, input kode 6 digit, ganti email, kirim ulang, password baru + tombol mata, indikator kekuatan, indikator konfirmasi cocok, pesan feedback yang menghilang, tombol kembali login | Endpoint Controller; kode dikirim via mail, hash disimpan di `password_reset_tokens`, masa berlaku 10 menit, rate limit, respons generik untuk email yang tidak terdaftar | `resources/views/owner/auth/forgot-password.blade.php`, `password-reset-success.blade.php`, `OwnerPasswordResetController`, `forgot-password.css/js` |
| Hasil reset password | Halaman mandiri tanpa form, ikon/status berhasil, tombol kembali login Owner, panel visual yang konsisten dengan login | Route `owner.password.success`; reset sukses mengarahkan ke halaman ini | `resources/views/owner/auth/password-reset-success.blade.php`, `forgot-password.css` |
| Dashboard Owner | Sapaan, kartu jumlah karyawan aktif dan pengajuan (Izin, Cuti, Lembur, Reimbursement), grafik hadir/tidak hadir dengan pilihan hari ini/7 hari/30 hari, legenda, tabel aktivitas terbaru, pagination | Saat ini statistik, chart, dan aktivitas dihitung dari array contoh di `routes/owner.php`, bukan query tabel presensi/pengajuan | `dashboard.blade.php`, `dashboard.css/js` |
| Pemantauan presensi | Kartu statistik total/hadir/tidak hadir/terlambat yang dapat menjadi filter, pencarian, filter tanggal, tabel karyawan/status/waktu, tombol menuju riwayat | Saat ini sumber utamanya `$ownerEmployeeSamples` dan `$ownerAttendanceSamples` di `routes/owner.php` | `presensi.blade.php`, `presensi.css/js` |
| Riwayat presensi | Identitas karyawan, filter rentang tanggal, tabel catatan, keadaan data kosong | Saat ini record memakai data contoh yang disediakan route Owner | `riwayat-presensi.blade.php`, `riwayat-presensi.css/js` |
| Data karyawan | Pencarian, filter status, tabel identitas/jabatan/email/kantor/status, detail, navigasi halaman | Saat ini `$ownerEmployeeSamples` di `routes/owner.php` | `data-karyawan.blade.php`, `karyawan.css/js` |
| Detail karyawan | Ringkasan profil, informasi, dokumen pendukung, aksi dokumen/preview | Route mencari data dari array contoh. Preview dokumen halaman ini memang memakai aset contoh di `public/owner/documents/dummy/`; bukan dokumen asli karyawan | `detail-karyawan.blade.php`, `detail-karyawan.css/js` |
| Pengajuan (Izin/Cuti/Lembur/Reimbursement) | Satu tampilan daftar bertipe, pencarian, filter bulan, status/kantor, detail dalam modal, informasi pengajuan, pratinjau lampiran dengan zoom dan penyesuaian, tombol tutup | Isi dan lampiran dibentuk dari `$ownerSubmissionPages` statis di `routes/owner.php`; belum tersambung ke tabel pengajuan sebagai data langsung | `pengajuan.blade.php`, `pengajuan.css/js`, beberapa gambar contoh di `public/owner/documents/` |
| Kelola Admin | Tabel nama, ID fingerprint, jabatan, email, status; cari/filter status; tombol detail dan hapus; modal konfirmasi hapus; notifikasi | Daftar berasal dari query `users` ber-role admin, dengan relasi karyawan/registrasi biometrik | `kelola-admin.blade.php`, `kelola-admin.css`, `admin.js`, `AdminAccountController` |
| Tambah Admin | Wizard 4 langkah: biodata; pasfoto/KTP/KK; kredensial + ID-Slot; review/konfirmasi; halaman sukses; preview dokumen; validasi dan tampilan progres; alamat opsional | Finalisasi melalui endpoint Owner; transaksi membuat `users` role admin, profil `karyawan`, registrasi biometrik pending, dan file pada disk privat `owner_documents` | `tambah-admin.blade.php`, `tambah-admin.css/js`, `AdminAccountController` |
| Detail Admin | Ringkasan, biodata/akun/status, daftar dokumen, preview popup, unduh, tambah/ganti file, modal konfirmasi aktivasi/nonaktivasi, pesan hasil | Data akun dari `users`; fingerprint dan dokumen dari relasi/tabel `karyawan`, `registrasi_biometrik`, `admin_documents`; dokumen melalui disk privat | `detail-admin.blade.php`, `detail-admin.css/js`, `AdminDocumentController`, route detail di `routes/owner.php` |
| Hapus Admin | Tombol tempat sampah di daftar dan modal konfirmasi; operasi permanen | Controller menonaktifkan dan menghapus akun admin, mencabut token, mengarsipkan/memutus relasi profil karyawan agar riwayat presensi bertahan | Modal di `kelola-admin.blade.php`, `admin.js`, `AdminAccountController::destroy` |
| Profil Owner | Kartu identitas, edit biodata, email login baca-saja, nomor dengan prefix +62, alamat, foto profil yang muncul saat edit, notifikasi feedback, perubahan password dengan mata/kekuatan/cocok | Data `users`; foto di disk privat dan kolom `profil_foto_path`; password saat ini diverifikasi dan password baru di-hash model | `kelola-profil.blade.php`, `kelola-profil.css/js`, `ProfileController` |
| Logout | Ikon keluar di sidebar, dialog konfirmasi dengan tombol batal/keluar | POST `/logout` dengan middleware autentikasi dan CSRF | `sidebar.blade.php`, `logout-confirm.css/js`, logout controller bersama |

## Backend dan perlindungan yang sudah ada

- Route privat Owner memakai `EnsureOwnerAuthenticated`, yang hanya mengizinkan Owner aktif dan menonaktifkan cache browser pada halaman privat.
- Beberapa controller memeriksa ulang `canAccessOwnerPanel()`; validasi input dan pembatasan percobaan ada pada aksi sensitif.
- Tambah Admin dan penggantian dokumen menggunakan transaksi/cleanup file ketika operasi database gagal.
- Dokumen Admin disimpan pada disk privat `owner_documents`, bukan URL publik langsung. Endpoint lihat dan unduh memeriksa Owner, role admin, lokasi path, serta keberadaan file.
- Penghapusan admin mempertahankan riwayat data presensi dengan mengarsipkan relasi terkait sebelum menghapus akun.
- Pemulihan password memakai hash token, waktu kedaluwarsa, rate limit, dan respons generik untuk mencegah enumerasi email.

## Catatan sebelum refactor

1. Pertahankan tampilan tiap halaman, palet warna, bentuk kartu/tombol/badge, responsivitas, status aktif/nonaktif, popup, dan transisi wizard. Ini bagian dari persyaratan, bukan pekerjaan desain ulang.
2. Jangan menyamakan data simulasi dengan fitur backend yang sudah terhubung. Dashboard, presensi, riwayat, daftar/detail karyawan, dan pengajuan masih memakai array sampel. Kelola Admin, tambah/detail Admin, Profil, dan reset password memakai alur database/mail nyata menurut kode.
3. Perubahan autentikasi dan model `User` adalah area bersama dengan Admin; sentuh hanya bila perlu dan tinjau dampaknya untuk kedua role.
4. Konfigurasi Vite/Tailwind serta penggunaan Livewire Owner perlu diisolasi supaya CSS/JS dan komponen Admin tidak berubah.
5. Sebelum migrasi tiap halaman, buat catatan perilaku visual dan interaksi, lalu cocokkan hasil akhir dengan baseline ini.
6. Log lokal yang sempat diperiksa mencatat migrasi `admin_documents` gagal membuat foreign key ke `users.id` (`SQLSTATE 1215`). Status database saat ini belum diperiksa ulang, jadi sebelum mengandalkan tabel fallback dokumen tersebut, pastikan migrasinya sudah berhasil pada database target.

## Status pemeriksaan

Inventaris ini dibuat dari pembacaan route, Blade, controller, model, aset, dan konfigurasi. Ini bukan hasil pengujian semua alur di browser; status berjalan harus dikonfirmasi lagi saat refactor diuji halaman demi halaman.
