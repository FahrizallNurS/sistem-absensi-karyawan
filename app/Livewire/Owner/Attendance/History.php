<?php

namespace App\Livewire\Owner\Attendance;

use App\Support\ArrayPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Riwayat Presensi Karyawan', 'livewirePage' => true])]
class History extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    private const STATUSES = ['semua', 'hadir', 'tidak-hadir', 'terlambat', 'lembur'];

    #[Locked]
    public array $employee = [];

    #[Locked]
    public array $historyRecords = [];

    public string $startDate = '2026-10-01';

    public string $endDate = '2026-10-31';

    public string $statusFilter = 'semua';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(string $employeeId): void
    {
        $samples = require resource_path('data/owner-panel-samples.php');
        $employee = collect($samples['employees'])->firstWhere('id', $employeeId);

        abort_unless($employee !== null && ($employee['office'] ?? null) === 'crog', 404);

        $employee['division'] = $employee['position'];
        $this->employee = $employee;
        $this->historyRecords = $samples['attendance_history'];
    }

    public function updatedStartDate(): void
    {
        $this->normalizeDate('startDate');
        $this->resetPage();
    }

    public function updatedEndDate(): void
    {
        $this->normalizeDate('endDate');
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        if (! in_array($this->statusFilter, self::STATUSES, true)) {
            $this->statusFilter = 'semua';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->startDate = '2026-10-01';
        $this->endDate = '2026-10-31';
        $this->statusFilter = 'semua';
        $this->resetPage();
    }

    #[Computed]
    public function filteredHistory(): array
    {
        $statusMap = [
            'lengkap' => 'hadir',
            'belum-tercatat' => 'tidak-hadir',
            'belum-keluar' => 'hadir',
        ];

        return array_values(array_filter(
            array_map(function (array $record) use ($statusMap): array {
                $statusKey = $statusMap[$record['status_key']] ?? $record['status_key'];
                $statusLabel = match ($statusKey) {
                    'hadir' => 'Hadir',
                    'tidak-hadir' => 'Tidak Hadir',
                    'terlambat' => 'Terlambat',
                    'lembur' => 'Lembur',
                    default => 'Tidak Hadir',
                };

                return array_merge($record, [
                    'display_status_key' => $statusKey,
                    'display_status_label' => $statusLabel,
                ]);
            }, $this->historyRecords),
            fn (array $record): bool => ($this->startDate === '' || $record['date'] >= $this->startDate)
                && ($this->endDate === '' || $record['date'] <= $this->endDate)
                && ($this->statusFilter === 'semua' || $record['display_status_key'] === $this->statusFilter)
        ));
    }

    #[Computed]
    public function paginatedHistory(): LengthAwarePaginator
    {
        return ArrayPagination::make(
            $this->filteredHistory,
            $this->getPage(),
            self::PER_PAGE,
            route('owner.presensi.riwayat', ['employeeId' => $this->employee['id']])
        );
    }

    #[Computed]
    public function paginationPages(): array
    {
        $totalPages = $this->paginatedHistory->lastPage();
        $currentPage = $this->paginatedHistory->currentPage();

        if ($totalPages <= 7) {
            return range(1, $totalPages);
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
        return view('livewire.owner.attendance.history');
    }

    private function normalizeDate(string $property): void
    {
        $date = $this->{$property};

        if ($date === '') {
            return;
        }

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            $this->{$property} = '';
        }
    }
}
