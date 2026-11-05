<?php

namespace App\Support\Attendance;

final class Geofence
{
    private const EARTH_RADIUS_METERS = 6371000;

    public function distanceMeters(
        float $fromLatitude,
        float $fromLongitude,
        float $toLatitude,
        float $toLongitude,
    ): float {
        $latitudeDelta = deg2rad($toLatitude - $fromLatitude);
        $longitudeDelta = deg2rad($toLongitude - $fromLongitude);

        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($fromLatitude))
            * cos(deg2rad($toLatitude))
            * sin($longitudeDelta / 2) ** 2;

        return round(
            self::EARTH_RADIUS_METERS * 2 * atan2(sqrt($a), sqrt(1 - $a)),
            2,
        );
    }
}
