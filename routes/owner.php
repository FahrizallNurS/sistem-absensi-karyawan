<?php

use App\Http\Controllers\Owner\AdminAccountController;
use App\Http\Controllers\Owner\AdminDocumentController;
use App\Http\Controllers\Owner\OwnerPasswordResetController;
use App\Http\Controllers\Owner\ProfileController;
use App\Http\Middleware\EnsureOwnerAuthenticated;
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
    Route::view('/owner/lupa-password', 'owner.auth.forgot-password')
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

$ownerEmployeeSamples = [
    [
        'id' => 'EMP-042',
        'name' => 'James Hatfield',
        'initials' => 'JH',
        'position' => 'Quality Assurance',
        'email' => 'james@example.com',
        'status' => 'Aktif',
        'status_key' => 'aktif',
        'office' => 'crog',
        'full_name' => 'James Hatfield',
        'address' => 'Jl. Merdeka Raya No. 42, RT 03 / RW 07, Kebayoran Baru, Jakarta Selatan',
        'gender' => 'Laki-laki',
        'phone' => '0812-3456-7890',
        'role' => 'Karyawan',
        'documents' => [
            ['name' => 'Pasfoto', 'symbol' => '▧', 'status' => 'Tersedia'],
            ['name' => 'Foto KTP', 'symbol' => '▣', 'status' => 'Tersedia'],
            ['name' => 'Kartu Keluarga (KK)', 'symbol' => '▤', 'status' => 'Tersedia'],
        ],
    ],
    [
        'id' => 'EMP-001',
        'name' => 'Dave Mustaine',
        'initials' => 'DM',
        'position' => 'Project Manager',
        'email' => 'dave@example.com',
        'status' => 'Aktif',
        'status_key' => 'aktif',
        'office' => 'crog',
        'full_name' => 'Dave Mustaine',
        'address' => 'Jl. Merdeka Raya No. 12, Jakarta Selatan',
        'gender' => 'Laki-laki',
        'phone' => '0813-4567-8901',
        'role' => 'Karyawan',
        'documents' => [
            ['name' => 'Pasfoto', 'symbol' => '▧', 'status' => 'Tersedia'],
            ['name' => 'Foto KTP', 'symbol' => '▣', 'status' => 'Tersedia'],
            ['name' => 'Kartu Keluarga (KK)', 'symbol' => '▤', 'status' => 'Tersedia'],
        ],
    ],
    [
        'id' => 'EMP-014',
        'name' => 'Ozzy Osbourne',
        'initials' => 'OO',
        'position' => 'Fullstack Developer',
        'email' => 'ozzy@example.com',
        'status' => 'Nonaktif',
        'status_key' => 'nonaktif',
        'office' => 'cyber',
        'full_name' => 'Ozzy Osbourne',
        'address' => 'Jl. Sudirman No. 14, Yogyakarta',
        'gender' => 'Laki-laki',
        'phone' => '0814-5678-9012',
        'role' => 'Karyawan',
        'documents' => [
            ['name' => 'Pasfoto', 'symbol' => '▧', 'status' => 'Tersedia'],
            ['name' => 'Foto KTP', 'symbol' => '▣', 'status' => 'Tersedia'],
            ['name' => 'Kartu Keluarga (KK)', 'symbol' => '▤', 'status' => 'Tersedia'],
        ],
    ],
    [
        'id' => 'EMP-036',
        'name' => 'Axl Rose',
        'initials' => 'AR',
        'position' => 'Admin',
        'email' => 'axl@example.com',
        'status' => 'Nonaktif',
        'status_key' => 'nonaktif',
        'office' => 'cyber',
        'full_name' => 'Axl Rose',
        'address' => 'Jl. Kaliurang No. 36, Yogyakarta',
        'gender' => 'Laki-laki',
        'phone' => '0815-6789-0123',
        'role' => 'Karyawan',
        'documents' => [
            ['name' => 'Pasfoto', 'symbol' => '▧', 'status' => 'Tersedia'],
            ['name' => 'Foto KTP', 'symbol' => '▣', 'status' => 'Tersedia'],
            ['name' => 'Kartu Keluarga (KK)', 'symbol' => '▤', 'status' => 'Tersedia'],
        ],
    ],
    [
        'id' => 'EMP-023',
        'name' => 'Farid Stevy',
        'initials' => 'FS',
        'position' => 'UI/UX Designer',
        'email' => 'farid@example.com',
        'status' => 'Aktif',
        'status_key' => 'aktif',
        'office' => 'crog',
        'full_name' => 'Farid Stevy',
        'address' => 'Jl. Kaliurang No. 23, Yogyakarta',
        'gender' => 'Laki-laki',
        'phone' => '0816-7890-1234',
        'role' => 'Karyawan',
        'documents' => [
            ['name' => 'Pasfoto', 'symbol' => '▧', 'status' => 'Tersedia'],
            ['name' => 'Foto KTP', 'symbol' => '▣', 'status' => 'Tersedia'],
            ['name' => 'Kartu Keluarga (KK)', 'symbol' => '▤', 'status' => 'Tersedia'],
        ],
    ],
    [
    'id' => 'EMP-050',
    'name' => 'Andi Pratama',
    'initials' => 'AP',
    'position' => 'Staf Operasional',
    'email' => 'andi@example.com',
    'status' => 'Aktif',
    'status_key' => 'aktif',
    'office' => 'crog',
    'full_name' => 'Andi Pratama',
    'address' => 'Jl. Merdeka Raya No. 50, Jakarta Selatan',
    'gender' => 'Laki-laki',
    'phone' => '0812-3456-1050',
    'role' => 'Karyawan',
    'documents' => [
        ['name' => 'Pasfoto', 'symbol' => '▧', 'status' => 'Tersedia'],
        ['name' => 'Foto KTP', 'symbol' => '▣', 'status' => 'Tersedia'],
        ['name' => 'Kartu Keluarga (KK)', 'symbol' => '▤', 'status' => 'Tersedia'],
        ],
    ],
    [
        'id' => 'EMP-055',
        'name' => 'Rina Amelia',
        'initials' => 'RA',
        'position' => 'Staf Finance',
        'email' => 'rina@example.com',
        'status' => 'Aktif',
        'status_key' => 'aktif',
        'office' => 'crog',
        'full_name' => 'Rina Amelia',
        'address' => 'Jl. Sudirman No. 55, Jakarta Selatan',
        'gender' => 'Perempuan',
        'phone' => '0812-3456-1055',
        'role' => 'Karyawan',
        'documents' => [
            ['name' => 'Pasfoto', 'symbol' => '▧', 'status' => 'Tersedia'],
            ['name' => 'Foto KTP', 'symbol' => '▣', 'status' => 'Tersedia'],
            ['name' => 'Kartu Keluarga (KK)', 'symbol' => '▤', 'status' => 'Tersedia'],
        ],
    ],
    [
        'id' => 'EMP-060',
        'name' => 'Budi Santoso',
        'initials' => 'BS',
        'position' => 'Staf Engineering',
        'email' => 'budi@example.com',
        'status' => 'Aktif',
        'status_key' => 'aktif',
        'office' => 'cyber',
        'full_name' => 'Budi Santoso',
        'address' => 'Jl. Kaliurang No. 60, Yogyakarta',
        'gender' => 'Laki-laki',
        'phone' => '0812-3456-1060',
        'role' => 'Karyawan',
        'documents' => [
            ['name' => 'Pasfoto', 'symbol' => '▧', 'status' => 'Tersedia'],
            ['name' => 'Foto KTP', 'symbol' => '▣', 'status' => 'Tersedia'],
            ['name' => 'Kartu Keluarga (KK)', 'symbol' => '▤', 'status' => 'Tersedia'],
        ],
    ],
];

