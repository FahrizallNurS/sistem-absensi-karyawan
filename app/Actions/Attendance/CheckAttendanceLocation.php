<?php

namespace App\Actions\Attendance;

use App\Exceptions\Mobile\MobileAttendanceException;
use App\Models\LokasiKantor;
use App\Models\User;
use App\Support\Attendance\Geofence;
use Carbon\CarbonImmutable;

final class CheckAttendanceLocation
{
    public function __construct(
        private readonly Geofence $geofence,
    ) {}

    public function handle(
        User $user,
        float $latitude,
        float $longitude,
        float $accuracy,
    ): AttendanceLocationResult {
        if ($user->karyawan === null) {
            throw MobileAttendanceException::employeeNotFound();
        }

        $office = LokasiKantor::query()
            ->active()
            ->orderBy('id')
            ->first();

        if (
            $office === null
            || $office->latitude === null
            || $office->longitude === null
            || $office->radius_meter === null
        ) {
            throw MobileAttendanceException::officeNotConfigured();
        }

        $maxAccuracy = max(1, (int) config('attendance.mobile.max_accuracy_m'));

        $distance = $this->geofence->distanceMeters(
            $latitude,
            $longitude,
            (float) $office->latitude,
            (float) $office->longitude,
        );

        $insideRadius = $distance <= $office->radius_meter;
        $accuracyValid = $accuracy <= $maxAccuracy;
        $canAttend = $insideRadius && $accuracyValid;

        [$code, $message] = match (true) {
            ! $accuracyValid => [
                'GPS_ACCURACY_TOO_LOW',
                'Akurasi GPS terlalu rendah. Pindah ke area terbuka lalu coba lagi.',
            ],
            ! $insideRadius => [
                'OUTSIDE_OFFICE_RADIUS',
                'Anda berada di luar radius kantor.',
            ],
            default => [
                'OK',
                'Lokasi valid. Anda berada di dalam area kantor.',
            ],
        };

        return new AttendanceLocationResult(
            bisaPresensi: $canAttend,
            kodeStatus: $code,
            pesan: $message,
            latitude: $latitude,
            longitude: $longitude,
            akurasiMeter: $accuracy,
            jarakMeter: $distance,
            radiusMeter: $office->radius_meter,
            maksimalAkurasiMeter: $maxAccuracy,
            diDalamRadius: $insideRadius,
            akurasiValid: $accuracyValid,
            kantor: $office,
            diperiksaPada: CarbonImmutable::now(config('attendance.mobile.timezone')),
        );
    }
}
