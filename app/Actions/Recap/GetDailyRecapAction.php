<?php

namespace App\Actions\Recap;

use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Models\RekapPresensi;
use App\Support\Attendance\OvertimeDuration;
use App\Support\Attendance\PunchSources;
use App\Support\Attendance\ScheduleResolver;
use App\Support\Recap\RecapRow;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;

final class GetDailyRecapAction extends RecapAction
{
    public function __construct(
        private readonly SumApprovedOvertime $overtime,
        private readonly PunchSources $punchSources,
        private readonly ScheduleResolver $schedules,
    ) {}

    // Rekap harian: karyawan yang terdaftar sampai tanggal yang dipilih.
    protected function registrationCutoff(CarbonImmutable $period): CarbonImmutable
    {
        return $period;
    }

    // Hanya karyawan yang tanggal $period-nya hari kerja menurut jadwal efektifnya.
    protected function constrainEmployees(Builder $employees, CarbonImmutable $period): void
    {
        $candidateIds = (clone $employees)->pluck('karyawan.id')->all();

        $workingIds = array_keys(array_filter(
            $this->schedules->forEmployees($candidateIds, $period),
            fn (JadwalKerja $schedule): bool => $schedule->isWorkday($period),
        ));

        $employees->whereKey($workingIds);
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
                'late_minutes' => (int) ($recap?->menit_terlambat ?? 0),
                'overtime_hours' => OvertimeDuration::formatHours($overtime[$employee->id] ?? 0) ?? '0',
            ]);
        };
    }
}