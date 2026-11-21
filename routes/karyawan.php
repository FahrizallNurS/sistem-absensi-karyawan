<?php

use App\Http\Middleware\EnsureActiveKaryawan;
use App\Livewire\Karyawan\Beranda\Index as BerandaIndex;
use App\Livewire\Karyawan\Pengajuan\Create as PengajuanCreate;
use App\Livewire\Karyawan\Pengajuan\Index as PengajuanIndex;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Khusus testing di laptop (otomatis nonaktif saat APP_ENV=production)
if (app()->environment('local')) {
    Route::get('/dev/login-karyawan', function () {
        $user = User::where('role', User::ROLE_KARYAWAN)
            ->where('is_active', true)
            ->first();

        if (! $user) {
            $user = new User();
            $user->nama = 'Karyawan Testing';
            $user->email = 'karyawan.test@presensi.local';
            $user->password = bcrypt('password');
            $user->role = User::ROLE_KARYAWAN;
            $user->is_active = true;
            $user->save();
        }

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->route('karyawan.pengajuan.index');
    })->name('dev.login-karyawan');
}

Route::middleware([
    'auth',
    EnsureActiveKaryawan::class,
])->prefix('karyawan')->name('karyawan.')->group(function (): void {

    // Beranda (sekaligus Presensi Hari Ini)
    Route::livewire('/beranda', BerandaIndex::class)
        ->name('beranda.index');

    // Pengajuan
    Route::livewire('/pengajuan', PengajuanIndex::class)
        ->name('pengajuan.index');

    Route::livewire('/pengajuan/buat', PengajuanCreate::class)
        ->name('pengajuan.create');
});