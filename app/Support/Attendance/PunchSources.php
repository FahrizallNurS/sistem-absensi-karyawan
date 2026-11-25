<?php

namespace App\Support\Attendance;

use App\Enums\JenisPresensi;
use App\Models\LogPresensi;
use App\Models\RekapPresensi;
use Carbon\CarbonInterface;

final class PunchSources
{
    public function between(array $employeeIds, CarbonInterface $from, CarbonInterface $to): array
    {
        $sources = [];

        $logs = LogPresensi::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->whereBetween('waktu_presensi', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('waktu_presensi')
            ->orderBy('id')
            ->get(['karyawan_id', 'jenis_presensi', 'sumber_presensi', 'waktu_presensi']);

        foreach ($logs as $log) {
            $slot = $log->jenis_presensi === JenisPresensi::Masuk ? 'in' : 'out';
            $date = $log->waktu_presensi->toDateString();

            $sources[$log->karyawan_id][$date][$slot] ??= AttendanceSource::fromLog($log->sumber_presensi);
        }

        $autoCheckouts = RekapPresensi::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->whereBetween('tanggal_presensi', [$from->toDateString(), $to->toDateString()])
            ->where('keluar_otomatis', true)
            ->get(['karyawan_id', 'tanggal_presensi']);

        foreach ($autoCheckouts as $recap) {
            $date = $recap->tanggal_presensi->toDateString();

            $sources[$recap->karyawan_id][$date]['out'] = AttendanceSource::SYSTEM;
        }

        return $sources;
    }
}