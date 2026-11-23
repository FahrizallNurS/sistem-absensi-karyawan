<?php

namespace App\Livewire\Karyawan\Riwayat;

use App\Actions\Attendance\GetEmployeeAttendanceHistoryAction;
use App\Livewire\Concerns\WithMonthFilter;
use App\Livewire\Concerns\WithStatusFilter;
use App\Support\Attendance\AttendanceRecordStatus;
use App\Support\FilterDate;
use App\Support\Pagination\ArrayPagination;
use App\Support\Pagination\TablePagination;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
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

        $this->normalizeFilters();
        $this->syncFilterInputs();
        $this->closeDetail();
        $this->resetPage();
    }

    /** Reset mengembalikan semuanya ke default (minggu ini, semua status, terbaru). */
    public function clearFilters(): void
    {
        $this->month = '';
        $this->status = '';
        $this->sort = self::SORT_NEWEST;

        $this->normalizeFilters();
        $this->syncFilterInputs();
        $this->closeDetail();
        $this->resetPage();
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

        return collect($this->visibleRows())->firstWhere('date_iso', $this->detailDate);
    }

    public function render(): View
    {
        $tz = config('attendance.mobile.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $isDefaultCurrentMonth = $this->month === '' || $this->selectedMonth()->isSameMonth($now);

        $rows = $this->filterByStatus($this->visibleRows());

        $rows = $this->sort === self::SORT_OLDEST
            ? $rows->sortBy('date_iso')
            : $rows->sortByDesc('date_iso');

        $weekStart = $now->startOfWeek(CarbonInterface::MONDAY)->locale('id');
        $weekEnd = $now->endOfWeek(CarbonInterface::SUNDAY)->locale('id');

        $periodLabel = $isDefaultCurrentMonth
            ? 'minggu ini ('.$weekStart->translatedFormat('d M').' – '.$weekEnd->translatedFormat('d M Y').')'
            : $this->selectedMonth()->locale('id')->translatedFormat('F Y');

        return view('livewire.karyawan.riwayat.presensi', [
            'periodLabel' => $periodLabel,
            'summary' => $this->history['summary'],
            'records' => ArrayPagination::make(
                $rows->values()->all(),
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

    /**
     * Bila tidak sedang memilih bulan lampau secara eksplisit, batasi hanya minggu berjalan (Senin – Minggu).
     */
    private function visibleRows()
    {
        $tz = config('attendance.mobile.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $isDefaultCurrentMonth = $this->month === '' || $this->selectedMonth()->isSameMonth($now);

        $rows = collect($this->history['rows']);

        if (! $isDefaultCurrentMonth) {
            return $rows;
        }

        $weekStart = $now->startOfWeek(CarbonInterface::MONDAY)->toDateString();
        $weekEnd = $now->endOfWeek(CarbonInterface::SUNDAY)->toDateString();

        $filtered = $rows->filter(
            static fn (array $row): bool => $row['date_iso'] >= $weekStart && $row['date_iso'] <= $weekEnd
        );

        if ($now->startOfWeek(CarbonInterface::MONDAY)->month !== $now->month) {
            $prevMonth = app(GetEmployeeAttendanceHistoryAction::class)->execute(
                Auth::user(),
                $now->subMonthNoOverflow(),
            );

            $prevFiltered = collect($prevMonth['rows'])->filter(
                static fn (array $row): bool => $row['date_iso'] >= $weekStart && $row['date_iso'] <= $weekEnd
            );

            $filtered = $prevFiltered->concat($filtered)->unique('date_iso');
        }

        return $filtered;
    }

    protected function statusOptions(): array
    {
        return AttendanceRecordStatus::filterOptions(withLeave: false);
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