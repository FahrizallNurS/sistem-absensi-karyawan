<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/uji-livewire', 'pages::uji-livewire');

//dasboard admin
Route::livewire('/admin/dashboard', 'pages::admin.dashboard')
    ->name('admin.dashboard');