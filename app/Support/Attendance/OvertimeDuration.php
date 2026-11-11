<?php

namespace App\Support\Attendance;

final class OvertimeDuration
{
    private const SECONDS_PER_DAY = 86400;

    public static function minutes(string $start, string $end): int
    {
        $seconds = self::toSeconds($end) - self::toSeconds($start);

        if ($seconds < 0) {
            $seconds += self::SECONDS_PER_DAY;
        }

        return intdiv($seconds, 60);
    }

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