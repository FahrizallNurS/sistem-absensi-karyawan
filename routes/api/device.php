<?php

use App\Http\Controllers\Api\Device\AttendanceController;
use App\Http\Controllers\Api\Device\EnrollmentController;
use App\Http\Middleware\VerifyDeviceKey;
use Illuminate\Support\Facades\Route;

// throttle di depan supaya tebak-tebakan kunci ikut dibatasi.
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
});