<?php

namespace App\Support\Attendance;

use App\Models\RekapPresensi;

final class AttendanceRecordStatus
{
    public const COMPLETE = 'complete';

    public const MISSING_CHECKOUT = 'missing_checkout';

    public const UNRECORDED = 'unrecorded';

    public const IZIN = 'izin';

    public const CUTI = 'cuti';

    public const ABSENT = 'absent';

    public const HOLIDAY = 'holiday';         

    public static function fromRecap(?RekapPresensi $recap): string
    {
        if ($recap === null) {
            return self::UNRECORDED;
        }

        return self::resolve(
            $recap->status_kehadiran,
            $recap->waktu_masuk !== null,
            $recap->waktu_keluar !== null,
        );
    }

    public static function resolve(
        ?string $status,
        bool $hasCheckIn,
        bool $hasCheckOut,
    ): string {
        return match ($status) {
            'Hadir' => match (true) {
                ! $hasCheckIn => self::UNRECORDED,
                ! $hasCheckOut => self::MISSING_CHECKOUT,
                default => self::COMPLETE,
            },
            'Izin' => self::IZIN,
            'Cuti' => self::CUTI,
            'Tidak-Hadir' => self::ABSENT,
            'Libur' => self::HOLIDAY,
            default => self::UNRECORDED,
        };
    }

    public static function rank(string $status): int
    {
        return match ($status) {
            self::COMPLETE => 0,
            self::MISSING_CHECKOUT => 1,
            self::IZIN, self::CUTI, self::HOLIDAY => 2,
            self::ABSENT => 3,
            default => 4,
        };
    }
}
