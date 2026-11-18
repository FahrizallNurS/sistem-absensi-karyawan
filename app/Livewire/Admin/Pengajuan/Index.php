<?php

namespace App\Livewire\Admin\Pengajuan;

use App\Actions\Submissions\ListSubmissionsAction;
use App\Enums\JenisPengajuan;
use App\Support\Pagination\TablePagination;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts::admin', [
    'title' => 'Manajemen Pengajuan | Presensi Pintar',
])]
class Index extends Component
{
    use WithPagination;
    private const STATUSES = [
        'menunggu',
        'semua',
        'disetujui',
        'ditolak',
    ];

    private const SORTS = [
        'terlama',
        'terbaru',
    ];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'menunggu')]
    public string $status = 'menunggu';

    #[Url(as: 'jenis', except: 'semua')]
    public string $jenis = 'semua';

    #[Url(as: 'start_date', except: '')]
    public string $startDate = '';

    #[Url(as: 'end_date', except: '')]
    public string $endDate = '';

    #[Url(as: 'sort', except: 'terlama')]
    public string $sort = 'terlama';

    public function mount(): void
    {
        if (! in_array($this->status, self::STATUSES, true)) {
            $this->status = 'menunggu';
        }

        if (JenisPengajuan::fromKey($this->jenis) === null) {
            $this->jenis = 'semua';
        }

        if (! in_array($this->sort, self::SORTS, true)) {
            $this->sort = 'terlama';
        }

        $this->startDate = $this->validDate($this->startDate);
        $this->endDate = $this->validDate($this->endDate);
        $this->normalizeDateRange();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedJenis(): void
    {
        if (JenisPengajuan::fromKey($this->jenis) === null) {
            $this->jenis = 'semua';
        }

        $this->resetPage();
    }

    public function updatedSort(): void
    {
        if (! in_array($this->sort, self::SORTS, true)) {
            $this->sort = 'terlama';
        }

        $this->resetPage();
    }

    public function updatedStartDate(): void
    {
        $this->startDate = $this->validDate($this->startDate);
        $this->normalizeDateRange();
        $this->resetPage();
    }

    public function updatedEndDate(): void
    {
        $this->endDate = $this->validDate($this->endDate);
        $this->normalizeDateRange();
        $this->resetPage();
    }

    public function setDateRange(string $startDate, string $endDate): void
    {
        $this->startDate = $this->validDate($startDate);
        $this->endDate = $this->validDate($endDate);
        $this->normalizeDateRange();
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        if (
            ! in_array($status, self::STATUSES, true)
            || $this->status === $status
        ) {
            return;
        }

        $this->status = $status;

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->jenis = 'semua';
        $this->startDate = '';
        $this->endDate = '';
        $this->sort = 'terlama';

        $this->resetPage();

        $this->dispatch('submission-date-reset');
    }

    public function render(): View
    {
        $action = app(ListSubmissionsAction::class);

        return view('livewire.admin.pengajuan.index', [
            'submissions' => $action->execute(
                search: $this->search,
                status: $this->status,
                type: $this->jenis,
                startDate: $this->startDate,
                endDate: $this->endDate,
                sort: $this->sort,
                perPage: TablePagination::PER_PAGE,
            ),
            'pendingCount' => $action->pendingCount(),
            'hasActiveFilters' => $this->hasActiveFilters(),
        ]);
    }

    private function hasActiveFilters(): bool
    {
        return trim($this->search) !== ''
            || $this->jenis !== 'semua'
            || $this->startDate !== ''
            || $this->endDate !== ''
            || $this->sort !== 'terlama';
    }

    private function normalizeDateRange(): void
    {
        if (
            $this->startDate !== ''
            && $this->endDate !== ''
            && $this->startDate > $this->endDate
        ) {
            [$this->startDate, $this->endDate] = [
                $this->endDate,
                $this->startDate,
            ];
        }
    }

    private function validDate(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        try {
            $date = CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $value,
                config('app.timezone'),
            );
        } catch (Throwable) {
            return '';
        }

        return $date !== false && $date->format('Y-m-d') === $value
            ? $value
            : '';
    }
}
