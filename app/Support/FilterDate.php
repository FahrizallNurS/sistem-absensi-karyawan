<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

final class FilterDate
{

    public static function parse(string $value, string $format = 'Y-m-d'): ?CarbonImmutable
    {
        $value = trim($value);

        try {
            $date = CarbonImmutable::createFromFormat(
                '!'.$format,
                $value,
                self::timezone(),
            );
        } catch (Throwable) {
            return null;
        }

        return $date !== false && $date->format($format) === $value
            ? $date
            : null;
    }

    public static function resolve(string $value, string $format = 'Y-m-d'): CarbonImmutable
    {
        return self::parse($value, $format)
            ?? self::parse(CarbonImmutable::now(self::timezone())->format($format), $format);
    }

    private static function timezone(): string
    {
        return config('attendance.mobile.timezone');
    }
}