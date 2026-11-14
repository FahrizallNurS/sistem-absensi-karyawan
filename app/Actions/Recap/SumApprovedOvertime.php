<?php

namespace App\Actions\Recap;

use App\Enums\StatusPengajuan;
use App\Models\PengajuanLembur;
use App\Support\Attendance\OvertimeDuration;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class SumApprovedOvertime
{

    public function execute(
        array $employeeIds,
        CarbonInterface $from,
        CarbonInterface $to,
    ): array {
        return PengajuanLembur::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->whereBetween('tanggal_lembur', [$from->toDateString(), $to->toDateString()])
            ->where('status', StatusPengajuan::Disetujui->value)
            ->get(['karyawan_id', 'tanggal_lembur', 'jam_mulai', 'jam_selesai'])
            ->groupBy('karyawan_id')
            ->map(fn (Collection $overtimes): int => $overtimes
                ->groupBy(fn (PengajuanLembur $overtime): string => $overtime->tanggal_lembur->toDateString())
                ->sum(fn (Collection $day): int => OvertimeDuration::rounded(
                    $day->sum(fn (PengajuanLembur $overtime): int => OvertimeDuration::minutes(
                        $overtime->jam_mulai,
                        $overtime->jam_selesai,
                    )),
                )))
            ->all();
    }
}