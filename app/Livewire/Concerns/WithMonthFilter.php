<?php

namespace App\Livewire\Concerns;

use App\Support\FilterDate;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Url;

/**
 * Filter bulan (Y-m) untuk tab Rekap. Panggil normalizeMonth() dari mount().
 * Dipakai bersama WithPagination.
 */
trait WithMonthFilter
{
    #[Url(except: '')]
    public string $month = '';

    public function updatedMonth(): void
    {
        $this->normalizeMonth();
        $this->resetPage();
    }

    // Bulan tidak valid atau kosong kembali ke bulan ini.
    protected function normalizeMonth(): void
    {
        $this->month = $this->selectedMonth()->format('Y-m');
    }

    protected function selectedMonth(): CarbonImmutable
    {
        return FilterDate::resolve($this->month, 'Y-m');
    }
}