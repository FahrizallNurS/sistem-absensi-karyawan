<?php

namespace App\Actions\Recap;

use App\Models\Karyawan;
use App\Models\RekapPresensi;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class GetMonthlyRecapAction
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

    /**
     * Rekap bulanan karyawan aktif: jumlah hari per status dalam satu bulan.
     * Penghitungan dilakukan di database, hanya untuk karyawan pada halaman aktif.
     */
    public function execute(
        CarbonImmutable $month,
        string $search,
        int $perPage,
    ): LengthAwarePaginator {
        $employees = Karyawan::query()
            ->with('user:id,nama')
            ->activeMatching($search)
            ->orderedByName()
            ->paginate($perPage);

        $counts = $this->statusCounts($employees->modelKeys(), $month);

        return $employees->through(function (Karyawan $employee) use ($counts): array {
            $row = [
                'id' => $employee->id,
                'name' => $employee->user->nama,
                'employee_code' => $employee->employee_code,
            ];

            foreach (self::STATUS_COLUMNS as $key => $status) {
                $row[$key] = $counts[$employee->id][$status] ?? 0;
            }

            return $row;
        });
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