<?php

namespace App\Livewire\Admin\Rekap;

use App\Actions\Recap\GetOvertimeRecapAction;
use App\Livewire\Concerns\WithMonthFilter;
use App\Livewire\Concerns\WithRecapTable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', [
    'title' => 'Rekap Lembur | Presensi Pintar',
])]
class Overtime extends Component
{
    use WithMonthFilter, WithPagination, WithRecapTable;

    public function mount(): void
    {
        $this->normalizeMonth();
    }

    public function render(GetOvertimeRecapAction $recap): View
    {
        return view('livewire.admin.rekap.overtime', [
            'records' => $recap->execute(
                month: $this->selectedMonth(),
                search: trim($this->search),
                perPage: self::PER_PAGE,
            ),
        ]);
    }
}