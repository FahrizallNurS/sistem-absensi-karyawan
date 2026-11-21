<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Hanya dimuat saat APP_ENV=local (lihat routes/web.php).
Route::get('/dev/login-karyawan', function () {
    $user = User::query()
        ->where('role', User::ROLE_KARYAWAN)
        ->where('is_active', true)
        ->whereHas('karyawan')
        ->first();

    abort_if($user === null, 404, 'Belum ada karyawan aktif. Jalankan seeder dulu.');

    Auth::login($user);
    request()->session()->regenerate();

    return redirect()->route('karyawan.beranda.index');
})->name('dev.login-karyawan');
