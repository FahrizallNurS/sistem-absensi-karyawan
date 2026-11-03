<?php

namespace App\Support\Attendance;

use App\Models\JadwalKerja;
use Carbon\CarbonInterface;

final class LatenessCalculator
{

    public function minutesLate(JadwalKerja $schedule, CarbonInterface $firstIn): int
    {
        $start = $firstIn->copy()->setTimeFromTimeString($schedule->jam_masuk);

        $elapsed = intdiv(max(0, $firstIn->getTimestamp() - $start->getTimestamp()), 60);

        return $elapsed > $schedule->toleransi_terlambat ? $elapsed : 0;
    }
    
}