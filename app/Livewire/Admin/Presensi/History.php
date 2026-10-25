<?php

namespace App\Livewire\Admin\Presensi;

use App\Support\Mock\Attendance\AttendancePreviewData;
use App\Support\ArrayPagination;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', [
    'title' => 'Riwayat Presensi | Presensi Pintar',
])]
class History extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    #[Locked]
    public string $employeeKey;

    public function mount(string $employee): void
    {
        abort_unless(
            AttendancePreviewData::findEmployee($employee) !== null,
            404
        );

        $this->employeeKey = $employee;
    }

    public function render(): View
    {
        $rows = AttendancePreviewData::history(
            $this->employeeKey
        );

        $records = ArrayPagination::make(
            $rows,
            $this->getPage(),
            self::PER_PAGE,
            request()->url()
        );

        return view('livewire.admin.presensi.history', [
            'employee' => AttendancePreviewData::findEmployee(
                $this->employeeKey
            ),
            'records' => $records,
            'periodLabel' => AttendancePreviewData::historyPeriodLabel(),
        ]);
    }
}
