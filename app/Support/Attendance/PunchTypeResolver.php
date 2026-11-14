<?php

namespace App\Support\Attendance;

use App\Enums\JenisPresensi;
use App\Models\JadwalKerja;
use Carbon\CarbonInterface;

final class PunchTypeResolver
{
    public function resolve(
        JadwalKerja $schedule,
        CarbonInterface $scannedAt,
        bool $hasPunchedToday,
    ): JenisPresensi {
        // Tap pertama di hari itu selalu Masuk, walau jamnya sudah di zona keluar.
        // Keterlambatannya tetap dihitung dari jam masuk jadwal.
        if (! $hasPunchedToday) {
            return JenisPresensi::Masuk;
        }

        $start = $scannedAt->copy()->setTimeFromTimeString($schedule->jam_masuk);
        $end = $scannedAt->copy()->setTimeFromTimeString($schedule->jam_pulang);

        $midpoint = $start->copy()->addSeconds(
            intdiv($end->getTimestamp() - $start->getTimestamp(), 2)
        );

        return $scannedAt->lt($midpoint) ? JenisPresensi::Masuk : JenisPresensi::Keluar;
    }
}