// ========================================
// OWNER PRESENSI - DATA SIMULASI
// Identitas karyawan mengacu pada $ownerEmployeeSamples.
// Data jam/status berikut hanya contoh frontend.
// ========================================

$ownerAttendanceSamples = [
    'EMP-001' => [
        'check_in' => '08:02',
        'check_out' => '17:05',
        'attendance_status_key' => 'hadir',
        'attendance_status_label' => 'Hadir',
        'badge_class' => 'badge-hadir',
    ],
    'EMP-014' => [
        'check_in' => '—',
        'check_out' => '—',
        'attendance_status_key' => 'belum-tercatat',
        'attendance_status_label' => 'Belum Tercatat',
        'badge_class' => 'badge-belum',
    ],
    'EMP-023' => [
        'check_in' => '07:55',
        'check_out' => '17:01',
        'attendance_status_key' => 'hadir',
        'attendance_status_label' => 'Hadir',
        'badge_class' => 'badge-hadir',
    ],
    'EMP-036' => [
        'check_in' => '—',
        'check_out' => '—',
        'attendance_status_key' => 'belum-tercatat',
        'attendance_status_label' => 'Belum Tercatat',
        'badge_class' => 'badge-belum',
    ],
    'EMP-042' => [
        'check_in' => 'Izin',
        'check_out' => '—',
        'attendance_status_key' => 'izin',
        'attendance_status_label' => 'Izin',
        'badge_class' => 'badge-izin',
    ],
    'EMP-050' => [
        'check_in' => '08:10',
        'check_out' => '—',
        'attendance_status_key' => 'belum-pulang',
        'attendance_status_label' => 'Belum Pulang',
        'badge_class' => 'badge-belum-pulang',
    ],
    'EMP-055' => [
        'check_in' => '08:17',
        'check_out' => '—',
        'attendance_status_key' => 'belum-pulang',
        'attendance_status_label' => 'Belum Pulang',
        'badge_class' => 'badge-belum-pulang',
    ],
    'EMP-060' => [
        'check_in' => '08:05',
        'check_out' => '17:03',
        'attendance_status_key' => 'hadir',
        'attendance_status_label' => 'Hadir',
        'badge_class' => 'badge-hadir',
    ],
    'EMP-075' => [
        'check_in' => '07:55',
        'check_out' => '19:30',
        'attendance_status_key' => 'lembur',
        'attendance_status_label' => 'Lembur',
        'badge_class' => 'badge-lembur',
    ],
];


