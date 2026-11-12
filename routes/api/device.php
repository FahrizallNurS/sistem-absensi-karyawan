<?php

use App\Http\Controllers\Api\Device\AttendanceController;
use App\Http\Controllers\Api\Device\EnrollmentController;
use App\Http\Controllers\Api\Device\WifiController;
use App\Http\Middleware\VerifyDeviceKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:60,1', VerifyDeviceKey::class])->group(function (): void {
    // Pendaftaran sidik jari
    Route::get('enrollments/{slot}', [EnrollmentController::class, 'show'])
        ->where('slot', '[0-9]{1,5}')
        ->name('enrollments.show');

    Route::post('enrollments/{slot}/complete', [EnrollmentController::class, 'complete'])
        ->where('slot', '[0-9]{1,5}')
        ->name('enrollments.complete');

    // Presensi
    Route::post('attendances', [AttendanceController::class, 'store'])
        ->name('attendances.store');

    // Konfigurasi WiFi. Batas lebih ketat dan memakai prefix 'wifi' supaya hitungannya
    // terpisah dari throttle presensi (tanpa prefix, keduanya berbagi satu counter per IP).
    Route::middleware('throttle:10,1,wifi')->group(function (): void {
        Route::get('wifi', [WifiController::class, 'show'])
            ->name('wifi.show');

        Route::put('wifi', [WifiController::class, 'update'])
            ->name('wifi.update');
    });
});