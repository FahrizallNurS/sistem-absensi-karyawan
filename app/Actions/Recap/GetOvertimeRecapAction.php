<?php

namespace App\Actions\Recap;

use App\Models\Karyawan;
use App\Support\Attendance\OvertimeDuration;
use App\Support\Recap\RecapRow;
use Carbon\CarbonImmutable;
use Closure;

final class GetOvertimeRecapAction extends RecapAction
{
    public function __construct(
        private readonly SumApprovedOvertime $overtime,
    ) {}

    // Rekap lembur bulanan (hanya lembur yang disetujui).
    protected function rowResolver(array $employeeIds, CarbonImmutable $period): Closure
    {
        $minutes = $this->overtime->execute(
            $employeeIds,
            $period->startOfMonth(),
            $period->endOfMonth(),
        );

        return fn (Karyawan $employee): array => RecapRow::make($employee, [
            'overtime_hours' => OvertimeDuration::formatHours($minutes[$employee->id] ?? 0) ?? '0',
        ]);
    }
}