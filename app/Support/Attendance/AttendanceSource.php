<?php

namespace App\Support\Attendance;

use App\Enums\SumberPresensi;

/**
 * Metode presensi untuk ditampilkan. Berbeda dari SumberPresensi (isi kolom
 * log_presensi): di sini ada SYSTEM untuk jam keluar yang diisi otomatis.
 */
final class AttendanceSource
{
    public const IOT = 'iot';

    public const MOBILE = 'mobile';

    public const WEBSITE = 'website';

    public const SYSTEM = 'system';

    private const LABELS = [
        self::IOT => 'IoT',
        self::MOBILE => 'Mobile',
        self::WEBSITE => 'Website',
        self::SYSTEM => 'Sistem',
    ];

    public static function label(?string $source): ?string
    {
        return $source === null ? null : (self::LABELS[$source] ?? null);
    }

    public static function fromLog(SumberPresensi $source): string
    {
        return match ($source) {
            SumberPresensi::IotFingerprint => self::IOT,
            SumberPresensi::MobileGps => self::MOBILE,
            SumberPresensi::Website => self::WEBSITE,
        };
    }
}