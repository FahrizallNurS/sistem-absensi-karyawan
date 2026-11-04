<?php

namespace App\Actions\Attendance;

use App\Actions\Biometric\ResolveFingerprintSlot;
use App\Enums\SumberPresensi;
use App\Exceptions\Device\DeviceException;
use App\Models\LogPresensi;
use App\Models\RekapPresensi;
use App\Support\Attendance\PunchTypeResolver;
use App\Support\Attendance\ScheduleResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class RecordFingerprintAttendance
{
    public function __construct(
        private readonly ResolveFingerprintSlot $slots,
        private readonly ScheduleResolver $schedules,
        private readonly PunchTypeResolver $punchTypes,
        private readonly RebuildDailyRecap $recap,
    ) {
    }

    public function handle(string $uuid, int $slot, CarbonImmutable $scannedAt): AttendanceResult
    {
        $this->assertScanTimeIsPlausible($scannedAt);

        // Kiriman ulang dari mesin: balas sukses dengan hasil yang sama.
        $existing = $this->findByUuid($uuid);
        if ($existing !== null) {
            return $this->resultFor($existing, duplicate: true);
        }

        try {
            return DB::transaction(fn () => $this->record($uuid, $slot, $scannedAt));
        } catch (UniqueConstraintViolationException $e) {
            // Dua request dengan uuid sama masuk bersamaan.
            $existing = $this->findByUuid($uuid);

            if ($existing === null) {
                throw $e;
            }

            return $this->resultFor($existing, duplicate: true);
        }
    }

    private function record(string $uuid, int $slot, CarbonImmutable $scannedAt): AttendanceResult
    {
        // Kunci baris registrasi: tap satu karyawan diproses berurutan.
        $registration = $this->slots->handle($slot, lock: true);

        if (! $registration->isEnrolled()) {
            throw DeviceException::slotNotEnrolled();
        }

        $schedule = $this->schedules->forDate($registration->karyawan_id, $scannedAt);

        // Semua tap dicatat sebagai jejak audit, termasuk tap masuk kedua.
        $log = LogPresensi::create([
            'uuid_presensi' => $uuid,
            'karyawan_id' => $registration->karyawan_id,
            'registrasi_biometrik_id' => $registration->id,
            'jenis_presensi' => $this->punchTypes->resolve($schedule, $scannedAt),
            'sumber_presensi' => SumberPresensi::IotFingerprint,
            'waktu_presensi' => $scannedAt,
        ]);

        $this->recap->handle($registration->karyawan_id, $scannedAt);

        return $this->resultFor($log, duplicate: false);
    }

    private function assertScanTimeIsPlausible(CarbonImmutable $scannedAt): void
    {
        $latest = now()->addMinutes((int) config('attendance.scan_max_future_minutes'));
        $earliest = now()->subDays((int) config('attendance.scan_max_age_days'));

        if ($scannedAt->gt($latest) || $scannedAt->lt($earliest)) {
            throw DeviceException::scanTimeInvalid();
        }
    }

    private function findByUuid(string $uuid): ?LogPresensi
    {
        return LogPresensi::query()->where('uuid_presensi', $uuid)->first();
    }

    private function resultFor(LogPresensi $log, bool $duplicate): AttendanceResult
    {
        $log->loadMissing('karyawan.user');

        $recap = RekapPresensi::query()
            ->where('karyawan_id', $log->karyawan_id)
            ->whereDate('tanggal_presensi', $log->waktu_presensi->toDateString())
            ->first();

        return new AttendanceResult(
            nama: $log->karyawan->user->nama,
            jenis: $log->jenis_presensi,
            waktu: $log->waktu_presensi,
            waktuMasuk: $recap?->waktu_masuk,
            menitTerlambat: (int) ($recap?->menit_terlambat ?? 0),
            duplikat: $duplicate,
        );
    }
}