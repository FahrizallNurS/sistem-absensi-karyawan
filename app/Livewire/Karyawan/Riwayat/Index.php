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
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Riwayat & Rekap Presensi milik karyawan yang sedang login (hanya lihat).
 *
 * Periode ($month) dan status ($status) memakai trait yang sama dengan panel
 * admin dan tersimpan di URL. Nilai di form ($filterMonth, $filterStatus)
 * hanya draf dan baru berlaku setelah tombol "Terapkan filter" ditekan.
 * Urutan ($sort) berlaku langsung karena kontrolnya ada di header tabel.
 */
#[Layout('layouts.karyawan', [
    'title' => 'Riwayat Presensi',
])]
class Index extends Component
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

    /**
     * Menimpa trait WithStatusFilter: reset mengembalikan semuanya ke default
     * (bulan ini, semua status, urutan terbaru).
     */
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
     * Riwayat bulan terpilih. Dipakai render() dan detail(); di-cache per request.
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

    /** Baris yang dibuka di sheet detail, atau null bila tidak ada / tidak ditemukan. */
    #[Computed]
    public function detail(): ?array
    {
        if ($this->detailDate === null) {
            return null;
        }

        return collect($this->history['rows'])->firstWhere('date_iso', $this->detailDate);
    }

    public function render(): View
    {
        $rows = $this->filterByStatus(collect($this->history['rows']));

        $rows = $this->sort === self::SORT_OLDEST
            ? $rows->sortBy('date_iso')
            : $rows->sortByDesc('date_iso');

        return view('livewire.karyawan.riwayat.index', [
            'formattedDate' => $this->today()->locale('id')->translatedFormat('l, d F Y'),
            'periodLabel' => $this->selectedMonth()->locale('id')->translatedFormat('F Y'),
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
     * Status yang boleh dipilih sama dengan Riwayat di panel admin.
     */
    protected function statusOptions(): array
    {
        return AttendanceRecordStatus::filterOptions();
    }

    /**
     * Periode dan status dari URL bisa saja diubah manual, jadi selalu divalidasi:
     * periode tidak valid kembali ke bulan ini, status tidak dikenal kembali
     * ke "Semua status".
     */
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

    /** Samakan isi form dengan filter yang sedang berlaku. */
    private function syncFilterInputs(): void
    {
        $this->filterMonth = $this->selectedMonth()->format('Y-m');
        $this->filterStatus = $this->status;
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('attendance.mobile.timezone'));
    }
}