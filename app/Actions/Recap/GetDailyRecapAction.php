<?php

namespace App\Actions\Recap;

use App\Models\Karyawan;
use App\Models\RekapPresensi;
use App\Support\Attendance\OvertimeDuration;
use App\Support\Recap\RecapRow;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class GetDailyRecapAction
{
    public function __construct(
        private readonly SumApprovedOvertime $overtime,
    ) {}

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
            ->forRecap($search)
            ->paginate($perPage);

        $employeeIds = $employees->modelKeys();

        $recaps = RekapPresensi::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->where('tanggal_presensi', $date->toDateString())
            ->get(['karyawan_id', 'waktu_masuk', 'waktu_keluar', 'menit_terlambat'])
            ->keyBy('karyawan_id');

        $overtime = $this->overtime->execute($employeeIds, $date, $date);

        return $employees->through(function (Karyawan $employee) use ($recaps, $overtime): array {
            $recap = $recaps->get($employee->id);

            return RecapRow::make($employee, [
                'check_in' => $recap?->waktu_masuk?->format('H:i'),
                'check_out' => $recap?->waktu_keluar?->format('H:i'),
                'late_minutes' => $recap?->menit_terlambat,
                'overtime_hours' => OvertimeDuration::formatHours($overtime[$employee->id] ?? 0),
            ]);
        });
    }
}