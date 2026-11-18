<?php

namespace App\Livewire\Admin\Karyawan;

use App\Support\Pagination\ArrayPagination;
use App\Support\Pagination\TablePagination;
use App\Support\Schedules\ScheduleOverview;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', ['title' => 'Pengaturan Jam Kerja | Presensi Pintar'])]
class WorkSchedules extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(ScheduleOverview $overview): View
    {
        $keyword = trim($this->search);

        $rows = collect($overview->employeeRows())
            ->filter(fn (array $employee): bool => $keyword === ''
                || Str::contains($employee['name'], $keyword, ignoreCase: true))
            ->values()
            ->all();

        return view('livewire.admin.karyawan.work-schedules', [
            'schedules' => $overview->scheduleRows(),
            'employees' => ArrayPagination::make(
                $rows,
                $this->getPage(),
                TablePagination::PER_PAGE,
                route('admin.karyawan.work-schedules.index'),
            ),
            'effectiveDateLabel' => CarbonImmutable::today('Asia/Jakarta')
                ->addDay()
                ->locale('id')
                ->translatedFormat('d F Y'),
        ]);
    }
}
