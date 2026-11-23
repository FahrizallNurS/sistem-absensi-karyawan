<?php

namespace App\Actions\Attendance;

use App\Actions\Notifications\NotifyAttendanceRecorded;
use App\Enums\JenisPresensi;
use App\Enums\SumberPresensi;
use App\Exceptions\Mobile\MobileAttendanceException;
use App\Models\Karyawan;
use App\Models\LogPresensi;
use App\Models\RekapPresensi;
use App\Models\User;
use App\Support\Attendance\AttendanceDay;
use App\Support\Attendance\DailyPunches;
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
        private readonly DailyPunches $punches,
        private readonly NotifyAttendanceRecorded $notifier,
    ) {}

    public function handle(
        User $user,
        string $uuid,
        JenisPresensi $jenis,
        float $latitude,
        float $longitude,
        float $accuracy,
        SumberPresensi $sumber = SumberPresensi::MobileGps,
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
                    $sumber,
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
        SumberPresensi $sumber = SumberPresensi::MobileGps,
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

        if (! $day->canPunch) {
            throw MobileAttendanceException::nonWorkingDay();
        }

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
            'sumber_presensi' => $sumber,
            'waktu_presensi' => $now,
        ]);

        $recap = $this->recap->handle($employee->id, $now);

        $this->notifier->handle($log, $recap);

        return $this->resultFor($log, duplicate: false, recap: $recap);
    }

    /**
     * Jenis ditentukan server dengan aturan yang sama seperti mesin IoT.
     * Jenis dari aplikasi yang tidak cocok ditolak, bukan dicatat diam-diam
     * sebagai jenis lain.
     */
    private function assertPunchIsAllowed(AttendanceDay $day, JenisPresensi $jenis): void
    {
        $expected = $day->expectedPunch;

        if ($jenis === $expected) {
            return;
        }

        // Aplikasi mengirim Keluar padahal belum ada tap masuk hari ini.
        if ($jenis === JenisPresensi::Keluar && ! $day->hasCheckedIn()) {
            throw MobileAttendanceException::notCheckedIn();
        }

        throw MobileAttendanceException::punchTypeMismatch($expected);
    }

    private function resultFor(
        LogPresensi $log,
        bool $duplicate,
        ?RekapPresensi $recap = null,
    ): MobileAttendanceResult {
        $log->loadMissing('karyawan.user');

        // Yang ditampilkan selalu tap pertama untuk jenis yang sama di hari itu,
        // sama seperti hasil mesin IoT.
        $shown = $this->punches->firstOfType($log->karyawan_id, $log->jenis_presensi, $log->waktu_presensi) ?? $log;

        $recap ??= RekapPresensi::query()
            ->where('karyawan_id', $log->karyawan_id)
            ->whereDate('tanggal_presensi', $log->waktu_presensi->toDateString())
            ->first();

        return new MobileAttendanceResult(
            uuid: $log->uuid_presensi,
            nama: $log->karyawan->user->nama,
            jenis: $shown->jenis_presensi,
            waktu: $shown->waktu_presensi,
            waktuMasuk: $recap?->waktu_masuk,
            menitTerlambat: (int) ($recap?->menit_terlambat ?? 0),
            duplikat: $duplicate,
            jarakMeter: $shown->jarak_meter,
            kantorNama: $shown->kantor_nama ?? $shown->lokasiKantor?->nama_kantor,
        );
    }
}