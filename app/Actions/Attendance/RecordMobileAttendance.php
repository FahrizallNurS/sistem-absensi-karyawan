<?php

namespace App\Actions\Attendance;

use App\Enums\JenisPresensi;
use App\Enums\SumberPresensi;
use App\Exceptions\Mobile\MobileAttendanceException;
use App\Models\Karyawan;
use App\Models\LogPresensi;
use App\Models\RekapPresensi;
use App\Models\User;
use App\Support\Attendance\AttendanceDay;
use App\Support\Attendance\Geofence;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class RecordMobileAttendance
{
    public function __construct(
        private readonly GetAttendanceDay $days,
        private readonly Geofence $geofence,
        private readonly RebuildDailyRecap $recap,
    ) {}

    public function handle(
        User $user,
        string $uuid,
        JenisPresensi $jenis,
        float $latitude,
        float $longitude,
        float $accuracy,
    ): MobileAttendanceResult {
        $employee = $user->karyawan
            ?? throw MobileAttendanceException::employeeNotFound();

        $now = CarbonImmutable::now(config('attendance.mobile.timezone'));

        try {
            return DB::transaction(
                fn (): MobileAttendanceResult => $this->record(
                    $employee,
                    $uuid,
                    $jenis,
                    $latitude,
                    $longitude,
                    $accuracy,
                    $now,
                )
            );
        } catch (UniqueConstraintViolationException $e) {
            $existing = LogPresensi::query()
                ->where('uuid_presensi', $uuid)
                ->first();

            if ($existing === null) {
                throw $e;
            }

            if ($existing->karyawan_id !== $employee->id) {
                throw MobileAttendanceException::uuidConflict();
            }

            return $this->resultFor($existing, duplicate: true);
        }
    }

    private function record(
        Karyawan $employee,
        string $uuid,
        JenisPresensi $jenis,
        float $latitude,
        float $longitude,
        float $accuracy,
        CarbonImmutable $now,
    ): MobileAttendanceResult {
        $employee = Karyawan::query()
            ->whereKey($employee->id)
            ->lockForUpdate()
            ->firstOrFail();

        $existing = LogPresensi::query()
            ->where('uuid_presensi', $uuid)
            ->first();

        if ($existing !== null) {
            if ($existing->karyawan_id !== $employee->id) {
                throw MobileAttendanceException::uuidConflict();
            }

            return $this->resultFor($existing, duplicate: true);
        }

        $day = $this->days->handle($employee, $now);

        $this->assertPunchIsAllowed($day, $jenis);

        $office = $day->office;

        if (
            $office === null
            || $office->latitude === null
            || $office->longitude === null
            || $office->radius_meter === null
        ) {
            throw MobileAttendanceException::officeNotConfigured();
        }

        $maxAccuracy = max(1, (int) config('attendance.mobile.max_accuracy_m'));

        if ($accuracy > $maxAccuracy) {
            throw MobileAttendanceException::accuracyTooLow($accuracy, $maxAccuracy);
        }

        $distance = $this->geofence->distanceMeters(
            $latitude,
            $longitude,
            (float) $office->latitude,
            (float) $office->longitude,
        );

        if ($distance > $office->radius_meter) {
            throw MobileAttendanceException::outsideRadius(
                $distance,
                $office->radius_meter,
            );
        }

        $log = LogPresensi::create([
            'uuid_presensi' => $uuid,
            'karyawan_id' => $employee->id,
            'lokasi_kantor_id' => $office->id,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'akurasi_meter' => $accuracy,
            'jarak_meter' => $distance,
            'kantor_nama' => $office->nama_kantor,
            'kantor_latitude' => (float) $office->latitude,
            'kantor_longitude' => (float) $office->longitude,
            'kantor_radius_meter' => $office->radius_meter,
            'jenis_presensi' => $jenis,
            'sumber_presensi' => SumberPresensi::MobileGps,
            'waktu_presensi' => $now,
        ]);

        $recap = $this->recap->handle($employee->id, $now);

        return $this->resultFor($log, duplicate: false, recap: $recap);
    }

    private function assertPunchIsAllowed(AttendanceDay $day, JenisPresensi $jenis): void
    {
        if ($jenis === JenisPresensi::Masuk) {
            if ($day->hasCheckedIn()) {
                throw MobileAttendanceException::alreadyCheckedIn();
            }

            return;
        }

        if (! $day->hasCheckedIn()) {
            throw MobileAttendanceException::notCheckedIn();
        }

        if ($day->hasCheckedOut()) {
            throw MobileAttendanceException::alreadyCheckedOut();
        }
    }

    private function resultFor(
        LogPresensi $log,
        bool $duplicate,
        ?RekapPresensi $recap = null,
    ): MobileAttendanceResult {
        $log->loadMissing('karyawan.user');

        $recap ??= RekapPresensi::query()
            ->where('karyawan_id', $log->karyawan_id)
            ->whereDate('tanggal_presensi', $log->waktu_presensi->toDateString())
            ->first();

        return new MobileAttendanceResult(
            uuid: $log->uuid_presensi,
            nama: $log->karyawan->user->nama,
            jenis: $log->jenis_presensi,
            waktu: $log->waktu_presensi,
            waktuMasuk: $recap?->waktu_masuk,
            menitTerlambat: (int) ($recap?->menit_terlambat ?? 0),
            duplikat: $duplicate,
            jarakMeter: $log->jarak_meter,
            kantorNama: $log->kantor_nama ?? $log->lokasiKantor?->nama_kantor,
        );
    }
}
