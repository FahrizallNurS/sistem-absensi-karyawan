<?php

namespace App\Actions\Attendance;

use App\Enums\JenisPresensi;
use App\Models\LogPresensi;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\RekapPresensi;
use App\Models\JadwalKerja;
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

        $firstIn = $logs->first(fn (LogPresensi $log) => $log->jenis_presensi === JenisPresensi::Masuk);
        $firstOut = $logs->first(fn (LogPresensi $log) => $log->jenis_presensi === JenisPresensi::Keluar);

        $schedule = $this->schedules->forDate($karyawanId, $date);

        $approvedStatus = $this->checkApprovedSubmission($karyawanId, $date);

        $isWorkday = $this->isWorkday($schedule, $date);

        $statusKehadiran = $isWorkday
            ? ($approvedStatus ?? ($firstIn !== null ? 'Hadir' : 'Tidak-Hadir'))
            : 'Libur';

        return RekapPresensi::updateOrCreate(
            [
                'karyawan_id' => $karyawanId,
                'tanggal_presensi' => $date->toDateString(),
            ],
            [
                'jadwal_kerja_id' => $schedule->id,
                'waktu_masuk' => $firstIn?->waktu_presensi,
                'waktu_keluar' => $firstOut?->waktu_presensi,
                'status_kehadiran' => $statusKehadiran,
                'menit_terlambat' => $firstIn !== null && $statusKehadiran === 'Hadir'
                    ? $this->lateness->minutesLate($schedule, $firstIn->waktu_presensi)
                    : null,
                'catatan' => $firstIn === null && $statusKehadiran === 'Hadir' ? 'Tidak ada tap masuk' : null,
            ]
        );
    }

    private function checkApprovedSubmission(int $karyawanId, CarbonInterface $date): ?string
    {
        $dateString = $date->toDateString();

        $izin = PengajuanIzin::query()
            ->where('karyawan_id', $karyawanId)
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $dateString)
            ->whereDate('tanggal_selesai', '>=', $dateString)
            ->exists();

        if ($izin) {
            return 'Izin';
        }

        $cuti = PengajuanCuti::query()
            ->where('karyawan_id', $karyawanId)
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $dateString)
            ->whereDate('tanggal_selesai', '>=', $dateString)
            ->exists();

        if ($cuti) {
            return 'Cuti';
        }

        return null;
    }

    private function isWorkday(JadwalKerja $schedule, CarbonInterface $date): bool
    {
        $dayName = mb_strtolower($date->locale('id')->dayName);

        $hariKerja = $schedule->hari_kerja ?? ['senin', 'selasa', 'rabu', 'kamis', 'jumat'];

        return in_array($dayName, $hariKerja, true);
    }
}
