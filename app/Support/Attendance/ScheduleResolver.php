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
            ->whereDate('berlaku_mulai', '<=', $day)
            ->where(function ($query) use ($day): void {
                $query->whereNull('berlaku_sampai')
                    ->orWhereDate('berlaku_sampai', '>=', $day);
            })
            ->whereHas('jadwalKerja', fn ($query) => $query->where('is_active', true))
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->first();

        if ($assigned !== null) {
            return $assigned->jadwalKerja;
        }

        return JadwalKerja::query()
            ->where('is_default', true)
            ->where('is_active', true)
            ->orderBy('id')
            ->first()
            ?? throw DeviceException::scheduleNotConfigured();
    }
}