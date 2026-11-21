<?php

use App\Http\Middleware\EnsureActiveKaryawan;
use App\Livewire\Karyawan\Pengajuan\Create as PengajuanCreate;
use App\Livewire\Karyawan\Pengajuan\Index as PengajuanIndex;
use App\Livewire\Karyawan\Pengajuan\Show as PengajuanShow;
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
])->group(function (): void {
    Route::livewire('/karyawan/pengajuan', PengajuanIndex::class)
        ->name('karyawan.pengajuan.index');

    Route::livewire('/karyawan/pengajuan/buat', PengajuanCreate::class)
        ->name('karyawan.pengajuan.create');

    Route::livewire('/karyawan/pengajuan/{type}/{submission}', PengajuanShow::class)
        ->whereIn('type', ['cuti', 'izin', 'lembur', 'reimbursement'])
        ->whereNumber('submission')
        ->name('karyawan.pengajuan.show');
});