<?php

use App\Http\Middleware\EnsureActiveKaryawan;
use App\Livewire\Karyawan\Beranda\Index as BerandaIndex;
use App\Livewire\Karyawan\Pengajuan\Cuti;
use App\Livewire\Karyawan\Pengajuan\Izin;
use App\Livewire\Karyawan\Pengajuan\Lembur;
use App\Livewire\Karyawan\Pengajuan\Reimbursement;
use App\Livewire\Karyawan\Profil\Index as ProfilIndex;
use App\Livewire\Karyawan\Rekap\Index as RekapIndex;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth',
    EnsureActiveKaryawan::class,
])->prefix('karyawan')->name('karyawan.')->group(function (): void {

    // Beranda (sekaligus Presensi Hari Ini)
    Route::livewire('/beranda', BerandaIndex::class)
        ->name('beranda.index');

    // Rekap Presensi
    Route::livewire('/rekap', RekapIndex::class)
        ->name('rekap.index');

    // Pengajuan
    Route::livewire('/pengajuan/izin', Izin::class)
        ->name('pengajuan.izin');

    Route::livewire('/pengajuan/cuti', Cuti::class)
        ->name('pengajuan.cuti');

    Route::livewire('/pengajuan/lembur', Lembur::class)
        ->name('pengajuan.lembur');

    Route::livewire('/pengajuan/reimbursement', Reimbursement::class)
        ->name('pengajuan.reimbursement');

    // Profil
    Route::livewire('/profil', ProfilIndex::class)
        ->name('profil.index');
});