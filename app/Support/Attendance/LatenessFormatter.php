<?php

namespace App\Support\Attendance;

final class LatenessFormatter
{
    /**
     * Format "45m", "2j", atau "2j 15m". Null bila tidak terlambat.
     */
    public static function format(int $minutes): ?string
    {
        if ($minutes <= 0) {
            return null;
        }

        if ($minutes < 60) {
            return $minutes . 'm';
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($remainingMinutes === 0) {
            return $hours . 'j';
        }

        return $hours . 'j ' . $remainingMinutes . 'm';
    }

    public static function formatOrZero(int $minutes): string
    {
        return self::format($minutes) ?? '0m';
    }
}