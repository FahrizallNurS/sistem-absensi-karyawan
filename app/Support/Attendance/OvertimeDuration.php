<?php

namespace App\Support\Attendance;

/**
 * Aturan tunggal (SSOT) durasi lembur: menghitung durasi, membulatkan,
 * dan memformat. Semua fitur yang menampilkan lembur wajib lewat class ini.
 */
final class OvertimeDuration
{
    private const SECONDS_PER_DAY = 86400;

    /**
     * Durasi lembur dalam menit dari dua string jam (H:i atau H:i:s).
     * Jam selesai lebih awal dari jam mulai dianggap melewati tengah malam.
     */
    public static function minutes(string $start, string $end): int
    {
        $seconds = self::toSeconds($end) - self::toSeconds($start);

        if ($seconds < 0) {
            $seconds += self::SECONDS_PER_DAY;
        }

        return intdiv($seconds, 60);
    }

    /**
     * Bulatkan ke bawah per kelipatan langkah pembulatan (config), mis. langkah 30:
     * 29 => 0, 30 => 30, 99 => 90. Sisa di bawah satu langkah tidak dihitung.
     */
    public static function rounded(int $minutes): int
    {
        $step = max(1, (int) config('attendance.overtime.rounding_step_minutes', 30));

        return intdiv(max(0, $minutes), $step) * $step;
    }

    /**
     * Format menit menjadi jam desimal (maks. 2 digit), mis. 90 => "1,5".
     * Mengembalikan null bila tidak ada lembur.
     */
    public static function formatHours(int $minutes): ?string
    {
        if ($minutes <= 0) {
            return null;
        }

        return rtrim(
            rtrim(number_format($minutes / 60, 2, ',', ''), '0'),
            ',',
        );
    }

    private static function toSeconds(string $time): int
    {
        [$hour, $minute, $second] = array_map('intval', explode(':', $time) + [0, 0, 0]);

        return $hour * 3600 + $minute * 60 + $second;
    }
}