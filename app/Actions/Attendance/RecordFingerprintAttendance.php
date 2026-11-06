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

        $schedule = $this->schedules->forDate($registration->karyawan_id, $receivedAt);

        // Tap pertama karyawan di hari itu (dari sumber mana pun) selalu Masuk.
        $hasPunchedToday = $this->hasPunchedToday($registration->karyawan_id, $receivedAt);

        // Semua tap dicatat sebagai jejak audit, termasuk tap masuk kedua.
        $log = LogPresensi::create([
            'uuid_presensi' => $uuid,
            'karyawan_id' => $registration->karyawan_id,
            'registrasi_biometrik_id' => $registration->id,
            'jenis_presensi' => $this->punchTypes->resolve($schedule, $receivedAt, $hasPunchedToday),
            'sumber_presensi' => SumberPresensi::IotFingerprint,
            'waktu_presensi' => $receivedAt,
        ]);

        $this->recap->handle($registration->karyawan_id, $receivedAt);

        return $this->resultFor($log, duplicate: false);
    }

    private function hasPunchedToday(int $karyawanId, CarbonImmutable $at): bool
    {
        return LogPresensi::query()
            ->where('karyawan_id', $karyawanId)
            ->whereBetween('waktu_presensi', [$at->startOfDay(), $at->endOfDay()])
            ->exists();
    }

    private function findByUuid(string $uuid): ?LogPresensi
    {
        return LogPresensi::query()->where('uuid_presensi', $uuid)->first();
    }

    /**
     * Yang ditampilkan ke karyawan selalu tap pertama untuk jenis yang sama di hari itu.
     * Tap berulang tetap tersimpan sebagai jejak audit, tapi tidak mengubah tampilan.
     */
    private function resultFor(LogPresensi $log, bool $duplicate): AttendanceResult
    {
        $log->loadMissing('karyawan.user');

        $shown = $this->firstTapOfDay($log);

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

    private function firstTapOfDay(LogPresensi $log): LogPresensi
    {
        return LogPresensi::query()
            ->where('karyawan_id', $log->karyawan_id)
            ->where('jenis_presensi', $log->jenis_presensi->value)
            ->whereBetween('waktu_presensi', [
                $log->waktu_presensi->copy()->startOfDay(),
                $log->waktu_presensi->copy()->endOfDay(),
            ])
            ->orderBy('waktu_presensi')
            ->orderBy('id')
            ->first() ?? $log;
    }
}