Route::middleware(EnsureOwnerAuthenticated::class)->group(function () use ($ownerEmployeeSamples, $ownerAttendanceSamples) {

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

Route::get('/owner/presensi', function () use (
    $ownerEmployeeSamples,
    $ownerAttendanceSamples
) {
    $today = now('Asia/Jakarta')->format('Y-m-d');

    // Batas akhir jam masuk tepat waktu. Sesuaikan dengan kebijakan kantor.
    // Dengan data contoh ini, 08:10 dan 08:17 dihitung terlambat.
    $lateCutoff = '08:05';

    $avatarClasses = [
        'EMP-001' => 'avatar-blue',
        'EMP-014' => 'avatar-yellow',
        'EMP-023' => 'avatar-purple',
        'EMP-036' => 'avatar-gray',
        'EMP-042' => 'avatar-pink',
        'EMP-050' => 'avatar-blue',
        'EMP-055' => 'avatar-yellow',
        'EMP-060' => 'avatar-purple',
    ];

    // Pemantauan Owner hanya menghitung karyawan AKTIF di CROG International.
    $activeCrogEmployees = array_values(array_filter(
        $ownerEmployeeSamples,
        static fn (array $employee): bool =>
            ($employee['office'] ?? null) === 'crog'
            && ($employee['status_key'] ?? null) === 'aktif'
    ));

    $attendanceRecords = array_map(function (array $employee) use (
        $ownerAttendanceSamples,
        $avatarClasses,
        $today,
        $lateCutoff
    ) {
        $attendance = $ownerAttendanceSamples[$employee['id']] ?? [
            'check_in' => '—',
            'check_out' => '—',
            'attendance_status_key' => 'belum-tercatat',
            'attendance_status_label' => 'Belum Tercatat',
            'badge_class' => 'badge-belum',
        ];

        $statusKey = strtolower(trim((string) ($attendance['attendance_status_key'] ?? 'belum-tercatat')));
        $checkIn = trim((string) ($attendance['check_in'] ?? '—'));
        $hasValidCheckIn = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $checkIn) === 1;

        // Izin, cuti, dan tidak tercatat tidak dihitung sebagai hadir.
        $absenceStatuses = ['belum-tercatat', 'izin', 'cuti', 'tidak-hadir'];
        $presentStatuses = ['hadir', 'terlambat', 'belum-pulang', 'lembur'];
        $isPresent = !in_array($statusKey, $absenceStatuses, true)
            && (in_array($statusKey, $presentStatuses, true) || $hasValidCheckIn);

        // Terlambat adalah bagian dari karyawan hadir, bukan kategori yang mengurangi total hadir.
        $isLate = $isPresent && (
            $statusKey === 'terlambat'
            || ($hasValidCheckIn && strcmp($checkIn, $lateCutoff) > 0)
        );

        $summaryStatusKey = $statusKey === 'lembur'
        ? 'lembur'
        : ($isLate
            ? 'terlambat'
            : ($isPresent ? 'hadir' : 'tidak-hadir'));
            $checkInIsMuted = in_array($statusKey, ['belum-tercatat', 'izin', 'cuti', 'tidak-hadir'], true);

        return array_merge($employee, $attendance, [
            'attendance_date' => $today,
            'avatar_class' => $avatarClasses[$employee['id']] ?? 'avatar-blue',
            'check_in_display' => $checkInIsMuted
                ? (in_array($statusKey, ['izin', 'cuti'], true)
                    ? ucfirst($statusKey)
                    : 'Belum Tercatat')
                : $checkIn,
            'check_out_display' => $attendance['check_out'] ?? '—',
            'check_in_muted' => $checkInIsMuted,
            'presensi_status_key' => $summaryStatusKey,
            'presensi_status_label' => match ($summaryStatusKey) {
                'hadir' => 'Hadir',
                'terlambat' => 'Terlambat',
                'lembur' => 'Lembur',
                default => 'Tidak Hadir',
            },
            'presensi_badge_class' => match ($summaryStatusKey) {
                'hadir' => 'badge-hadir',
                'terlambat' => 'badge-terlambat',
                'lembur' => 'badge-lembur',
                default => 'badge-tidak-hadir',
            },
            'is_present' => $isPresent,
            'is_late' => $isLate,
        ]);
    }, $activeCrogEmployees);

    $attendanceStats = [
        'total' => count($attendanceRecords),
        'hadir' => count(array_filter(
            $attendanceRecords,
            static fn (array $record): bool => $record['is_present']
        )),
        'tidak' => count(array_filter(
            $attendanceRecords,
            static fn (array $record): bool => !$record['is_present']
        )),
        'terlambat' => count(array_filter(
            $attendanceRecords,
            static fn (array $record): bool => $record['is_late']
        )),
    ];

    return view('owner.pages.presensi', [
        'attendanceRecords' => $attendanceRecords,
        'attendanceStats' => $attendanceStats,
    ]);
})->name('owner.presensi');

Route::get('/owner/presensi/{employeeId}/riwayat', function (string $employeeId) use (
    $ownerEmployeeSamples
) {
    $employee = collect($ownerEmployeeSamples)->firstWhere('id', $employeeId);

    abort_unless($employee !== null && ($employee['office'] ?? null) === 'crog', 404);

    // Alias untuk menjaga kompatibilitas dengan tampilan riwayat yang sudah ada.
    $employee['division'] = $employee['position'];

    // Data riwayat ini masih contoh frontend, belum berasal dari database.
    $history = [
        [
            'date' => '2026-10-20',
            'date_label' => '20 Okt 2026',
            'check_in' => '08.15',
            'check_out' => '17.12',
            'status' => 'Lengkap',
            'status_key' => 'lengkap',
        ],
        [
            'date' => '2026-10-19',
            'date_label' => '19 Okt 2026',
            'check_in' => '—',
            'check_out' => '—',
            'status' => 'Belum Tercatat',
            'status_key' => 'belum-tercatat',
        ],
        [
            'date' => '2026-10-17',
            'date_label' => '17 Okt 2026',
            'check_in' => '08.03',
            'check_out' => '19.01',
            'status' => 'Lembur',
            'status_key' => 'lembur',
        ],
        [
            'date' => '2026-10-16',
            'date_label' => '16 Okt 2026',
            'check_in' => '08.10',
            'check_out' => '17.05',
            'status' => 'Lengkap',
            'status_key' => 'lengkap',
        ],
        [
            'date' => '2026-10-15',
            'date_label' => '15 Okt 2026',
            'check_in' => '08.05',
            'check_out' => '17.02',
            'status' => 'Lengkap',
            'status_key' => 'lengkap',
        ],
    ];

    return view('owner.pages.riwayat-presensi', [
        'employee' => $employee,
        'history' => $history,
    ]);
})->name('owner.presensi.riwayat');

// Halaman daftar karyawan
Route::get('/owner/karyawan', function () use ($ownerEmployeeSamples) {
    $crogEmployees = array_values(array_filter(
        $ownerEmployeeSamples,
        static fn (array $employee): bool => ($employee['office'] ?? null) === 'crog'
    ));

    return view('owner.pages.data-karyawan', [
        'employees' => $crogEmployees,
    ]);
})->name('owner.karyawan');

// Halaman detail seorang karyawan
Route::get('/owner/karyawan/{employeeId}', function (string $employeeId) use ($ownerEmployeeSamples) {
    $employee = collect($ownerEmployeeSamples)->firstWhere('id', $employeeId);

    abort_unless($employee !== null && ($employee['office'] ?? null) === 'crog', 404);

    return view('owner.pages.detail-karyawan', [
        'employee' => $employee,
    ]);
})->name('owner.karyawan.detail');


/*
|--------------------------------------------------------------------------
| Pengajuan Owner - Data Simulasi
|--------------------------------------------------------------------------
*/

$ownerSubmissionPages = [
    'izin' => [
        'label' => 'Izin',
        'title' => 'Pengajuan Izin',
        'description' => 'Pantau catatan izin karyawan.',
        'list_title' => 'Daftar Pengajuan Izin',
        'date_column' => 'TANGGAL IZIN',
        'value_column' => 'DURASI',
        'kind_label' => 'Izin Karena?',
        'start_label' => 'Tanggal Mulai',
        'end_label' => 'Tanggal Selesai',
        'detail_value_label' => 'Durasi',
        'reason_label' => 'Alasan Izin',
        'types' => [
            'sakit' => 'Sakit',
            'pribadi' => 'Keperluan Pribadi',
            'keluarga' => 'Keperluan Keluarga',
        ],
        'rows' => [
            [
                'request_code' => 'IZ-001',
                'employee_name' => 'Andi Pratama',
                'employee_id' => 'EMP-001',
                'initials' => 'AP',
                'position' => 'Database Administrator',
                'office' => 'crog',
                'date' => '2026-10-12',
                'date_label' => '12 Okt 2026',
                'submitted' => '2026-10-10',
                'submitted_label' => '10 Okt 2026',
                'table_value' => '1 hari',
                'kind' => 'Sakit Demam',
                'kind_key' => 'sakit',
                'start_value' => '12 Oktober 2026',
                'end_value' => '12 Oktober 2026',
                'detail_value' => '1 hari',
                'reason' => 'Harus istirahat di rumah sambil minum kopi.',
                'attachment' => 'surat-dokter.jpg',
                'attachment_size' => '184 KB',
                'status' => 'Menunggu',
                'status_key' => 'menunggu',
            ],
            [
                'request_code' => 'IZ-002',
                'employee_name' => 'Siti Rahmawati',
                'employee_id' => 'EMP-014',
                'initials' => 'SR',
                'position' => 'Marketing',
                'office' => 'crog',
                'date' => '2026-10-11',
                'date_label' => '11 Okt 2026',
                'submitted' => '2026-10-11',
                'submitted_label' => '11 Okt 2026',
                'table_value' => '1 hari',
                'kind' => 'Keperluan Pribadi',
                'kind_key' => 'pribadi',
                'start_value' => '11 Oktober 2026',
                'end_value' => '11 Oktober 2026',
                'detail_value' => '1 hari',
                'reason' => 'Ada keperluan pribadi yang tidak dapat ditinggalkan.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Disetujui',
                'status_key' => 'disetujui',
            ],
            [
                'request_code' => 'IZ-003',
                'employee_name' => 'Budi Santoso',
                'employee_id' => 'EMP-023',
                'initials' => 'BS',
                'position' => 'Engineer',
                'office' => 'cyber',
                'date' => '2026-10-13',
                'date_label' => '13 Okt 2026',
                'submitted' => '2026-10-12',
                'submitted_label' => '12 Okt 2026',
                'table_value' => '2 hari',
                'kind' => 'Sakit',
                'kind_key' => 'sakit',
                'start_value' => '13 Oktober 2026',
                'end_value' => '14 Oktober 2026',
                'detail_value' => '2 hari',
                'reason' => 'Sedang dalam masa pemulihan.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Ditolak',
                'status_key' => 'ditolak',
            ],
            [
                'request_code' => 'IZ-004',
                'employee_name' => 'Rina Amelia',
                'employee_id' => 'EMP-036',
                'initials' => 'RA',
                'position' => 'Finance',
                'office' => 'crog',
                'date' => '2026-10-14',
                'date_label' => '14 Okt 2026',
                'submitted' => '2026-10-13',
                'submitted_label' => '13 Okt 2026',
                'table_value' => '1 hari',
                'kind' => 'Keperluan Keluarga',
                'kind_key' => 'keluarga',
                'start_value' => '14 Oktober 2026',
                'end_value' => '14 Oktober 2026',
                'detail_value' => '1 hari',
                'reason' => 'Perlu mendampingi anggota keluarga.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Menunggu',
                'status_key' => 'menunggu',
            ],
            [
                'request_code' => 'IZ-005',
                'employee_name' => 'Dimas Putra',
                'employee_id' => 'EMP-042',
                'initials' => 'DP',
                'position' => 'Operations',
                'office' => 'cyber',
                'date' => '2026-10-09',
                'date_label' => '9 Okt 2026',
                'submitted' => '2026-10-08',
                'submitted_label' => '8 Okt 2026',
                'table_value' => '1 hari',
                'kind' => 'Keperluan Pribadi',
                'kind_key' => 'pribadi',
                'start_value' => '9 Oktober 2026',
                'end_value' => '9 Oktober 2026',
                'detail_value' => '1 hari',
                'reason' => 'Memiliki keperluan pribadi.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Disetujui',
                'status_key' => 'disetujui',
            ],
        ],
    ],

    'cuti' => [
        'label' => 'Cuti',
        'title' => 'Pengajuan Cuti',
        'description' => 'Pantau catatan cuti karyawan.',
        'list_title' => 'Daftar Pengajuan Cuti',
        'date_column' => 'TANGGAL CUTI',
        'value_column' => 'DURASI',
        'kind_label' => 'Jenis Cuti',
        'start_label' => 'Tanggal Mulai',
        'end_label' => 'Tanggal Selesai',
        'detail_value_label' => 'Durasi',
        'reason_label' => 'Alasan Cuti',
        'types' => [
            'tahunan' => 'Cuti Tahunan',
            'keluarga' => 'Keperluan Keluarga',
            'penting' => 'Keperluan Penting',
        ],
        'rows' => [
            [
                'request_code' => 'CT-001',
                'employee_name' => 'Andi Pratama',
                'employee_id' => 'EMP-001',
                'initials' => 'AP',
                'position' => 'Database Administrator',
                'office' => 'crog',
                'date' => '2026-10-20',
                'date_label' => '20 Okt 2026',
                'submitted' => '2026-10-10',
                'submitted_label' => '10 Okt 2026',
                'table_value' => '3 hari',
                'kind' => 'Cuti Tahunan',
                'kind_key' => 'tahunan',
                'start_value' => '20 Oktober 2026',
                'end_value' => '22 Oktober 2026',
                'detail_value' => '3 hari',
                'reason' => 'Menggunakan hak cuti tahunan.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Menunggu',
                'status_key' => 'menunggu',
            ],
            [
                'request_code' => 'CT-002',
                'employee_name' => 'Siti Rahmawati',
                'employee_id' => 'EMP-014',
                'initials' => 'SR',
                'position' => 'Marketing',
                'office' => 'crog',
                'date' => '2026-10-22',
                'date_label' => '22 Okt 2026',
                'submitted' => '2026-10-11',
                'submitted_label' => '11 Okt 2026',
                'table_value' => '1 hari',
                'kind' => 'Keperluan Keluarga',
                'kind_key' => 'keluarga',
                'start_value' => '22 Oktober 2026',
                'end_value' => '22 Oktober 2026',
                'detail_value' => '1 hari',
                'reason' => 'Menghadiri acara keluarga.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Disetujui',
                'status_key' => 'disetujui',
            ],
            [
                'request_code' => 'CT-003',
                'employee_name' => 'Budi Santoso',
                'employee_id' => 'EMP-023',
                'initials' => 'BS',
                'position' => 'Engineer',
                'office' => 'cyber',
                'date' => '2026-10-24',
                'date_label' => '24 Okt 2026',
                'submitted' => '2026-10-12',
                'submitted_label' => '12 Okt 2026',
                'table_value' => '2 hari',
                'kind' => 'Cuti Tahunan',
                'kind_key' => 'tahunan',
                'start_value' => '24 Oktober 2026',
                'end_value' => '25 Oktober 2026',
                'detail_value' => '2 hari',
                'reason' => 'Mengambil cuti tahunan.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Ditolak',
                'status_key' => 'ditolak',
            ],
            [
                'request_code' => 'CT-004',
                'employee_name' => 'Rina Amelia',
                'employee_id' => 'EMP-036',
                'initials' => 'RA',
                'position' => 'Finance',
                'office' => 'crog',
                'date' => '2026-10-28',
                'date_label' => '28 Okt 2026',
                'submitted' => '2026-10-13',
                'submitted_label' => '13 Okt 2026',
                'table_value' => '1 hari',
                'kind' => 'Keperluan Penting',
                'kind_key' => 'penting',
                'start_value' => '28 Oktober 2026',
                'end_value' => '28 Oktober 2026',
                'detail_value' => '1 hari',
                'reason' => 'Ada keperluan penting.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Menunggu',
                'status_key' => 'menunggu',
            ],
            [
                'request_code' => 'CT-005',
                'employee_name' => 'Dimas Putra',
                'employee_id' => 'EMP-042',
                'initials' => 'DP',
                'position' => 'Operations',
                'office' => 'cyber',
                'date' => '2026-10-29',
                'date_label' => '29 Okt 2026',
                'submitted' => '2026-10-14',
                'submitted_label' => '14 Okt 2026',
                'table_value' => '1 hari',
                'kind' => 'Cuti Tahunan',
                'kind_key' => 'tahunan',
                'start_value' => '29 Oktober 2026',
                'end_value' => '29 Oktober 2026',
                'detail_value' => '1 hari',
                'reason' => 'Menggunakan hak cuti tahunan.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Disetujui',
                'status_key' => 'disetujui',
            ],
        ],
    ],

    'lembur' => [
        'label' => 'Lembur',
        'title' => 'Pengajuan Lembur',
        'description' => 'Pantau catatan pengajuan lembur karyawan.',
        'list_title' => 'Daftar Pengajuan Lembur',
        'date_column' => 'TANGGAL LEMBUR',
        'value_column' => 'DURASI',
        'kind_label' => 'Jenis Lembur',
        'start_label' => 'Tanggal Lembur',
        'end_label' => 'Jam Lembur',
        'detail_value_label' => 'Durasi Lembur',
        'reason_label' => 'Alasan Lembur',
        'types' => [
            'weekday' => 'Hari Kerja',
            'weekend' => 'Akhir Pekan',
            'project' => 'Kebutuhan Proyek',
        ],
        'rows' => [
            [
                'request_code' => 'LB-001',
                'employee_name' => 'Andi Pratama',
                'employee_id' => 'EMP-001',
                'initials' => 'AP',
                'position' => 'Database Administrator',
                'office' => 'crog',
                'date' => '2026-10-12',
                'date_label' => '12 Okt 2026',
                'submitted' => '2026-10-10',
                'submitted_label' => '10 Okt 2026',
                'table_value' => '2 jam',
                'kind' => 'Hari Kerja',
                'kind_key' => 'weekday',
                'start_value' => '12 Oktober 2026',
                'end_value' => '18.00–20.00',
                'detail_value' => '2 jam',
                'reason' => 'Penyelesaian pekerjaan yang belum selesai.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Menunggu',
                'status_key' => 'menunggu',
            ],
            [
                'request_code' => 'LB-002',
                'employee_name' => 'Siti Rahmawati',
                'employee_id' => 'EMP-014',
                'initials' => 'SR',
                'position' => 'Marketing',
                'office' => 'crog',
                'date' => '2026-10-13',
                'date_label' => '13 Okt 2026',
                'submitted' => '2026-10-11',
                'submitted_label' => '11 Okt 2026',
                'table_value' => '3 jam',
                'kind' => 'Kebutuhan Proyek',
                'kind_key' => 'project',
                'start_value' => '13 Oktober 2026',
                'end_value' => '18.00–21.00',
                'detail_value' => '3 jam',
                'reason' => 'Menyelesaikan kebutuhan proyek.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Disetujui',
                'status_key' => 'disetujui',
            ],
            [
                'request_code' => 'LB-003',
                'employee_name' => 'Budi Santoso',
                'employee_id' => 'EMP-023',
                'initials' => 'BS',
                'position' => 'Engineer',
                'office' => 'cyber',
                'date' => '2026-10-14',
                'date_label' => '14 Okt 2026',
                'submitted' => '2026-10-12',
                'submitted_label' => '12 Okt 2026',
                'table_value' => '2 jam',
                'kind' => 'Akhir Pekan',
                'kind_key' => 'weekend',
                'start_value' => '14 Oktober 2026',
                'end_value' => '09.00–11.00',
                'detail_value' => '2 jam',
                'reason' => 'Menyelesaikan pekerjaan akhir pekan.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Ditolak',
                'status_key' => 'ditolak',
            ],
            [
                'request_code' => 'LB-004',
                'employee_name' => 'Rina Amelia',
                'employee_id' => 'EMP-036',
                'initials' => 'RA',
                'position' => 'Finance',
                'office' => 'crog',
                'date' => '2026-10-15',
                'date_label' => '15 Okt 2026',
                'submitted' => '2026-10-13',
                'submitted_label' => '13 Okt 2026',
                'table_value' => '1 jam',
                'kind' => 'Hari Kerja',
                'kind_key' => 'weekday',
                'start_value' => '15 Oktober 2026',
                'end_value' => '18.00–19.00',
                'detail_value' => '1 jam',
                'reason' => 'Menyelesaikan laporan pekerjaan.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Menunggu',
                'status_key' => 'menunggu',
            ],
            [
                'request_code' => 'LB-005',
                'employee_name' => 'Dimas Putra',
                'employee_id' => 'EMP-042',
                'initials' => 'DP',
                'position' => 'Operations',
                'office' => 'cyber',
                'date' => '2026-10-09',
                'date_label' => '9 Okt 2026',
                'submitted' => '2026-10-08',
                'submitted_label' => '8 Okt 2026',
                'table_value' => '2 jam',
                'kind' => 'Kebutuhan Proyek',
                'kind_key' => 'project',
                'start_value' => '9 Oktober 2026',
                'end_value' => '18.00–20.00',
                'detail_value' => '2 jam',
                'reason' => 'Menyelesaikan pekerjaan proyek.',
                'attachment' => null,
                'attachment_size' => null,
                'status' => 'Disetujui',
                'status_key' => 'disetujui',
            ],
        ],
    ],

    'reimbursement' => [
        'label' => 'Reimbursement',
        'title' => 'Pengajuan Reimbursement',
        'description' => 'Pantau pengajuan penggantian biaya karyawan.',
        'list_title' => 'Daftar Pengajuan Reimbursement',
        'date_column' => 'TANGGAL TRANSAKSI',
        'value_column' => 'NOMINAL',
        'kind_label' => 'Jenis Penggantian',
        'start_label' => 'Tanggal Transaksi',
        'end_label' => 'Kategori Biaya',
        'detail_value_label' => 'Nominal Pengajuan',
        'reason_label' => 'Keterangan Pengeluaran',
        'types' => [
            'transportasi' => 'Transportasi',
            'makan' => 'Konsumsi',
            'medis' => 'Kesehatan',
            'peralatan' => 'Peralatan Kerja',
        ],
        'rows' => [
            [
                'request_code' => 'RB-001',
                'employee_name' => 'Andi Pratama',
                'employee_id' => 'EMP-001',
                'initials' => 'AP',
                'position' => 'Database Administrator',
                'office' => 'crog',
                'date' => '2026-10-12',
                'date_label' => '12 Okt 2026',
                'submitted' => '2026-10-13',
                'submitted_label' => '13 Okt 2026',
                'table_value' => 'Rp150.000',
                'kind' => 'Transportasi',
                'kind_key' => 'transportasi',
                'start_value' => '12 Oktober 2026',
                'end_value' => 'Transportasi',
                'detail_value' => 'Rp150.000',
                'reason' => 'Biaya perjalanan untuk kebutuhan pekerjaan.',
                'attachment' => 'nota-transportasi.jpg',
                'attachment_size' => '210 KB',
                'status' => 'Menunggu',
                'status_key' => 'menunggu',
            ],
            [
                'request_code' => 'RB-002',
                'employee_name' => 'Siti Rahmawati',
                'employee_id' => 'EMP-014',
                'initials' => 'SR',
                'position' => 'Marketing',
                'office' => 'crog',
                'date' => '2026-10-11',
                'date_label' => '11 Okt 2026',
                'submitted' => '2026-10-12',
                'submitted_label' => '12 Okt 2026',
                'table_value' => 'Rp75.000',
                'kind' => 'Konsumsi',
                'kind_key' => 'makan',
                'start_value' => '11 Oktober 2026',
                'end_value' => 'Konsumsi',
                'detail_value' => 'Rp75.000',
                'reason' => 'Biaya konsumsi saat kegiatan kerja.',
                'attachment' => 'nota-konsumsi.jpg',
                'attachment_size' => '120 KB',
                'status' => 'Disetujui',
                'status_key' => 'disetujui',
            ],
            [
                'request_code' => 'RB-003',
                'employee_name' => 'Budi Santoso',
                'employee_id' => 'EMP-023',
                'initials' => 'BS',
                'position' => 'Engineer',
                'office' => 'cyber',
                'date' => '2026-10-14',
                'date_label' => '14 Okt 2026',
                'submitted' => '2026-10-15',
                'submitted_label' => '15 Okt 2026',
                'table_value' => 'Rp250.000',
                'kind' => 'Peralatan Kerja',
                'kind_key' => 'peralatan',
                'start_value' => '14 Oktober 2026',
                'end_value' => 'Peralatan Kerja',
                'detail_value' => 'Rp250.000',
                'reason' => 'Pembelian perlengkapan kerja.',
                'attachment' => 'nota-peralatan.jpg',
                'attachment_size' => '245 KB',
                'status' => 'Ditolak',
                'status_key' => 'ditolak',
            ],
            [
                'request_code' => 'RB-004',
                'employee_name' => 'Rina Amelia',
                'employee_id' => 'EMP-036',
                'initials' => 'RA',
                'position' => 'Finance',
                'office' => 'crog',
                'date' => '2026-10-15',
                'date_label' => '15 Okt 2026',
                'submitted' => '2026-10-16',
                'submitted_label' => '16 Okt 2026',
                'table_value' => 'Rp100.000',
                'kind' => 'Kesehatan',
                'kind_key' => 'medis',
                'start_value' => '15 Oktober 2026',
                'end_value' => 'Kesehatan',
                'detail_value' => 'Rp100.000',
                'reason' => 'Biaya pembelian kebutuhan kesehatan.',
                'attachment' => 'nota-kesehatan.jpg',
                'attachment_size' => '160 KB',
                'status' => 'Menunggu',
                'status_key' => 'menunggu',
            ],
            [
                'request_code' => 'RB-005',
                'employee_name' => 'Dimas Putra',
                'employee_id' => 'EMP-042',
                'initials' => 'DP',
                'position' => 'Operations',
                'office' => 'cyber',
                'date' => '2026-10-09',
                'date_label' => '9 Okt 2026',
                'submitted' => '2026-10-10',
                'submitted_label' => '10 Okt 2026',
                'table_value' => 'Rp125.000',
                'kind' => 'Transportasi',
                'kind_key' => 'transportasi',
                'start_value' => '9 Oktober 2026',
                'end_value' => 'Transportasi',
                'detail_value' => 'Rp125.000',
                'reason' => 'Biaya transportasi untuk tugas kantor.',
                'attachment' => 'nota-perjalanan.jpg',
                'attachment_size' => '175 KB',
                'status' => 'Disetujui',
                'status_key' => 'disetujui',
            ],
        ],
    ],
];

/*
 * Ganti route Route::view('/owner/dashboard', 'owner.pages.dashboard') yang lama
 * dengan route ini. Letakkan setelah deklarasi lengkap $ownerSubmissionPages,
 * karena route ini memakai $ownerEmployeeSamples, $ownerAttendanceSamples,
 * dan $ownerSubmissionPages yang sudah didefinisikan sebelumnya.
 */
Route::get('/owner/dashboard', function () use (
    $ownerEmployeeSamples,
    $ownerAttendanceSamples,
    $ownerSubmissionPages
) {
    // Panel Owner hanya menggunakan kantor tetap CROG International.
    $crogEmployees = array_values(array_filter(
        $ownerEmployeeSamples,
        static fn (array $employee): bool => ($employee['office'] ?? null) === 'crog'
    ));

    $activeEmployees = array_values(array_filter(
        $crogEmployees,
        static fn (array $employee): bool => ($employee['status_key'] ?? null) === 'aktif'
    ));

    // Kartu pengajuan menghitung item berstatus Menunggu di CROG.
    $countPendingSubmissions = static function (string $type) use ($ownerSubmissionPages): int {
        $rows = $ownerSubmissionPages[$type]['rows'] ?? [];

        return count(array_filter(
            $rows,
            static fn (array $row): bool =>
                ($row['office'] ?? null) === 'crog'
                && ($row['status_key'] ?? null) === 'menunggu'
        ));
    };

    $dashboardStats = [
        'employees' => count($activeEmployees),
        'izin' => $countPendingSubmissions('izin'),
        'cuti' => $countPendingSubmissions('cuti'),
        'lembur' => $countPendingSubmissions('lembur'),
        'reimbursement' => $countPendingSubmissions('reimbursement'),
    ];

    // Susun aktivitas presensi terbaru dari record karyawan CROG.
    $dashboardAttendance = [];
    $avatarClasses = ['avatar-blue', 'avatar-yellow', 'avatar-purple', 'avatar-gray', 'avatar-pink'];

    foreach ($activeEmployees as $index => $employee) {
        $attendance = $ownerAttendanceSamples[$employee['id']] ?? [
            'check_in' => '—',
            'check_out' => '—',
            'attendance_status_key' => 'belum-tercatat',
            'attendance_status_label' => 'Belum Tercatat',
        ];

        $statusKey = $attendance['attendance_status_key'] ?? 'belum-tercatat';
        $checkIn = (string) ($attendance['check_in'] ?? '—');
        $checkOut = (string) ($attendance['check_out'] ?? '—');
        $validCheckIn = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $checkIn) === 1;
        $validCheckOut = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $checkOut) === 1;

        if ($validCheckOut) {
            $lastActivityLabel = 'Keluar ' . $checkOut;
            $sortTime = $checkOut;
        } elseif ($validCheckIn) {
            $lastActivityLabel = 'Masuk ' . $checkIn;
            $sortTime = $checkIn;
        } elseif ($statusKey === 'izin') {
            $lastActivityLabel = 'Izin';
            $sortTime = '00:00';
        } else {
            $lastActivityLabel = 'Belum Tercatat';
            $sortTime = '00:00';
        }

        $statusLabels = [
            'hadir' => 'Hadir',
            'izin' => 'Izin',
            'belum-pulang' => 'Belum Pulang',
            'belum-tercatat' => 'Belum Tercatat',
            'terlambat' => 'Terlambat',
            'lembur' => 'Lembur',
        ];

        $statusClasses = [
            'hadir' => 'status-hadir',
            'izin' => 'status-izin',
            'belum-pulang' => 'status-belum-pulang',
            'belum-tercatat' => 'status-belum',
            'terlambat' => 'status-terlambat',
            'lembur' => 'status-lembur',
        ];

        $dashboardAttendance[] = array_merge($employee, $attendance, [
            'attendance_status_key' => $statusKey,
            'attendance_status_label' => $statusLabels[$statusKey]
                ?? ($attendance['attendance_status_label'] ?? 'Belum Tercatat'),
            'status_class' => $statusClasses[$statusKey] ?? 'status-belum',
            'last_activity_label' => $lastActivityLabel,
            'sort_time' => $sortTime,
            'avatar_class' => $avatarClasses[$index % count($avatarClasses)],
        ]);
    }

    usort(
        $dashboardAttendance,
        static fn (array $left, array $right): int => strcmp($right['sort_time'], $left['sort_time'])
    );

    // Grafik Hari Ini dibuat dari jam masuk yang benar-benar tersedia pada data presensi.
    // Karyawan berstatus Izin tidak dimasukkan ke jumlah karyawan yang wajib hadir.
    $chartEligibleEmployees = array_values(array_filter(
        $activeEmployees,
        static function (array $employee) use ($ownerAttendanceSamples): bool {
            $statusKey = $ownerAttendanceSamples[$employee['id']]['attendance_status_key'] ?? 'belum-tercatat';
            return !in_array($statusKey, ['izin', 'cuti'], true);
        }
    ));

    $chartTotal = count($chartEligibleEmployees);
    $checkInEvents = [];

    foreach ($chartEligibleEmployees as $employee) {
        $checkIn = (string) ($ownerAttendanceSamples[$employee['id']]['check_in'] ?? '—');

        if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $checkIn) === 1) {
            $checkInEvents[] = $checkIn;
        }
    }

    sort($checkInEvents);
    $eventsByTime = [];
    foreach ($checkInEvents as $time) {
        $eventsByTime[$time] = ($eventsByTime[$time] ?? 0) + 1;
    }

    $chartLabels = ['Awal'];
    $chartHadir = [0];
    $chartTidakHadir = [$chartTotal];
    $presentCount = 0;

    foreach ($eventsByTime as $time => $numberOfCheckIns) {
        $presentCount += $numberOfCheckIns;
        $chartLabels[] = str_replace(':', '.', $time);
        $chartHadir[] = min($presentCount, $chartTotal);
        $chartTidakHadir[] = max(0, $chartTotal - $presentCount);
    }

    $dashboardChartData = [
        'today' => [
            'labels' => $chartLabels,
            'hadir' => $chartHadir,
            'tidak' => $chartTidakHadir,
            'description' => 'Akumulasi karyawan yang sudah melakukan presensi berdasarkan waktu masuk hari ini.',
        ],
        // Data historis gabungan 7/30 hari belum tersedia pada sumber data saat ini.
        'week' => null,
        'month' => null,
    ];

    return view('owner.pages.dashboard', [
        'dashboardStats' => $dashboardStats,
        'dashboardAttendance' => $dashboardAttendance,
        'dashboardChartData' => $dashboardChartData,
    ]);
})->name('owner.dashboard');

