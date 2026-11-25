<?php

namespace App\Livewire\Karyawan\Riwayat;

use App\Actions\Attendance\GetEmployeeAttendanceHistoryAction;
use App\Livewire\Concerns\WithMonthFilter;
use App\Livewire\Concerns\WithStatusFilter;
use App\Support\Attendance\AttendanceRecordStatus;
use App\Support\FilterDate;
use App\Support\Pagination\ArrayPagination;
use App\Support\Pagination\TablePagination;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Presensi extends Component
{
    use WithMonthFilter;
    use WithPagination;
    use WithStatusFilter;

    private const SORT_NEWEST = 'terbaru';

    private const SORT_OLDEST = 'terlama';

    private const SORT_OPTIONS = [
        self::SORT_NEWEST => 'Terbaru',
        self::SORT_OLDEST => 'Terlama',
    ];

    /** Draf form filter (belum berlaku). Periode berformat Y-m. */
    public string $filterMonth = '';

    public string $filterStatus = '';

    /** Urutan tanggal tabel. Default: terbaru. */
    #[Url(except: 'terbaru')]
    public string $sort = self::SORT_NEWEST;

    /** Tanggal (Y-m-d) baris yang sedang dibuka di sheet detail. */
    public ?string $detailDate = null;

    public function mount(): void
    {
        $this->normalizeFilters();
        $this->normalizeSort();
        $this->syncFilterInputs();
    }

    public function applyFilters(): void
    {
        $this->month = $this->filterMonth;
        $this->status = $this->filterStatus;

        $this->refreshFilters();
    }

    /** Reset mengembalikan semuanya ke default (bulan ini, semua status, terbaru). */
    public function clearFilters(): void
    {
        $this->month = '';
        $this->status = '';
        $this->sort = self::SORT_NEWEST;

        $this->refreshFilters();
    }

    public function updatedSort(): void
    {
        $this->normalizeSort();
        $this->resetPage();
    }

    public function openDetail(string $date): void
    {
        $this->detailDate = FilterDate::parse($date) !== null ? $date : null;
    }

    public function closeDetail(): void
    {
        $this->detailDate = null;
    }

    /**
     * Baris dan ringkasan untuk bulan terpilih. Satu-satunya sumber data
     * untuk card ringkasan, tabel, dan sheet detail.
     *
     * @return array{rows: list<array<string, mixed>>, summary: array<string, int>}
     */
    #[Computed]
    public function history(): array
    {
        return app(GetEmployeeAttendanceHistoryAction::class)->execute(
            Auth::user(),
            $this->selectedMonth(),
        );
    }

    /** Baris yang dibuka di sheet detail, atau null bila tidak ada. */
    #[Computed]
    public function detail(): ?array
    {
        if ($this->detailDate === null) {
            return null;
        }

        return $this->monthRows()->firstWhere('date_iso', $this->detailDate);
    }

    public function render(): View
    {
        return view('livewire.karyawan.riwayat.presensi', [
            'periodLabel' => $this->selectedMonth()->locale('id')->translatedFormat('F Y'),
            // Ringkasan mengikuti bulan terpilih, bukan filter status.
            'summary' => $this->history['summary'],
            'records' => ArrayPagination::make(
                $this->tableRows()->all(),
                $this->getPage(),
                TablePagination::PER_PAGE,
                request()->url(),
            ),
            'detail' => $this->detail,
            'statusOptions' => $this->statusOptions(),
            'sortOptions' => self::SORT_OPTIONS,
            'hasActiveFilters' => $this->hasActiveFilters(),
        ]);
    }

    protected function statusOptions(): array
    {
        return AttendanceRecordStatus::filterOptions(withLeave: false);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function monthRows(): Collection
    {
        return collect($this->history['rows']);
    }

    /**
     * Baris tabel: baris bulan terpilih, disaring status, lalu diurutkan.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function tableRows(): Collection
    {
        return $this->filterByStatus($this->monthRows())
            ->sortBy('date_iso', SORT_REGULAR, $this->sort === self::SORT_NEWEST)
            ->values();
    }

    private function refreshFilters(): void
    {
        $this->normalizeFilters();
        $this->syncFilterInputs();
        $this->closeDetail();
        $this->resetPage();
    }

    private function normalizeFilters(): void
    {
        $this->normalizeMonth();
        $this->status = $this->activeStatus();
    }

    private function normalizeSort(): void
    {
        if (! array_key_exists($this->sort, self::SORT_OPTIONS)) {
            $this->sort = self::SORT_NEWEST;
        }
    }

    private function syncFilterInputs(): void
    {
        $this->filterMonth = $this->selectedMonth()->format('Y-m');
        $this->filterStatus = $this->status;
    }
}