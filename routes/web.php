<?php

use App\Livewire\Admin\Karyawan\Create as KaryawanCreate;
use App\Livewire\Admin\Karyawan\Index as KaryawanIndex;
use App\Livewire\Admin\Karyawan\Show as KaryawanShow;
use App\Livewire\Admin\Presensi\History as PresensiHistory;
use App\Livewire\Admin\Presensi\Index as PresensiIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/dashboard');

Route::livewire(
    '/uji-livewire',
    'pages::uji-livewire'
);

Route::livewire(
    '/admin/dashboard',
    'pages::admin.dashboard'
)->name('admin.dashboard');

Route::livewire(
    '/admin/karyawan',
    KaryawanIndex::class
)->name('admin.karyawan.index');

// Wizard pendaftaran karyawan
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

// Riwayat Presensi
Route::livewire(
    '/admin/presensi/{employee}/riwayat',
    PresensiHistory::class
)->whereNumber('employee')->name('admin.presensi.history');