<?php

use App\Http\Controllers\Owner\AdminAccountController;
use App\Http\Controllers\Owner\AdminDocumentController;
use App\Http\Controllers\Owner\OwnerPasswordResetController;
use App\Http\Controllers\Owner\ProfileController;
use App\Http\Middleware\EnsureOwnerAuthenticated;
use App\Livewire\Owner\Dashboard\Index as OwnerDashboardIndex;
use App\Livewire\Owner\Attendance\Index as OwnerAttendanceIndex;
use App\Livewire\Owner\Attendance\History as OwnerAttendanceHistory;
use App\Livewire\Owner\Employee\Index as OwnerEmployeeIndex;
use App\Livewire\Owner\Employee\Detail as OwnerEmployeeDetail;
use App\Livewire\Owner\Submission\Index as OwnerSubmissionIndex;
use App\Livewire\Owner\Admin\Index as OwnerAdminIndex;
use App\Livewire\Owner\Admin\Detail as OwnerAdminDetail;
use App\Livewire\Owner\Admin\Create as OwnerAdminCreate;
use App\Livewire\Owner\Profile\Index as OwnerProfileIndex;
use App\Livewire\Owner\Auth\ForgotPassword as OwnerForgotPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| Owner authentication and private routes
|--------------------------------------------------------------------------
| This file is loaded from the application's custom route registration.
| Apply the web middleware explicitly so sessions and CSRF are available.
*/
Route::middleware('web')->group(function () {

    // URL login Owner lama diarahkan ke halaman login bersama.
    Route::get('/owner/login', function () {
        return redirect()->route('login', ['mode' => 'owner']);
    })->name('owner.login');

    // Pemulihan password dengan kode email hanya disediakan untuk Owner.
    Route::livewire('/owner/lupa-password', OwnerForgotPassword::class)
        ->name('owner.password.request');
    Route::view('/owner/lupa-password/berhasil', 'owner.auth.password-reset-success')
        ->name('owner.password.success');
    Route::post('/owner/lupa-password/kirim-kode', [OwnerPasswordResetController::class, 'sendCode'])
        ->middleware('throttle:3,15')
        ->name('owner.password.send-code');
    Route::post('/owner/lupa-password/reset', [OwnerPasswordResetController::class, 'reset'])
        ->middleware('throttle:10,15')
        ->name('owner.password.reset');

    // Employee and sample attendance data are declared below
    // before private routes.

    // Employee and sample attendance data are declared below before private routes.

// ========================================
// DATA KARYAWAN OWNER - DATA CONTOH
// ========================================

// Fixture bersama halaman Owner; Dashboard memakainya langsung dari Livewire.
$ownerPanelSamples = require resource_path('data/owner-panel-samples.php');
$ownerEmployeeSamples = $ownerPanelSamples['employees'];

// ========================================
// OWNER PRESENSI - DATA SIMULASI
// Identitas karyawan mengacu pada $ownerEmployeeSamples.
// Data jam/status berikut hanya contoh frontend.
// ========================================




Route::middleware(EnsureOwnerAuthenticated::class)->group(function () use ($ownerEmployeeSamples) {

// Menyimpan akun Admin dan profil Karyawan.
Route::post('/owner/admin/tambah', [
    AdminAccountController::class,
    'store',
])
    ->middleware('throttle:10,1')
    ->name('owner.admin.store');

Route::get('/owner/admin/fingerprint-slot/{slot}', [
    AdminAccountController::class,
    'checkFingerprintSlot',
])
    ->where('slot', '[0-9]{3}')
    ->name('owner.admin.fingerprint-slot.check');

    // Mengubah status akun Admin.
Route::patch('/owner/admin/{adminId}/status', [
    AdminAccountController::class,
    'updateStatus',
])
    ->whereNumber('adminId')
    ->middleware('throttle:20,1')
    ->name('owner.admin.status');

Route::post('/owner/admin/{adminId}/dokumen/{type}', [AdminDocumentController::class, 'update'])
    ->whereNumber('adminId')
    ->where('type', 'photo|ktp|kk')
    ->middleware('throttle:10,1')
    ->name('owner.admin.document.update');

Route::get('/owner/admin/{adminId}/dokumen/{type}/lihat', [AdminDocumentController::class, 'view'])
    ->whereNumber('adminId')
    ->where('type', 'photo|ktp|kk')
    ->name('owner.admin.document.view');

Route::get('/owner/admin/{adminId}/dokumen/{type}/unduh', [AdminDocumentController::class, 'download'])
    ->whereNumber('adminId')
    ->where('type', 'photo|ktp|kk')
    ->name('owner.admin.document.download');

Route::delete('/owner/admin/{adminId}', [
    AdminAccountController::class,
    'destroy',
])
    ->whereNumber('adminId')
    ->middleware('throttle:10,1')
    ->name('owner.admin.destroy');

Route::livewire('/owner/presensi', OwnerAttendanceIndex::class)
    ->name('owner.presensi');

Route::livewire('/owner/presensi/{employeeId}/riwayat', OwnerAttendanceHistory::class)
    ->name('owner.presensi.riwayat');

// Halaman daftar karyawan
Route::livewire('/owner/karyawan', OwnerEmployeeIndex::class)
    ->name('owner.karyawan');

// Halaman detail seorang karyawan
Route::livewire('/owner/karyawan/{employeeId}', OwnerEmployeeDetail::class)
    ->where('employeeId', '[A-Za-z0-9-]+')
    ->name('owner.karyawan.detail');


/*
|--------------------------------------------------------------------------
| Pengajuan Owner - Data Simulasi
|--------------------------------------------------------------------------
*/



Route::livewire('/owner/dashboard', OwnerDashboardIndex::class)
    ->name('owner.dashboard');
// Satu komponen untuk empat jenis pengajuan
Route::livewire('/owner/pengajuan/{type}', OwnerSubmissionIndex::class)
    ->whereIn('type', ['izin', 'cuti', 'lembur', 'reimbursement'])
    ->name('owner.pengajuan');


/*
|--------------------------------------------------------------------------
| Kelola Admin Owner - Data Simulasi
|--------------------------------------------------------------------------
*/

$ownerAdminSamples = [
    [
        'id' => 'ADM-001',
        'employee_id' => 'EMP-001',
        'name' => 'Dave Mustaine',
        'initials' => 'DM',
        'position' => 'Project Manager',
        'email' => 'dave@example.com',
        'status' => 'Aktif',
        'status_key' => 'aktif',
        'office' => 'crog',
    ],
    [
        'id' => 'ADM-002',
        'employee_id' => 'EMP-014',
        'name' => 'Ozzy Osbourne',
        'initials' => 'OO',
        'position' => 'Fullstack Developer',
        'email' => 'ozzy@example.com',
        'status' => 'Nonaktif',
        'status_key' => 'nonaktif',
        'office' => 'cyber',
    ],
    [
        'id' => 'ADM-003',
        'employee_id' => 'EMP-023',
        'name' => 'Farid Stevy',
        'initials' => 'FS',
        'position' => 'UI/UX Designer',
        'email' => 'farid@example.com',
        'status' => 'Aktif',
        'status_key' => 'aktif',
        'office' => 'crog',
    ],
    [
        'id' => 'ADM-004',
        'employee_id' => 'EMP-036',
        'name' => 'Axl Rose',
        'initials' => 'AR',
        'position' => 'Administrator',
        'email' => 'axl@example.com',
        'status' => 'Nonaktif',
        'status_key' => 'nonaktif',
        'office' => 'cyber',
    ],
    [
        'id' => 'ADM-005',
        'employee_id' => 'EMP-042',
        'name' => 'James Hatfield',
        'initials' => 'JH',
        'position' => 'Quality Assurance',
        'email' => 'james@example.com',
        'status' => 'Aktif',
        'status_key' => 'aktif',
        'office' => 'crog',
    ],
];


Route::livewire('/owner/admin', OwnerAdminIndex::class)
    ->name('owner.admin');


Route::livewire('/owner/admin/tambah', OwnerAdminCreate::class)
    ->name('owner.admin.tambah');


Route::livewire('/owner/admin/{adminId}', OwnerAdminDetail::class)
    ->whereNumber('adminId')
    ->name('owner.admin.detail');


Route::livewire('/owner/profil', OwnerProfileIndex::class)
    ->name('owner.profil');
Route::get('/owner/profil/foto', [ProfileController::class, 'photo'])
    ->name('owner.profil.photo');

    }); // End authenticated Owner routes

}); // End web middleware group
