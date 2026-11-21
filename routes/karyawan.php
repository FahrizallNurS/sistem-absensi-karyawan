<?php

use App\Http\Middleware\EnsureActiveKaryawan;
use App\Livewire\Karyawan\Beranda\Index as BerandaIndex;
use App\Livewire\Karyawan\Pengajuan\Create as PengajuanCreate;
use App\Livewire\Karyawan\Pengajuan\Index as PengajuanIndex;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth',
    EnsureActiveKaryawan::class,
])->prefix('karyawan')->name('karyawan.')->group(function (): void {

    Route::redirect('/', '/karyawan/beranda');

    // Beranda (sekaligus Presensi Hari Ini)
    Route::livewire('/beranda', BerandaIndex::class)
        ->name('beranda.index');

    // Pengajuan (4 jenis lewat modal: cuti, izin, lembur, reimbursement)
    Route::livewire('/pengajuan', PengajuanIndex::class)
        ->name('pengajuan.index');

    Route::livewire('/pengajuan/buat', PengajuanCreate::class)
        ->name('pengajuan.create');

    // TODO: daftarkan saat komponennya sudah dibuat:
    //  - karyawan.pengajuan.show  (Show, whereIn type + whereNumber submission)
    //  - karyawan.rekap.index     (Rekap\Index)
    //  - karyawan.profil.index    (Profil\Index)
});
