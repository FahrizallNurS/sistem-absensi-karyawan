<?php

namespace App\Livewire\Concerns;

use App\Support\Pagination\TablePagination;
use Livewire\Attributes\Url;

/**
 * State bersama tabel Rekap: pencarian nama dan jumlah baris per halaman.
 * Dipakai bersama WithPagination pada komponen yang menggunakannya.
 */
trait WithRecapTable
{
    protected const PER_PAGE = TablePagination::PER_PAGE;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }
}