// Satu route untuk empat jenis pengajuan
Route::get('/owner/pengajuan/{type}', function (string $type) use ($ownerSubmissionPages) {
    abort_unless(isset($ownerSubmissionPages[$type]), 404);

    $page = $ownerSubmissionPages[$type];
    $page['rows'] = array_values(array_filter(
        $page['rows'],
        static fn (array $row): bool => ($row['office'] ?? null) === 'crog'
    ));

    return view('owner.pages.pengajuan', [
        'type' => $type,
        'page' => $page,
    ]);
})->whereIn('type', ['izin', 'cuti', 'lembur', 'reimbursement'])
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


Route::get('/owner/admin', function () {
    $admins = \App\Models\User::query()
        ->where('role', 'admin')
        ->with('karyawan.registrasiBiometrik')
        ->orderBy('id')
        ->get()
        ->map(function ($user) {
            $nameParts = preg_split(
                '/\s+/',
                trim((string) $user->nama),
                -1,
                PREG_SPLIT_NO_EMPTY
            ) ?: [];

            $initials = mb_strtoupper(
                implode('', array_map(
                    fn ($part) => mb_substr($part, 0, 1),
                    array_slice($nameParts, 0, 2)
                ))
            );

            $registration = $user->karyawan?->registrasiBiometrik;

            $fingerprintSlot = $registration?->slot_fingerprint;

            $statusKey = $user->is_active ? 'aktif' : 'nonaktif';

            return [
                // ID internal User digunakan untuk URL dan aksi database.
                'id' => $user->id,
                'employee_id' => $user->karyawan?->id,

                'name' => $user->nama,
                'initials' => $initials ?: 'AD',
                'position' => $user->karyawan?->jabatan ?: 'Administrator',
                'email' => $user->email,

                // ID yang ditampilkan adalah ID-Slot Fingerprint.
                'fingerprint_slot' => $fingerprintSlot !== null
                    ? str_pad((string) $fingerprintSlot, 3, '0', STR_PAD_LEFT)
                    : null,

                'status' => $statusKey === 'aktif' ? 'Aktif' : 'Nonaktif',
                'status_key' => $statusKey,
                'office' => 'crog',
            ];
        })
        ->values()
        ->all();

    return view('owner.pages.kelola-admin', [
        'admins' => $admins,
        'employees' => [],
    ]);
})->name('owner.admin');


