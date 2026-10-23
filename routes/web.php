<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/uji-livewire', 'pages::uji-livewire');

//dasboard admin
Route::livewire('/admin/dashboard', 'pages::admin.dashboard')
    ->name('admin.dashboard');

//manajemen karyawan
Route::livewire(
    '/admin/karyawan',
    \App\Livewire\Admin\Karyawan\Index::class
)->name('admin.karyawan.index');