<?php

namespace App\Support\Attendance;

use App\Exceptions\Device\DeviceException;
use App\Models\JadwalKaryawan;
use App\Models\JadwalKerja;
use Carbon\CarbonInterface;

final class ScheduleResolver
{
    /**
     * Jadwal yang berlaku untuk karyawan pada tanggal tertentu:
     * jadwal khusus (jadwal_karyawan) bila ada, kalau tidak, jadwal default.
     */
    public function forDate(int $karyawanId, CarbonInterface $date): JadwalKerja
    {
        $day = $date->toDateString();

        $assigned = JadwalKaryawan::query()
            ->with('jadwalKerja')
            ->where('karyawan_id', $karyawanId)
            ->berlakuPada($day)
            ->whereHas('jadwalKerja', fn ($query) => $query->where('is_active', true))
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->first();

        if ($assigned !== null) {
            return $this->effectiveVersion($assigned->jadwalKerja->grupId(), $day);
        }

        return JadwalKerja::query()
            ->where('is_default', true)
            ->aktif()
            ->orderBy('id')
            ->first()
            ?? throw DeviceException::scheduleNotConfigured();
    }

    private function effectiveVersion(int $groupId, string $day): JadwalKerja
    {
        return JadwalKerja::query()
            ->where(function ($query) use ($groupId): void {
                $query->whereKey($groupId)
                    ->orWhere('induk_jadwal_id', $groupId);
            })
            ->aktif()
            ->where(function ($query) use ($day): void {
                $query->whereNull('berlaku_mulai')
                    ->orWhereDate('berlaku_mulai', '<=', $day);
            })
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->first()
            ?? throw DeviceException::scheduleNotConfigured();
    }
}
