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
- Sebagian besar halaman masih memakai CSS terpisah di `public/owner/css/`; Dashboard, Pemantauan Presensi, Riwayat Presensi, data/detail karyawan, Pengajuan, Kelola Admin, Detail Admin, dan Profil Owner memakai utility Tailwind pada `resources/css/owner.css` dengan interaksi Livewire.
- Tailwind CSS 4 tercantum di `package.json` dan plugin Vite ada di `vite.config.js`. Dashboard, Pemantauan Presensi, Riwayat Presensi, data/detail karyawan, Pengajuan, Kelola Admin, Detail Admin, dan Profil Owner memakai route Livewire full-page. Halaman Owner lainnya masih memakai Blade/controller/closure serta JavaScript.

## Inventaris halaman dan fitur

| Halaman/fungsi | UI dan interaksi yang sudah ada | Data dan backend saat ini | Aset utama |
|---|---|---|---|
| Login Owner | Mode login Owner/Admin, field email dan password, tombol lihat password, Ingat saya, tautan lupa password yang hanya muncul di mode Owner, pesan validasi | Livewire bersama; pemeriksaan role aktif, rate limit, session regeneration | `resources/views/livewire/auth/login.blade.php`, `public/owner/css/login.css`, `public/owner/js/login.js` |
| Lupa password Owner | Form email, kirim kode, input kode 6 digit, ganti email, kirim ulang, password baru + tombol mata, indikator kekuatan, indikator konfirmasi cocok, pesan feedback yang menghilang, tombol kembali login | Livewire mengendalikan alur; layanan bersama mengirim kode lewat mail, menyimpan hash di `password_reset_tokens`, menerapkan masa berlaku 10 menit/rate limit, dan memberi respons generik untuk email yang tidak terdaftar | `app/Livewire/Owner/Auth/ForgotPassword.php`, `resources/views/livewire/owner/auth/forgot-password.blade.php`, `OwnerPasswordResetService`, `OwnerPasswordResetController`, `forgot-password.css` |
| Hasil reset password | Halaman mandiri tanpa form, ikon/status berhasil, tombol kembali login Owner, panel visual yang konsisten dengan login | Route `owner.password.success`; reset sukses mengarahkan ke halaman ini | `resources/views/owner/auth/password-reset-success.blade.php`, `forgot-password.css` |
| Dashboard Owner | Sapaan memakai nama Owner dari akun aktif, kartu statistik, grafik hadir/tidak hadir dengan pilihan hari ini/7 hari/30 hari, legenda, tabel aktivitas terbaru, pagination server-side Livewire | Tetap memakai fixture bersama Owner; komponen Livewire mengolah statistik/aktivitas/grafik. Data historis 7/30 hari belum tersedia | Route Livewire `owner.dashboard`, `app/Livewire/Owner/Dashboard/Index.php`, `livewire/owner/dashboard/index.blade.php`, `resources/data/owner-panel-samples.php`, `resources/css/owner.css` |
| Pemantauan presensi | Kartu statistik total/hadir/tidak hadir/terlambat yang dapat menjadi filter, pencarian, filter tanggal, tabel karyawan/status/waktu, tombol menuju riwayat | Fixture simulasi pada `resources/data/owner-panel-samples.php`; filter dan pagination ditangani Livewire | Route Livewire `owner.presensi`, `app/Livewire/Owner/Attendance/Index.php`, `livewire/owner/attendance/index.blade.php`, `resources/css/owner.css` |
| Riwayat presensi | Identitas karyawan, filter rentang tanggal, status, reset filter, tabel catatan, keadaan data kosong, pagination | Fixture simulasi pada `resources/data/owner-panel-samples.php`; filter dan pagination ditangani Livewire | Route Livewire `owner.presensi.riwayat`, `app/Livewire/Owner/Attendance/History.php`, `livewire/owner/attendance/history.blade.php`, `resources/css/owner.css` |
| Data karyawan | Pencarian, filter status, tabel identitas/jabatan/email/kantor/status, detail, navigasi halaman | Fixture `resources/data/owner-panel-samples.php`; filter dan pagination ditangani komponen Livewire | Route Livewire `owner.karyawan`, `app/Livewire/Owner/Employee/Index.php`, `livewire/owner/employee/index.blade.php`, `resources/css/owner.css` |
| Detail karyawan | Ringkasan profil, informasi, dokumen pendukung, aksi lihat/unduh dan popup preview | Komponen Livewire mencari data pada fixture `resources/data/owner-panel-samples.php`; preview tetap memakai aset contoh di `public/owner/documents/dummy/`, bukan dokumen asli karyawan | Route Livewire `owner.karyawan.detail`, `app/Livewire/Owner/Employee/Detail.php`, `livewire/owner/employee/detail.blade.php`, `resources/css/owner.css` |
| Pengajuan (Izin/Cuti/Lembur/Reimbursement) | Satu tampilan daftar bertipe, pencarian, filter bulan/status, detail dalam modal, informasi pengajuan, pratinjau lampiran dengan zoom dan penyesuaian, tombol tutup | Fixture simulasi `resources/data/owner-panel-samples.php`; belum tersambung ke tabel pengajuan sebagai data langsung | Route Livewire `owner.pengajuan`, `app/Livewire/Owner/Submission/Index.php`, `livewire/owner/submission/index.blade.php`, `resources/css/owner.css`; lampiran contoh di `public/owner/documents/` |
| Kelola Admin | Tabel nama, ID fingerprint, jabatan, email, status; pencarian/filter status; pagination; tombol detail dan hapus; modal konfirmasi hapus; notifikasi | Daftar dan filter berasal dari query database `users` ber-role admin beserta relasi karyawan/registrasi biometrik; penghapusan tetap melalui `AdminAccountController` | Route Livewire `owner.admin`, `app/Livewire/Owner/Admin/Index.php`, `livewire/owner/admin/index.blade.php`, `resources/css/owner.css`, `AdminAccountController` |
| Tambah Admin | Wizard Livewire 4 langkah: biodata; pasfoto/KTP/KK; kredensial + ID-Slot; review/konfirmasi; halaman sukses; preview dokumen; validasi dan tampilan progres; draft biodata tersimpan di sesi, alamat opsional | Finalisasi memakai layanan bersama dan transaksi membuat `users` role admin, profil `karyawan`, registrasi biometrik pending, dan file pada disk privat `owner_documents`; endpoint JSON lama tetap tersedia | `app/Livewire/Owner/Admin/Create.php`, `livewire/owner/admin/create.blade.php`, `CreateAdminAccount`, `AdminAccountController` |
| Detail Admin | Ringkasan, biodata/akun/status, daftar dokumen, preview popup, unduh, tambah/ganti file, modal konfirmasi aktivasi/nonaktivasi, reset password dengan konfirmasi, pesan hasil | Data akun dari `users`; fingerprint dan dokumen dari `karyawan` dan `registrasi_biometrik`; dokumen melalui disk privat | Route Livewire `owner.admin.detail`, `app/Livewire/Owner/Admin/Detail.php`, `livewire/owner/admin/detail.blade.php`, `resources/css/owner.css`, `AdminDocumentController` |
| Hapus Admin | Tombol tempat sampah di daftar dan modal konfirmasi; operasi permanen | Controller menonaktifkan dan menghapus akun admin, mencabut token, mengarsipkan/memutus relasi profil karyawan agar riwayat presensi bertahan | Tombol/modal pada `livewire/owner/admin/index.blade.php`, `app/Livewire/Owner/Admin/Index.php`, `AdminAccountController::destroy` |
| Profil Owner | Kartu identitas, edit biodata, email login baca-saja, nomor dengan prefix +62, alamat, foto profil yang hanya tampil saat edit, notifikasi feedback sementara, perubahan password dengan tombol mata/indikator kekuatan/indikator kecocokan | Data `users`; foto di disk privat dan kolom `profil_foto_path`; Livewire memvalidasi password saat ini dan model meng-hash password baru; endpoint foto privat tetap dilayani controller | Route Livewire `owner.profil`, `app/Livewire/Owner/Profile/Index.php`, `livewire/owner/profile/index.blade.php`, `resources/css/owner.css`, `ProfileController::photo` |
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
6. Tabel `admin_documents` sudah tidak menjadi sumber dokumen Admin. Dokumen disimpan pada disk privat dan path-nya berada di kolom dokumen tabel `karyawan`. Migrasi lama yang membuat tabel tersebut dibuat no-op; migrasi `2026_11_12_000000_drop_admin_documents_table.php` memindahkan path yang ada lalu menghapus tabel. Pastikan migrasi ini sudah diterapkan pada setiap database target sebelum deployment.

## Status pemeriksaan

Inventaris ini dibuat dari pembacaan route, Blade, controller, model, aset, dan konfigurasi. Alur Kelola Admin (daftar, tambah, detail, dokumen, ubah status, reset password, dan hapus) sudah dicoba pengguna di browser lokal dan dilaporkan berjalan baik pada 12 November 2026. Refactor Profil Owner dan Lupa Password Owner ke Livewire sudah diterapkan; alur keduanya perlu dicoba pengguna di browser lokal. Modul lain belum dinyatakan terverifikasi melalui uji browser pada sesi ini.
