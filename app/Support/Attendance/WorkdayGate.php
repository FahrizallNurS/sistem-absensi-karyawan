<?php

namespace App\Support\Attendance;

use App\Models\JadwalKerja;
use App\Models\PengajuanLembur;
use Carbon\CarbonInterface;

final class WorkdayGate
{
    public function allows(JadwalKerja $schedule, int $karyawanId, CarbonInterface $date): bool
    {
        return $schedule->isWorkday($date)
            || $this->hasApprovedOvertime($karyawanId, $date);
    }

    public function hasApprovedOvertime(int $karyawanId, CarbonInterface $date): bool
    {
        return PengajuanLembur::query()
            ->where('karyawan_id', $karyawanId)
            ->disetujuiPada($date)
            ->exists();
    }

    public function latestApprovedOvertimeEnd(int $karyawanId, CarbonInterface $date): ?string
    {
        return PengajuanLembur::query()
            ->where('karyawan_id', $karyawanId)
            ->disetujuiPada($date)
            ->max('jam_selesai');
    }
}