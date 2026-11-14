<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Url;

/**
 * State bersama tabel Rekap: pencarian nama dan jumlah baris per halaman.
 * Dipakai bersama WithPagination pada komponen yang menggunakannya.
 */
trait WithRecapTable
{
    protected const PER_PAGE = 10;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }
}