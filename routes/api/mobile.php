<?php

use App\Http\Controllers\Api\Mobile\Attendance\AttendanceController;
use App\Http\Controllers\Api\Mobile\AuthController;
use App\Http\Controllers\Api\Mobile\Profile\PasswordController;
use App\Http\Controllers\Api\Mobile\Profile\ProfileController;
use App\Http\Controllers\Api\Mobile\Submission\CutiController;
use App\Http\Controllers\Api\Mobile\Submission\IzinController;
use App\Http\Controllers\Api\Mobile\Submission\LemburController;
use App\Http\Controllers\Api\Mobile\Submission\ReimbursementController;
use App\Http\Controllers\Api\Mobile\Submission\SubmissionController;
use App\Http\Controllers\Api\Mobile\Notification\NotificationController;
use App\Http\Controllers\Api\Mobile\Notification\DeviceTokenController;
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

    Route::post('pengajuan/izin', [IzinController::class, 'store'])
        ->name('pengajuan.izin.store')
        ->middleware('throttle:20,1');

    Route::post('pengajuan/cuti', [CutiController::class, 'store'])
        ->name('pengajuan.cuti.store')
        ->middleware('throttle:20,1');

    Route::post('pengajuan/lembur', [LemburController::class, 'store'])
        ->name('pengajuan.lembur.store')
        ->middleware('throttle:20,1');

    Route::post('pengajuan/reimbursement', [ReimbursementController::class, 'store'])
        ->name('pengajuan.reimbursement.store')
        ->middleware('throttle:20,1');

    Route::get('pengajuan/options', [SubmissionController::class, 'options'])
        ->name('pengajuan.options');

    Route::get('pengajuan', [SubmissionController::class, 'index'])
        ->name('pengajuan.index');

    Route::get('pengajuan/reimbursement/{id}/bukti-transfer', [
        SubmissionController::class,
        'buktiTransfer',
    ])
        ->whereNumber('id')
        ->name('pengajuan.reimbursement.bukti-transfer');

    Route::get('pengajuan/{jenis}/{id}/lampiran', [
        SubmissionController::class,
        'lampiran',
    ])
        ->whereIn('jenis', ['cuti', 'izin', 'lembur', 'reimbursement'])
        ->whereNumber('id')
        ->name('pengajuan.lampiran');

    Route::get('pengajuan/{jenis}/{id}', [SubmissionController::class, 'show'])
        ->whereIn('jenis', ['cuti', 'izin', 'lembur', 'reimbursement'])
        ->whereNumber('id')
        ->name('pengajuan.show');

    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

    Route::get('notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])
        ->name('notifications.unread-count');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])
        ->name('notifications.read-all');
    Route::patch('notifications/{id}/read', [NotificationController::class, 'read'])
        ->whereUuid('id')
        ->name('notifications.read');

    Route::put('device-tokens', [DeviceTokenController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('device-tokens.store');
    Route::delete('device-tokens', [DeviceTokenController::class, 'destroy'])
        ->middleware('throttle:20,1')
        ->name('device-tokens.destroy');
});
