<?php

use Illuminate\Support\Facades\Route;

Route::get('/test-connection', function () {
    return response()->json([
        'success' => true,
        'message' => 'API Presensi Pintar berhasil terhubung!',
    ]);
});

Route::prefix('v1/mobile')
    ->name('api.mobile.')
    ->group(__DIR__.'/api/mobile.php');

Route::prefix('v1/device')
    ->name('api.device.')
    ->group(__DIR__.'/api/device.php');