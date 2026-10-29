<?php

use Illuminate\Support\Facades\Route;

Route::get('/test-connection', function () {
    return response()->json([
        'success' => true,
        'message' => 'API Presensi Pintar berhasil terhubung!',
    ]);
});