Route::get('/owner/admin/tambah', function () use (
    $ownerEmployeeSamples,
    $ownerAdminSamples
) {
    $crogEmployees = array_values(array_filter(
        $ownerEmployeeSamples,
        static fn (array $employee): bool => ($employee['office'] ?? null) === 'crog'
    ));
    $crogAdmins = array_values(array_filter(
        $ownerAdminSamples,
        static fn (array $admin): bool => ($admin['office'] ?? null) === 'crog'
    ));

    return view('owner.pages.tambah-admin', [
        'employees' => $crogEmployees,
        'admins' => $crogAdmins,
    ]);
})->name('owner.admin.tambah');


Route::get('/owner/admin/{adminId}', function (int $adminId) {
    $user = \App\Models\User::query()
        ->where('role', 'admin')
        ->with('karyawan.registrasiBiometrik')
        ->findOrFail($adminId);

    $nameParts = preg_split(
        '/\s+/',
        trim((string) $user->nama),
        -1,
        PREG_SPLIT_NO_EMPTY
    ) ?: [];

    $initials = mb_strtoupper(
        implode('', array_map(
            fn ($part) => mb_substr($part, 0, 1),
            array_slice($nameParts, 0, 2)
        ))
    );

    $registration = $user->karyawan?->registrasiBiometrik;
    $fingerprintSlot = $registration?->slot_fingerprint;
    $statusKey = $user->is_active ? 'aktif' : 'nonaktif';
    $storedAdminDocuments = \App\Models\AdminDocument::query()
        ->where('user_id', $user->id)
        ->first();
    $documentDefinitions = [
        'photo' => ['label' => 'Pasfoto', 'field' => 'pas_foto_path', 'accept' => '.jpg,.jpeg,.png'],
        'ktp' => ['label' => 'Foto KTP', 'field' => 'ktp_path', 'accept' => '.pdf,.jpg,.jpeg,.png'],
        'kk' => ['label' => 'Kartu Keluarga (KK)', 'field' => 'kk_path', 'accept' => '.pdf,.jpg,.jpeg,.png'],
    ];
    $adminDocuments = [];

    foreach ($documentDefinitions as $type => $definition) {
        $path = $user->karyawan?->{$definition['field']}
            ?: $storedAdminDocuments?->{$definition['field']}
            ?: ($type === 'photo' ? $user->profil_foto_path : null);
        $isPrivateAdminFile = is_string($path)
            && str_starts_with($path, 'admins/' . $user->id . '/');
        $exists = $isPrivateAdminFile
            && \Illuminate\Support\Facades\Storage::disk('owner_documents')->exists($path);

        $adminDocuments[$type] = [
            'label' => $definition['label'],
            'accept' => $definition['accept'],
            'available' => $exists,
            'filename' => $exists ? basename($path) : null,
            'is_image' => $exists && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true),
            'view_url' => route('owner.admin.document.view', ['adminId' => $user->id, 'type' => $type]),
            'download_url' => route('owner.admin.document.download', ['adminId' => $user->id, 'type' => $type]),
            'update_url' => route('owner.admin.document.update', ['adminId' => $user->id, 'type' => $type]),
        ];
    }

    $admin = [
        // ID internal User untuk route dan pengaturan status.
        'id' => $user->id,
        'user_id' => $user->id,

        'name' => $user->nama,
        'initials' => $initials ?: 'AD',
        'position' => $user->karyawan?->jabatan ?: 'Administrator',
        'email' => $user->email,

        // ID identitas yang dilihat pengguna.
        'fingerprint_slot' => $fingerprintSlot !== null
            ? str_pad((string) $fingerprintSlot, 3, '0', STR_PAD_LEFT)
            : null,

        'status' => $statusKey === 'aktif' ? 'Aktif' : 'Nonaktif',
        'status_key' => $statusKey,
        'office' => 'crog',
    ];

    return view('owner.pages.detail-admin', [
        'admin' => $admin,
        'adminDocuments' => $adminDocuments,
    ]);
})->whereNumber('adminId')->name('owner.admin.detail');


Route::get('/owner/profil', [ProfileController::class, 'show'])
    ->name('owner.profil');
Route::patch('/owner/profil', [ProfileController::class, 'update'])
    ->middleware('throttle:10,1')
    ->name('owner.profil.update');
Route::post('/owner/profil/foto', [ProfileController::class, 'updatePhoto'])
    ->middleware('throttle:10,1')
    ->name('owner.profil.photo.update');
Route::get('/owner/profil/foto', [ProfileController::class, 'photo'])
    ->name('owner.profil.photo');
Route::put('/owner/profil/password', [ProfileController::class, 'updatePassword'])
    ->middleware('throttle:5,1')
    ->name('owner.profil.password');

    }); // End authenticated Owner routes

}); // End web middleware group
