
<?php

use App\Livewire\Admin\Karyawan\Index as KaryawanIndex;
use App\Livewire\Admin\Karyawan\Show as KaryawanShow;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Halaman pengujian Livewire.
Route::livewire(
    '/uji-livewire',
    'pages::uji-livewire'
);

// Dashboard Admin.
Route::livewire(
    '/admin/dashboard',
    'pages::admin.dashboard'
)->name('admin.dashboard');

// Daftar Karyawan.
Route::livewire(
    '/admin/karyawan',
    KaryawanIndex::class
)->name('admin.karyawan.index');

// Detail Karyawan.
Route::livewire(
    '/admin/karyawan/{employee}',
    KaryawanShow::class
)
    ->whereNumber('employee')
    ->name('admin.karyawan.show');
