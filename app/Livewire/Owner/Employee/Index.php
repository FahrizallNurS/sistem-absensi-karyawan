<?php

namespace App\Livewire\Owner\Employee;

use App\Support\ArrayPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Data Karyawan', 'livewirePage' => true])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    private const STATUSES = ['semua', 'aktif', 'nonaktif'];

    #[Locked]
    public array $employeeSamples = [];

    public string $search = '';

    public string $statusFilter = 'semua';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(): void
    {
        $samples = require resource_path('data/owner-panel-samples.php');
        $this->employeeSamples = $samples['employees'];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setStatusFilter(string $status): void
    {
        if (! in_array($status, self::STATUSES, true)) {
            return;
        }

        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        if (! in_array($this->statusFilter, self::STATUSES, true)) {
            $this->statusFilter = 'semua';
        }

        $this->resetPage();
    }

    #[Computed]
    public function filteredEmployees(): array
    {
        $query = mb_strtolower(trim($this->search), 'UTF-8');

        return array_values(array_filter($this->employeeSamples, function (array $employee) use ($query): bool {
            if (($employee['office'] ?? null) !== 'crog') {
                return false;
            }

            if ($this->statusFilter !== 'semua' && ($employee['status_key'] ?? null) !== $this->statusFilter) {
                return false;
            }

            $searchable = mb_strtolower(implode(' ', [
                $employee['name'] ?? '',
                $employee['id'] ?? '',
                $employee['position'] ?? '',
                $employee['email'] ?? '',
            ]), 'UTF-8');

            return $query === '' || str_contains($searchable, $query);
        }));
    }

    #[Computed]
    public function paginatedEmployees(): LengthAwarePaginator
    {
        return ArrayPagination::make(
            $this->filteredEmployees,
            $this->getPage(),
            self::PER_PAGE,
            route('owner.karyawan')
        );
    }

    #[Computed]
    public function paginationPages(): array
    {
        $totalPages = $this->paginatedEmployees->lastPage();
        $currentPage = $this->paginatedEmployees->currentPage();

        if ($totalPages <= 7) {
            return $totalPages > 0 ? range(1, $totalPages) : [];
        }

        $visiblePages = [1];

        if ($currentPage > 3) {
            $visiblePages[] = '…';
        }

        for ($page = max(2, $currentPage - 1); $page <= min($totalPages - 1, $currentPage + 1); $page++) {
            $visiblePages[] = $page;
        }

        if ($currentPage < $totalPages - 2) {
            $visiblePages[] = '…';
        }

        $visiblePages[] = $totalPages;

        return $visiblePages;
    }

    public function render(): View
    {
        return view('livewire.owner.employee.index');
    }
}
