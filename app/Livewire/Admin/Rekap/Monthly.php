<?php

namespace App\Livewire\Admin\Rekap;

use App\Actions\Recap\GetMonthlyRecapAction;
use App\Livewire\Concerns\WithRecapTable;
use App\Support\FilterDate;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', [
    'title' => 'Rekap Bulanan | Presensi Pintar',
])]
class Monthly extends Component
{
    use WithPagination, WithRecapTable;

    private const MONTH_FORMAT = 'Y-m';

    #[Url(except: '')]
    public string $month = '';

    public function mount(): void
    {
        $this->month = $this->selectedMonth()->format(self::MONTH_FORMAT);
    }

    public function updatedMonth(): void
    {
        $this->month = $this->selectedMonth()->format(self::MONTH_FORMAT);
        $this->resetPage();
    }

    public function render(GetMonthlyRecapAction $recap): View
    {
        return view('livewire.admin.rekap.monthly', [
            'records' => $recap->execute(
                month: $this->selectedMonth(),
                search: trim($this->search),
                perPage: self::PER_PAGE,
            ),
        ]);
    }

    // Bulan tidak valid atau kosong kembali ke bulan ini.
    private function selectedMonth(): CarbonImmutable
    {
        return FilterDate::resolve($this->month, self::MONTH_FORMAT);
    }
}