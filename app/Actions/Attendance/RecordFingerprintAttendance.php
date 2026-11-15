<?php

namespace App\Actions\Attendance;

use App\Actions\Biometric\ResolveFingerprintSlot;
use App\Actions\Notifications\NotifyAttendanceRecorded; // BARU
use App\Enums\SumberPresensi;
use App\Exceptions\Device\DeviceException;
use App\Models\Karyawan;
use App\Models\LogPresensi;
use App\Models\RekapPresensi;
use App\Support\Attendance\DailyPunches;
use App\Support\Attendance\ScheduleResolver;
use App\Support\Attendance\WorkdayGate;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class RecordFingerprintAttendance
{
    public function __construct(
        private readonly ResolveFingerprintSlot $slots,
        private readonly ScheduleResolver $schedules,
        private readonly DailyPunches $punches,
        private readonly RebuildDailyRecap $recap,
        private readonly NotifyAttendanceRecorded $notifier, 
        private readonly WorkdayGate $workdays,

    ) {
    }

    public function handle(string $uuid, int $slot, CarbonImmutable $receivedAt): AttendanceResult
    {
        // Kiriman ulang dari mesin: balas sukses dengan hasil yang sama.
        $existing = $this->findByUuid($uuid);
        if ($existing !== null) {
            return $this->resultFor($existing, duplicate: true);
        }

        try {
            return DB::transaction(fn () => $this->record($uuid, $slot, $receivedAt));
        } catch (UniqueConstraintViolationException $e) {
            // Dua request dengan uuid sama masuk bersamaan.
            $existing = $this->findByUuid($uuid);

            if ($existing === null) {
                throw $e;
            }

            return $this->resultFor($existing, duplicate: true);
        }
    }

    private function record(string $uuid, int $slot, CarbonImmutable $receivedAt): AttendanceResult
    {
        // Kunci baris registrasi: tap satu karyawan diproses berurutan.
        $registration = $this->slots->handle($slot, lock: true);

        if (! $registration->isEnrolled()) {
            throw DeviceException::slotNotEnrolled();
        }

        // Kunci juga baris karyawan, sama seperti presensi mobile, supaya tap mesin
        // dan tap mobile karyawan yang sama tidak bisa sama-sama menjadi tap pertama.
        Karyawan::query()
            ->whereKey($registration->karyawan_id)
            ->lockForUpdate()
            ->firstOrFail();

        $schedule = $this->schedules->forDate($registration->karyawan_id, $receivedAt);
        
         if (! $this->workdays->allows($schedule, $registration->karyawan_id, $receivedAt)) {
            throw DeviceException::nonWorkingDay();
        }

        // Semua tap dicatat sebagai jejak audit, termasuk tap masuk kedua.
        $log = LogPresensi::create([
            'uuid_presensi' => $uuid,
            'karyawan_id' => $registration->karyawan_id,
            'registrasi_biometrik_id' => $registration->id,
            'jenis_presensi' => $this->punches->expectedType($schedule, $registration->karyawan_id, $receivedAt),
            'sumber_presensi' => SumberPresensi::IotFingerprint,
            'waktu_presensi' => $receivedAt,
        ]);

        $recap = $this->recap->handle($registration->karyawan_id, $receivedAt);

        $this->notifier->handle($log, $recap); // BARU

        return $this->resultFor($log, duplicate: false);
    }

    private function findByUuid(string $uuid): ?LogPresensi
    {
        return LogPresensi::query()->where('uuid_presensi', $uuid)->first();
    }

    private function resultFor(LogPresensi $log, bool $duplicate): AttendanceResult
    {
        $log->loadMissing('karyawan.user');

        $shown = $this->punches->firstOfType($log->karyawan_id, $log->jenis_presensi, $log->waktu_presensi) ?? $log;

        $recap = RekapPresensi::query()
            ->where('karyawan_id', $log->karyawan_id)
            ->whereDate('tanggal_presensi', $log->waktu_presensi->toDateString())
            ->first();

        return new AttendanceResult(
            nama: $log->karyawan->user->nama,
            jenis: $shown->jenis_presensi,
            waktu: $shown->waktu_presensi,
            waktuMasuk: $recap?->waktu_masuk,
            menitTerlambat: (int) ($recap?->menit_terlambat ?? 0),
            duplikat: $duplicate,
        );
    }
}