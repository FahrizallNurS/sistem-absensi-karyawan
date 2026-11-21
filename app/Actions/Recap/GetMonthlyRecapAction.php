<?php

namespace App\Actions\Recap;

use App\Models\Karyawan;
use App\Models\RekapPresensi;
use App\Support\Recap\RecapRow;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Collection;

final class GetMonthlyRecapAction extends RecapAction
{
    /**
     * Kolom rekap => nilai status_kehadiran yang dihitung.
     * Sumber datanya sama dengan ringkasan riwayat presensi mobile.
     */
    private const STATUS_COLUMNS = [
        'present' => 'Hadir',
        'izin' => 'Izin',
        'cuti' => 'Cuti',
        'absent' => 'Tidak-Hadir',
    ];

    // Rekap bulanan: karyawan yang terdaftar sampai akhir bulan yang dipilih.
    protected function registrationCutoff(CarbonImmutable $period): CarbonImmutable
    {
        return $period->endOfMonth();
    }

    // Jumlah hari per status dalam bulan dari $period.
    protected function rowResolver(array $employeeIds, CarbonImmutable $period): Closure
    {
        $counts = $this->statusCounts($employeeIds, $period);

        return fn (Karyawan $employee): array => RecapRow::make(
            $employee,
            array_map(
                fn (string $status): int => $counts[$employee->id][$status] ?? 0,
                self::STATUS_COLUMNS,
            ),
        );
    }

    /**
     * Jumlah baris rekap per karyawan per status dalam satu bulan.
     *
     * @param  array<int, int>  $employeeIds
     * @return array<int, array<string, int>>
     */
    private function statusCounts(array $employeeIds, CarbonImmutable $month): array
    {
        return RekapPresensi::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->whereBetween('tanggal_presensi', [
                $month->startOfMonth()->toDateString(),
                $month->endOfMonth()->toDateString(),
            ])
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
}
