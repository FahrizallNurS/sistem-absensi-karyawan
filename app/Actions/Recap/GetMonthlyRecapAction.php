<?php

namespace App\Actions\Recap;

use App\Models\Karyawan;
use App\Models\RekapPresensi;
use App\Support\Attendance\LatenessFormatter;
use App\Support\Recap\RecapRow;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class GetMonthlyRecapAction extends RecapAction
{

    private const STATUS_COLUMNS = [
        'present' => 'Hadir',
        'izin' => 'Izin',
        'cuti' => 'Cuti',
        'absent' => 'Tidak-Hadir',
    ];

    // Keterlambatan hanya tercatat pada hari berstatus Hadir.
    private const LATE_STATUS = 'Hadir';

    // Rekap bulanan: karyawan yang terdaftar sampai akhir bulan yang dipilih.
    protected function registrationCutoff(CarbonImmutable $period): CarbonImmutable
    {
        return $period->endOfMonth();
    }

    // Jumlah hari per status dan total keterlambatan dalam bulan dari $period.
    protected function rowResolver(array $employeeIds, CarbonImmutable $period): Closure
    {
        $counts = $this->statusCounts($employeeIds, $period);
        $lateMinutes = $this->lateMinutes($employeeIds, $period);

        return fn (Karyawan $employee): array => RecapRow::make($employee, [
            ...array_map(
                fn (string $status): int => $counts[$employee->id][$status] ?? 0,
                self::STATUS_COLUMNS,
            ),
            // Format jam & menit seperti riwayat mobile; 0 menit => null (tampil "—").
            'late_total' => LatenessFormatter::formatOrZero($lateMinutes[$employee->id] ?? 0),
        ]);
    }

    private function statusCounts(array $employeeIds, CarbonImmutable $month): array
    {
        return $this->monthlyRecords($employeeIds, $month)
            ->selectRaw('karyawan_id, status_kehadiran, COUNT(*) AS total')
            ->groupBy('karyawan_id', 'status_kehadiran')
            ->get()
            ->groupBy('karyawan_id')
            ->map(fn (Collection $rows): array => $rows
                ->pluck('total', 'status_kehadiran')
                ->map(fn ($total): int => (int) $total)
                ->all())
            ->all();
    }

    private function lateMinutes(array $employeeIds, CarbonImmutable $month): array
    {
        return $this->monthlyRecords($employeeIds, $month)
            ->where('status_kehadiran', self::LATE_STATUS)
            ->selectRaw('karyawan_id, SUM(menit_terlambat) AS total')
            ->groupBy('karyawan_id')
            ->pluck('total', 'karyawan_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    private function monthlyRecords(array $employeeIds, CarbonImmutable $month): Builder
    {
        return RekapPresensi::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->whereBetween('tanggal_presensi', [
                $month->startOfMonth()->toDateString(),
                $month->endOfMonth()->toDateString(),
            ]);
    }
}