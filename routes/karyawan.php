<?php

use App\Http\Middleware\EnsureActiveKaryawan;
use App\Livewire\Karyawan\Beranda\Index as BerandaIndex;
use App\Livewire\Karyawan\Pengajuan\Create as PengajuanCreate;
use App\Livewire\Karyawan\Profil\Index as ProfilIndex;
use App\Livewire\Karyawan\Riwayat\Index as RiwayatIndex;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth',
    EnsureActiveKaryawan::class,
])->prefix('karyawan')->name('karyawan.')->group(function (): void {

    Route::redirect('/', '/karyawan/beranda');

    // Beranda (sekaligus Presensi Hari Ini)
    Route::livewire('/beranda', BerandaIndex::class)
        ->name('beranda.index');

    // Riwayat & Rekap Presensi
    Route::livewire('/riwayat', RiwayatIndex::class)
        ->name('riwayat.index');

    // Arahkan route placeholder Pengajuan ke Beranda; popup pengajuan tetap dibuka dari navigasi.
    Route::redirect('/pengajuan', '/karyawan/beranda')
        ->name('pengajuan.index');

    Route::livewire('/pengajuan/buat', PengajuanCreate::class)
        ->name('pengajuan.create');

    Route::livewire('/profil', ProfilIndex::class)
        ->name('profil.index');

    // TODO: daftarkan saat komponennya sudah dibuat:
    //  - karyawan.pengajuan.show  (Show, whereIn type + whereNumber submission)
});
