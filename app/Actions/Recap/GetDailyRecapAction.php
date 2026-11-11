<?php

namespace App\Actions\Recap;

use App\Enums\StatusPengajuan;
use App\Models\Karyawan;
use App\Models\PengajuanLembur;
use App\Models\RekapPresensi;
use App\Support\Attendance\OvertimeDuration;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class GetDailyRecapAction
{
    /**
     * Rekap harian karyawan aktif pada satu tanggal.
     * Hanya baris pada halaman aktif yang dicocokkan dengan rekap dan lembur.
     */
    public function execute(
        CarbonInterface $date,
        string $search,
        int $perPage,
    ): LengthAwarePaginator {
        $employees = Karyawan::query()
            ->with('user:id,nama')
            ->activeMatching($search)
            ->orderedByName()
            ->paginate($perPage);

        $employeeIds = $employees->modelKeys();
        $day = $date->toDateString();

        $recaps = RekapPresensi::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->where('tanggal_presensi', $day)
            ->get(['karyawan_id', 'waktu_masuk', 'waktu_keluar', 'menit_terlambat'])
            ->keyBy('karyawan_id');

        $overtime = $this->approvedOvertimeMinutes($employeeIds, $day);

        return $employees->through(function (Karyawan $employee) use ($recaps, $overtime): array {
            $recap = $recaps->get($employee->id);

            return [
                'id' => $employee->id,
                'name' => $employee->user->nama,
                'employee_code' => $employee->employee_code,
                'check_in' => $recap?->waktu_masuk?->format('H:i'),
                'check_out' => $recap?->waktu_keluar?->format('H:i'),
                'late_minutes' => $recap?->menit_terlambat,
                'overtime_hours' => OvertimeDuration::formatHours(
                    $overtime[$employee->id] ?? 0
                ),
            ];
        });
    }

    /**
     * Total menit lembur disetujui per karyawan pada satu tanggal.
     *
     * @param  array<int, int>  $employeeIds
     * @return array<int, int>
     */
    private function approvedOvertimeMinutes(array $employeeIds, string $day): array
    {
        return PengajuanLembur::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->whereDate('tanggal_lembur', $day)
            ->where('status', StatusPengajuan::Disetujui->value)
            ->get(['karyawan_id', 'jam_mulai', 'jam_selesai'])
            ->groupBy('karyawan_id')
            ->map(fn (Collection $items): int => $items->sum(
                fn (PengajuanLembur $overtime): int => OvertimeDuration::minutes(
                    $overtime->jam_mulai,
                    $overtime->jam_selesai,
                ),
            ))
            ->all();
    }
}