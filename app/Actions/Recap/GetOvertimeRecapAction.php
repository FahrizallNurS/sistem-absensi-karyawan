<?php

namespace App\Actions\Recap;

use App\Models\Karyawan;
use App\Support\Attendance\OvertimeDuration;
use App\Support\Recap\RecapRow;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;

final class GetOvertimeRecapAction
{
    public function __construct(
        private readonly SumApprovedOvertime $overtime,
    ) {}

    /**
     * Rekap lembur bulanan karyawan aktif (hanya lembur yang disetujui).
     */
    public function execute(
        CarbonImmutable $month,
        string $search,
        int $perPage,
    ): LengthAwarePaginator {
        $employees = Karyawan::query()
            ->forRecap($search)
            ->paginate($perPage);

        $minutes = $this->overtime->execute(
            $employees->modelKeys(),
            $month->startOfMonth(),
            $month->endOfMonth(),
        );

        return $employees->through(fn (Karyawan $employee): array => RecapRow::make($employee, [
            'overtime_hours' => OvertimeDuration::formatHours($minutes[$employee->id] ?? 0) ?? '0',
        ]));
    }
}