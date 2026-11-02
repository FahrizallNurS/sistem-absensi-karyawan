<?php

use App\Http\Controllers\Api\Mobile\AuthController;
use App\Http\Controllers\Api\Mobile\ProfileController;
use App\Http\Middleware\EnsureMobileAccess;
use Illuminate\Support\Facades\Route;

// ---------- PUBLIK (belum punya token) ----------
Route::post('auth/login', [AuthController::class, 'login'])
    ->name('auth.login')
    ->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', EnsureMobileAccess::class])->group(function (): void {
    Route::get('me', [AuthController::class, 'me'])->name('me');

    // Ubah nama, email, no_hp, alamat, password
    Route::patch('me', [ProfileController::class, 'update'])->name('me.update');

    // Foto profil: lihat & ganti
    Route::get('me/photo', [ProfileController::class, 'photo'])->name('me.photo.show');
    Route::post('me/photo', [ProfileController::class, 'updatePhoto'])->name('me.photo.update');

    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
});