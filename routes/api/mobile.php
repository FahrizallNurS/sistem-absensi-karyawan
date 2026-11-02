<?php

use App\Http\Controllers\Api\Mobile\AuthController;
use App\Http\Middleware\EnsureMobileAccess;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', [AuthController::class, 'login'])
    ->name('auth.login')
    ->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', EnsureMobileAccess::class])->group(function (): void {
    Route::get('me', [AuthController::class, 'me'])->name('me');
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
});
