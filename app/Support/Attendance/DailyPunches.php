<?php

namespace App\Support\Attendance;

use App\Enums\JenisPresensi;
use App\Models\JadwalKerja;
use App\Models\LogPresensi;
use Carbon\CarbonInterface;

final class DailyPunches
{
    public function __construct(
        private readonly PunchTypeResolver $punchTypes,
    ) {
    }

    public function expectedType(JadwalKerja $schedule, int $karyawanId, CarbonInterface $at): JenisPresensi
    {
        return $this->punchTypes->resolve($schedule, $at, $this->hasAny($karyawanId, $at));
    }

    public function hasAny(int $karyawanId, CarbonInterface $at): bool
    {
        return LogPresensi::query()
            ->where('karyawan_id', $karyawanId)
            ->whereBetween('waktu_presensi', [$at->copy()->startOfDay(), $at->copy()->endOfDay()])
            ->exists();
    }

    public function firstOfType(int $karyawanId, JenisPresensi $jenis, CarbonInterface $at): ?LogPresensi
    {
        return LogPresensi::query()
            ->where('karyawan_id', $karyawanId)
            ->where('jenis_presensi', $jenis->value)
            ->whereBetween('waktu_presensi', [$at->copy()->startOfDay(), $at->copy()->endOfDay()])
            ->orderBy('waktu_presensi')
            ->orderBy('id')
            ->first();
    }
}