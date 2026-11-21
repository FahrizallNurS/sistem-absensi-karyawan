<?php

namespace App\Actions\Recap;

use App\Models\Karyawan;
use App\Models\RekapPresensi;
use App\Support\Attendance\OvertimeDuration;
use App\Support\Attendance\PunchSources;
use App\Support\Recap\RecapRow;
use Carbon\CarbonImmutable;
use Closure;

final class GetDailyRecapAction extends RecapAction
{
    public function __construct(
        private readonly SumApprovedOvertime $overtime,
        private readonly PunchSources $punchSources,
    ) {}

    // Rekap harian: karyawan yang terdaftar sampai tanggal yang dipilih.
    protected function registrationCutoff(CarbonImmutable $period): CarbonImmutable
    {
        return $period;
    }

    // Rekap harian karyawan aktif pada satu tanggal ($period).
    protected function rowResolver(array $employeeIds, CarbonImmutable $period): Closure
    {
        $recaps = RekapPresensi::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->where('tanggal_presensi', $period->toDateString())
            ->get(['karyawan_id', 'waktu_masuk', 'waktu_keluar', 'menit_terlambat'])
            ->keyBy('karyawan_id');

        $overtime = $this->overtime->execute($employeeIds, $period, $period);
        $sources = $this->punchSources->between($employeeIds, $period, $period);
        $date = $period->toDateString();

        return function (Karyawan $employee) use ($recaps, $overtime, $sources, $date): array {
            $recap = $recaps->get($employee->id);

            return RecapRow::make($employee, [
                'check_in' => $recap?->waktu_masuk?->format('H:i'),
                'check_in_source' => $sources[$employee->id][$date]['in'] ?? null,
                'check_out' => $recap?->waktu_keluar?->format('H:i'),
                'check_out_source' => $sources[$employee->id][$date]['out'] ?? null,
                'late_minutes' => $recap?->menit_terlambat,
                'overtime_hours' => OvertimeDuration::formatHours($overtime[$employee->id] ?? 0),
            ]);
        };
    }
}
