<?php

namespace App\Livewire\Admin\Karyawan;

use App\Mock\WorkScheduleData;
use App\Support\ArrayPagination;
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

    public function render(): View
    {
        $keyword = trim($this->search);

        $rows = collect(WorkScheduleData::employeeRows())
            ->filter(fn (array $employee): bool => $keyword === ''
                || Str::contains($employee['name'], $keyword, ignoreCase: true))
            ->values()
            ->all();

        return view('livewire.admin.karyawan.work-schedules', [
            'schedules' => WorkScheduleData::schedulesWithCounts(),
            'employees' => ArrayPagination::make($rows, $this->getPage(), 5, route('admin.karyawan.work-schedules.index')),
            'effectiveDateLabel' => CarbonImmutable::parse(WorkScheduleData::tomorrow())->locale('id')->translatedFormat('d F Y'),
        ]);
    }
}