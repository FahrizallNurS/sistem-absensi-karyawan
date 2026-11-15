<?php

namespace App\Exceptions\Mobile;

use App\Enums\JenisPresensi;
use Illuminate\Http\JsonResponse;
use RuntimeException;

final class MobileAttendanceException extends RuntimeException
{
    private function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status,
        public readonly array $context = [],
    ) {
        parent::__construct($message);
    }

    public static function employeeNotFound(): self
    {
        return new self(
            'EMPLOYEE_NOT_FOUND',
            'Akun Anda tidak terdaftar sebagai data karyawan.',
            422,
        );
    }

    public static function officeNotConfigured(): self
    {
        return new self(
            'OFFICE_NOT_CONFIGURED',
            'Lokasi kantor aktif belum diatur.',
            503,
        );
    }

    public static function outsideRadius(float $distance, int $radius): self
    {
        return new self(
            'OUTSIDE_OFFICE_RADIUS',
            'Anda berada di luar radius kantor.',
            422,
            [
                'jarak_meter' => $distance,
                'radius_meter' => $radius,
            ],
        );
    }

    public static function accuracyTooLow(float $accuracy, int $maxAccuracy): self
    {
        return new self(
            'GPS_ACCURACY_TOO_LOW',
            'Akurasi GPS terlalu rendah. Pindah ke area terbuka lalu coba lagi.',
            422,
            [
                'akurasi_meter' => $accuracy,
                'maksimal_akurasi_meter' => $maxAccuracy,
            ],
        );
    }

    public static function alreadyCheckedIn(): self
    {
        return new self(
            'ALREADY_CHECKED_IN',
            'Presensi masuk hari ini sudah tercatat.',
            409,
        );
    }

    public static function alreadyCheckedOut(): self
    {
        return new self(
            'ALREADY_CHECKED_OUT',
            'Presensi keluar hari ini sudah tercatat.',
            409,
        );
    }

    public static function notCheckedIn(): self
    {
        return new self(
            'NOT_CHECKED_IN',
            'Presensi masuk belum tercatat.',
            409,
        );
    }

    public static function nonWorkingDay(): self
    {
        return new self(
            'NOT_A_WORKING_DAY',
            'Hari ini bukan hari kerja Anda. Presensi hanya bisa dilakukan jika ada pengajuan lembur yang disetujui.',
            422,
        );
    }

    public static function punchTypeMismatch(JenisPresensi $expected): self
    {
        $message = $expected === JenisPresensi::Keluar
            ? 'Saat ini yang berlaku adalah presensi keluar.'
            : 'Belum waktunya presensi keluar.';

        return new self(
            'PUNCH_TYPE_MISMATCH',
            $message,
            409,
            ['aksi_seharusnya' => $expected->value],
        );
    }

    public static function uuidConflict(): self
    {
        return new self(
            'UUID_CONFLICT',
            'Kode presensi sudah dipakai untuk karyawan lain.',
            409,
        );
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'code' => $this->errorCode,
            'message' => $this->getMessage(),
            'data' => $this->context === [] ? null : $this->context,
        ], $this->status);
    }
}