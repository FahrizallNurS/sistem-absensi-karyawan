<?php

namespace App\Actions\Attendance;

use App\Enums\JenisPresensi;
use App\Models\JadwalKerja;
use App\Models\LogPresensi;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\RekapPresensi;
use App\Support\Attendance\LatenessCalculator;
use App\Support\Attendance\ScheduleResolver;
use App\Support\Attendance\WorkdayGate;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class RebuildDailyRecap
{
    public function __construct(
        private readonly ScheduleResolver $schedules,
        private readonly LatenessCalculator $lateness,
        private readonly WorkdayGate $workdays,
    ) {
    }

    /**
     * Bangun ulang rekap satu karyawan pada satu tanggal dari log presensi.
     *
     * Mengembalikan null bila belum ada yang perlu dicatat: hari kerja yang
     * belum berakhir tanpa tap, atau hari libur tanpa tap maupun pengajuan.
     */
    public function handle(int $karyawanId, CarbonInterface $date): ?RekapPresensi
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

        $status = $this->resolveStatus(
            $schedule->isWorkday($date),
            $this->isClosed($date),
            $this->checkApprovedSubmission($karyawanId, $date),
            $firstIn !== null,
        );

        if ($status === null) {
            return null;
        }

        $missedCheckout = $firstIn !== null && $firstOut === null && in_array($status, ['Hadir', 'Libur'], true)
            ? $this->missedCheckout($karyawanId, $date, $schedule, $firstIn)
            : null;

        return RekapPresensi::updateOrCreate(
            [
                'karyawan_id' => $karyawanId,
                'tanggal_presensi' => $date->toDateString(),
            ],
            [
                'jadwal_kerja_id' => $schedule->id,
                'waktu_masuk' => $firstIn?->waktu_presensi,
                'waktu_keluar' => $missedCheckout ?? $firstOut?->waktu_presensi,
                'keluar_otomatis' => $missedCheckout !== null,
                'status_kehadiran' => $status,
                'menit_terlambat' => $firstIn !== null && $status === 'Hadir'
                    ? $this->lateness->minutesLate($schedule, $firstIn->waktu_presensi)
                    : null,
                'catatan' => $firstIn === null && $status === 'Hadir' ? 'Tidak ada tap masuk' : null,
            ]
        );
    }

    private function resolveStatus(
        bool $isWorkday,
        bool $isClosed,
        ?string $approvedStatus,
        bool $hasCheckIn,
    ): ?string {
        return match (true) {
            ! $isWorkday => ($hasCheckIn || $approvedStatus !== null) ? 'Libur' : null,
            $approvedStatus !== null => $approvedStatus,
            $hasCheckIn => 'Hadir',
            $isClosed => 'Tidak-Hadir',
            default => null,
        };
    }

     private function missedCheckout(
        int $karyawanId,
        CarbonInterface $date,
        JadwalKerja $schedule,
        LogPresensi $firstIn,
    ): ?CarbonInterface {
        $referenceTime = $this->workdays->latestApprovedOvertimeEnd($karyawanId, $date)
            ?? ($schedule->isWorkday($date) ? $schedule->jam_pulang : null);

        if ($referenceTime === null) {
            return null;
        }

        $reference = $firstIn->waktu_presensi->copy()->setTimeFromTimeString($referenceTime);

        if (! $firstIn->waktu_presensi->lt($reference)) {
            return null;
        }

        $deadline = $reference->copy()->addMinutes(
            (int) config('attendance.auto_checkout.grace_minutes', 120)
        );

        $now = CarbonImmutable::now(config('attendance.mobile.timezone'));

        return $now->gte($deadline) ? $reference : null;
    }

    // Hari dianggap berakhir setelah tengah malam di zona waktu presensi.
    private function isClosed(CarbonInterface $date): bool
    {
        $today = CarbonImmutable::now(config('attendance.mobile.timezone'))->toDateString();

        return $date->toDateString() < $today;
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

        return $cuti ? 'Cuti' : null;
    }
}