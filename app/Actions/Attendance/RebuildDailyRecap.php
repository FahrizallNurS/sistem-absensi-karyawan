<?php

namespace App\Actions\Attendance;

use App\Enums\JenisPresensi;
use App\Models\LogPresensi;
use App\Models\RekapPresensi;
use App\Support\Attendance\LatenessCalculator;
use App\Support\Attendance\ScheduleResolver;
use Carbon\CarbonInterface;

final class RebuildDailyRecap
{
    public function __construct(
        private readonly ScheduleResolver $schedules,
        private readonly LatenessCalculator $lateness,
    ) {
    }

    public function handle(int $karyawanId, CarbonInterface $date): RekapPresensi
    {
        $logs = LogPresensi::query()
            ->where('karyawan_id', $karyawanId)
            ->whereBetween('waktu_presensi', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->orderBy('waktu_presensi')
            ->orderBy('id')
            ->get();

        // Yang dihitung selalu tap pertama per jenis; tap berulang hanya jejak audit.
        $firstIn = $logs->first(fn (LogPresensi $log) => $log->jenis_presensi === JenisPresensi::Masuk);
        $firstOut = $logs->first(fn (LogPresensi $log) => $log->jenis_presensi === JenisPresensi::Keluar);

        $schedule = $this->schedules->forDate($karyawanId, $date);

        return RekapPresensi::updateOrCreate(
            [
                'karyawan_id' => $karyawanId,
                'tanggal_presensi' => $date->toDateString(),
            ],
            [
                'jadwal_kerja_id' => $schedule->id,
                'waktu_masuk' => $firstIn?->waktu_presensi,
                'waktu_keluar' => $firstOut?->waktu_presensi,
                'status_kehadiran' => 'Hadir',
                'menit_terlambat' => $firstIn !== null
                    ? $this->lateness->minutesLate($schedule, $firstIn->waktu_presensi)
                    : null,
                'catatan' => $firstIn === null ? 'Tidak ada tap masuk' : null,
            ]
        );
    }
}