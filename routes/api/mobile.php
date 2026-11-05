<?php

use App\Http\Controllers\Api\Mobile\Attendance\AttendanceController;
use App\Http\Controllers\Api\Mobile\AuthController;
use App\Http\Controllers\Api\Mobile\Profile\PasswordController;
use App\Http\Controllers\Api\Mobile\Profile\ProfileController;
use App\Http\Middleware\EnsureMobileAccess;
use Illuminate\Support\Facades\Route;

// ---------- PUBLIK (belum punya token) ----------
Route::post('auth/login', [AuthController::class, 'login'])
    ->name('auth.login')
    ->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', EnsureMobileAccess::class])->group(function (): void {
    Route::get('me', [AuthController::class, 'me'])->name('me');

    // Ubah nama, email, no_hp, alamat. Password TIDAK lewat sini.
    Route::patch('me', [ProfileController::class, 'update'])->name('me.update');

    // Ubah password: wajib password lama, maksimal 5x per menit per akun.
    Route::put('me/password', [PasswordController::class, 'update'])
        ->name('me.password.update')
        ->middleware('throttle:5,1,ubah-password');

    // Foto profil: lihat & ganti
    Route::get('me/photo', [ProfileController::class, 'photo'])->name('me.photo.show');
    Route::post('me/photo', [ProfileController::class, 'updatePhoto'])->name('me.photo.update');

    Route::get('attendance/today', [AttendanceController::class, 'today'])
        ->name('attendance.today');

    Route::post('attendance/location-check', [AttendanceController::class, 'locationCheck'])
        ->name('attendance.location-check')
        ->middleware('throttle:60,1');

    Route::post('attendance', [AttendanceController::class, 'store'])
        ->name('attendance.store')
        ->middleware('throttle:30,1');

    // Riwayat Presensi
    Route::get('attendance/history', [AttendanceController::class, 'history'])
        ->name('attendance.history');

    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
});
