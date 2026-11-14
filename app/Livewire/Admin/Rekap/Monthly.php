<?php

namespace App\Livewire\Admin\Rekap;

use App\Actions\Recap\GetMonthlyRecapAction;
use App\Livewire\Concerns\WithMonthFilter;
use App\Livewire\Concerns\WithRecapTable;
use App\Enums\RecapReport;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', [
    'title' => 'Rekap Bulanan | Presensi Pintar',
])]
class Monthly extends Component
{
    use WithMonthFilter, WithPagination, WithRecapTable;

    public function mount(): void
    {
        $this->normalizeMonth();
    }

    public function render(GetMonthlyRecapAction $recap): View
    {
        return view('livewire.admin.rekap.monthly', [
            'report' => RecapReport::Monthly,
            'records' => $recap->paginate(
                period: $this->selectedMonth(),
                search: trim($this->search),
                perPage: self::PER_PAGE,
            ),
        ]);
    }
}