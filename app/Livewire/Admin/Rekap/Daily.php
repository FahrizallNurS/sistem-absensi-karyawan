<?php

namespace App\Livewire\Admin\Rekap;

use App\Actions\Recap\GetDailyRecapAction;
use App\Livewire\Concerns\WithRecapTable;
use App\Support\FilterDate;
use App\Enums\RecapReport;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', [
    'title' => 'Rekap Harian | Presensi Pintar',
])]
class Daily extends Component
{
    use WithPagination, WithRecapTable;

    #[Url(except: '')]
    public string $date = '';

    public function mount(): void
    {
        $this->date = $this->selectedDate()->toDateString();
    }

    public function updatedDate(): void
    {
        $this->date = $this->selectedDate()->toDateString();
        $this->resetPage();
    }

    public function render(GetDailyRecapAction $recap): View
    {
        return view('livewire.admin.rekap.daily', [
            'report' => RecapReport::Daily,
            'records' => $recap->paginate(
                period: $this->selectedDate(),
                search: trim($this->search),
                perPage: self::PER_PAGE,
            ),
        ]);
    }

    // Tanggal tidak valid atau kosong kembali ke hari ini.
    private function selectedDate(): CarbonImmutable
    {
        return FilterDate::resolve($this->date);
    }
}