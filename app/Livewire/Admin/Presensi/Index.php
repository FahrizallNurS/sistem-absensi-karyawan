<?php

namespace App\Livewire\Admin\Presensi;

use App\Support\Mock\Attendance\AttendancePreviewData;
use App\Support\ArrayPagination;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', [
    'title' => 'Monitoring Presensi | Presensi Pintar',
])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    public function render(): View
    {
        $rows = AttendancePreviewData::rows();
        $records = ArrayPagination::make(
            $rows,
            $this->getPage(),
            self::PER_PAGE,
            request()->url()
        );

        return view('livewire.admin.presensi.index', [
            'records' => $records,
            'location' => AttendancePreviewData::location(),
            'dateLabel' => AttendancePreviewData::dateLabel(),
        ]);
    }
}
