<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * Filter status presensi yang dipakai bersama oleh Monitoring dan Riwayat.
 *
 * Komponen pemakai wajib memakai WithPagination dan mengimplementasikan statusOptions().
 */
trait WithStatusFilter
{
    #[Url(except: '')]
    public string $status = '';

    /**
     * @return array<string, string> status => label yang boleh dipilih
     */
    abstract protected function statusOptions(): array;

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset($this->filterProperties());
        $this->resetPage();
    }

    /**
     * Properti yang dikosongkan oleh clearFilters(). Override bila ada filter tambahan.
     *
     * @return list<string>
     */
    protected function filterProperties(): array
    {
        return ['status'];
    }

    protected function hasActiveFilters(): bool
    {
        return $this->activeStatus() !== '';
    }

    /**
     * Nilai dari URL bisa saja diubah manual, jadi selalu divalidasi terhadap opsi yang ada.
     */
    protected function activeStatus(): string
    {
        return array_key_exists($this->status, $this->statusOptions())
            ? $this->status
            : '';
    }

    protected function filterByStatus(Collection $rows): Collection
    {
        $status = $this->activeStatus();

        return $status === '' ? $rows : $rows->where('status', $status);
    }
}