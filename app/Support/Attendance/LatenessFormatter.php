<?php

namespace App\Support\Attendance;

final class LatenessFormatter
{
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
}
