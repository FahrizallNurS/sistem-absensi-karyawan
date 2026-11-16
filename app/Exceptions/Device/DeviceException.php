<?php

namespace App\Exceptions\Device;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Penolakan bisnis untuk mesin IoT. Dirender sendiri menjadi JSON seragam,
 * jadi controller dan action tidak perlu if/else untuk error.
 */
final class DeviceException extends RuntimeException
{
    private function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status,
        public readonly mixed $data = null,
    ) {
        parent::__construct($message);
    }

    public static function unauthorized(): self
    {
        return new self('DEVICE_UNAUTHORIZED', 'Perangkat tidak diizinkan.', 401);
    }

    public static function slotNotFound(): self
    {
        return new self('SLOT_NOT_FOUND', 'Slot tidak terdaftar.', 404);
    }

    public static function slotAlreadyEnrolled(mixed $data = null): self
    {
        return new self('SLOT_ALREADY_ENROLLED', 'Slot sudah terdaftar sidik jari.', 409, $data);
    }

    public static function slotNotEnrolled(): self
    {
        return new self('SLOT_NOT_ENROLLED', 'Sidik jari belum didaftarkan.', 409);
    }

    public static function accountInactive(): self
    {
        return new self('ACCOUNT_INACTIVE', 'Akun karyawan tidak aktif.', 403);
    }

    public static function nonWorkingDay(): self
    {
        return new self('NOT_A_WORKING_DAY', 'Bukan hari kerja dan tidak ada lembur disetujui.', 403);
    }

    public static function invalidTemplate(): self
    {
        return new self('TEMPLATE_INVALID', 'Template sidik jari tidak valid.', 422);
    }

    public static function scanTimeInvalid(): self
    {
        return new self('SCAN_TIME_INVALID', 'Waktu scan tidak valid.', 422);
    }

    public static function scheduleNotConfigured(): self
    {
        return new self('SCHEDULE_NOT_CONFIGURED', 'Jadwal kerja belum diatur.', 503);
    }

    public static function wifiNotConfigured(): self
    {
        return new self('WIFI_NOT_CONFIGURED', 'Konfigurasi WiFi belum tersimpan.', 404);
    }

    public static function validationFailed(array $errors): self
    {
        return new self('VALIDATION_FAILED', 'Data yang dikirim tidak valid.', 422, ['errors' => $errors]);
    }

    public function render(): JsonResponse
    {
        $payload = [
            'success' => false,
            'code' => $this->errorCode,
            'message' => $this->getMessage(),
        ];

        if ($this->data !== null) {
            $payload['data'] = $this->data;
        }

        return response()->json($payload, $this->status);
    }
}