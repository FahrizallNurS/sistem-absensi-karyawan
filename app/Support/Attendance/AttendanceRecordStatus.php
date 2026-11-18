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
    
        private const LABELS = [
        self::COMPLETE => 'Lengkap',
        self::MISSING_CHECKOUT => 'Belum Keluar',
        self::IZIN => 'Izin',
        self::CUTI => 'Cuti',
        self::ABSENT => 'Tanpa Absensi',
        self::HOLIDAY => 'Libur',
        self::UNRECORDED => 'Belum Tercatat',
    ];

    private const LEAVE = [self::IZIN, self::CUTI];

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? self::LABELS[self::UNRECORDED];
    }

    public static function filterOptions(bool $withLeave = true): array
    {
        return $withLeave
            ? self::LABELS
            : array_diff_key(self::LABELS, array_flip(self::LEAVE));
    }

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
