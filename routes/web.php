<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Middleware\EnsureActiveAdmin;
use App\Livewire\Auth\Login as AuthLogin;
use App\Livewire\Admin\Dashboard\Index as DashboardIndex;
use App\Livewire\Admin\Karyawan\Create as KaryawanCreate;
use App\Livewire\Admin\Karyawan\Index as KaryawanIndex;
use App\Livewire\Admin\Karyawan\Show as KaryawanShow;
use App\Livewire\Admin\Karyawan\WorkScheduleEditor;
use App\Livewire\Admin\Karyawan\WorkSchedules;
use App\Livewire\Admin\Pengajuan\Index as PengajuanIndex;
use App\Livewire\Admin\Pengajuan\Show as PengajuanShow;
use App\Livewire\Admin\Presensi\History as PresensiHistory;
use App\Livewire\Admin\Presensi\Index as PresensiIndex;
use App\Livewire\Admin\Presensi\LocationEditor as PresensiLocationEditor;
use App\Livewire\Admin\Presensi\Locations as PresensiLocations;
use App\Livewire\Admin\Profil\Index as ProfilIndex;
use App\Livewire\Admin\Rekap\Daily as RekapDaily;
use App\Livewire\Admin\Rekap\Monthly as RekapMonthly;
use App\Livewire\Admin\Rekap\Overtime as RekapOvertime;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\RecapExportController;

// Halaman login publik.
Route::livewire('/login', AuthLogin::class)
    ->name('login');

// Logout hanya boleh menggunakan POST.
Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

// Arahkan root ke dashboard.
// Middleware dashboard akan menangani pengunjung yang belum login.
Route::redirect('/', '/admin/dashboard');

// Semua halaman Admin wajib diautentikasi dan diotorisasi.
Route::middleware([
    'auth',
    EnsureActiveAdmin::class,
])->group(function (): void {

    // Dashboard
    Route::livewire(
        '/admin/dashboard',
        DashboardIndex::class
    )->name('admin.dashboard');

    // Daftar Karyawan
    Route::livewire(
        '/admin/karyawan',
        KaryawanIndex::class
    )->name('admin.karyawan.index');

    // Pengaturan Jam Kerja
    Route::livewire(
        '/admin/karyawan/jam-kerja',
        WorkSchedules::class
    )->name('admin.karyawan.work-schedules.index');

    Route::livewire(
        '/admin/karyawan/jam-kerja/tambah',
        WorkScheduleEditor::class
    )->name('admin.karyawan.work-schedules.create');

    Route::livewire(
        '/admin/karyawan/jam-kerja/{schedule}/edit',
        WorkScheduleEditor::class
    )
        ->whereNumber('schedule')
        ->name('admin.karyawan.work-schedules.edit');

    // Tambah Karyawan
    Route::livewire(
        '/admin/karyawan/tambah',
        KaryawanCreate::class
    )->name('admin.karyawan.create');

    // Detail Karyawan
    Route::livewire(
        '/admin/karyawan/{employee}',
        KaryawanShow::class
    )
        ->whereNumber('employee')
        ->name('admin.karyawan.show');

    // Monitoring Presensi
    Route::livewire(
        '/admin/presensi',
        PresensiIndex::class
    )->name('admin.presensi.index');

    // Riwayat Presensi Karyawan
    Route::livewire(
        '/admin/presensi/{employee}/riwayat',
        PresensiHistory::class
    )
        ->whereNumber('employee')
        ->name('admin.presensi.history');

    // Lokasi Kantor
    Route::livewire(
        '/admin/presensi/lokasi',
        PresensiLocations::class
    )->name('admin.presensi.locations');

    Route::livewire(
        '/admin/presensi/lokasi/tambah',
        PresensiLocationEditor::class
    )->name('admin.presensi.locations.create');

    Route::livewire(
        '/admin/presensi/lokasi/{location}/edit',
        PresensiLocationEditor::class
    )
        ->whereNumber('location')
        ->name('admin.presensi.locations.edit');

    // Daftar Pengajuan
    Route::livewire(
        '/admin/pengajuan',
        PengajuanIndex::class
    )->name('admin.pengajuan.index');

    // Tinjau Cuti
    Route::livewire(
        '/admin/pengajuan/cuti/{submission}',
        PengajuanShow::class
    )
        ->whereNumber('submission')
        ->name('admin.pengajuan.cuti.show');

    // Tinjau Izin
    Route::livewire(
        '/admin/pengajuan/izin/{submission}',
        PengajuanShow::class
    )
        ->whereNumber('submission')
        ->name('admin.pengajuan.izin.show');

    // Tinjau Lembur
    Route::livewire(
        '/admin/pengajuan/lembur/{submission}',
        PengajuanShow::class
    )
        ->whereNumber('submission')
        ->name('admin.pengajuan.lembur.show');

    // Tinjau Reimbursement
    Route::livewire(
        '/admin/pengajuan/reimbursement/{submission}',
        PengajuanShow::class
    )
        ->whereNumber('submission')
        ->name('admin.pengajuan.reimbursement.show');

    // Rekap: arahkan ke tab pertama.
    Route::redirect('/admin/rekap', '/admin/rekap/harian')
        ->name('admin.rekap.index');

    // Rekap Harian
    Route::livewire(
        '/admin/rekap/harian',
        RekapDaily::class
    )->name('admin.rekap.daily');

    // Rekap Bulanan
    Route::livewire(
        '/admin/rekap/bulanan',
        RekapMonthly::class
    )->name('admin.rekap.monthly');

    // Rekap Lembur
    Route::livewire(
        '/admin/rekap/lembur',
        RekapOvertime::class
    )->name('admin.rekap.overtime');

    // Export PDF Rekap (harian, bulanan, lembur)
    Route::get(
        '/admin/rekap/{report}/export',
        RecapExportController::class
    )->name('admin.rekap.export');

    // Profil Admin
    // Profil Admin
    Route::livewire(
        '/admin/profil',
        ProfilIndex::class
    )->name('admin.profil.index');
});

require __DIR__ . '/karyawan.php';

if (app()->environment('local')) {
    require __DIR__ . '/dev.php';
}
