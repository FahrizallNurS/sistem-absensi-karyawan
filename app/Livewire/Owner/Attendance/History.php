<?php

namespace App\Livewire\Owner\Attendance;

use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\RekapPresensi;
use App\Models\User;
use App\Support\Profile\ProfilePhoto;
use App\Support\Attendance\PunchSources;
use App\Support\Pagination\ArrayPagination;
use Carbon\CarbonImmutable;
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

    private const MONTHS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    #[Locked]
    public array $employee = [];

    public string $startDate = '';

    public string $endDate = '';

    public string $statusFilter = 'semua';

    public function boot(): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->canAccessOwnerPanel(), 403);
    }

    public function mount(string $employeeId): void
    {
        abort_unless(ctype_digit($employeeId), 404);

        $employee = Karyawan::query()
            ->with('user')
            ->findOrFail((int) $employeeId);

        $name = $employee->user?->nama ?? 'Nama tidak tersedia';
        $this->employee = [
            'id' => $employee->id,
            'employee_code' => $employee->employee_code,
            'name' => $name,
            'initials' => $this->initials($name),
            'photo_url' => $employee->user ? ProfilePhoto::ownerUrl($employee->user) : null,
            'position' => $employee->jabatan,
            'division' => $employee->jabatan,
            'status' => $employee->user?->is_active ? 'Aktif' : 'Nonaktif',
        ];

        $today = CarbonImmutable::now($this->timezone());
        $this->startDate = $today->startOfMonth()->toDateString();
        $this->endDate = $today->toDateString();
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
        $today = CarbonImmutable::now($this->timezone());
        $this->startDate = $today->startOfMonth()->toDateString();
        $this->endDate = $today->toDateString();
        $this->statusFilter = 'semua';
        $this->resetPage();
    }

    #[Computed]
    public function historyRecords(): array
    {
        if (! $this->isValidDate($this->startDate) || ! $this->isValidDate($this->endDate)
            || $this->startDate > $this->endDate) {
            return [];
        }

        $employeeId = (int) $this->employee['id'];
        $sourceRecords = app(PunchSources::class)->between(
            [$employeeId],
            CarbonImmutable::parse($this->startDate, $this->timezone()),
            CarbonImmutable::parse($this->endDate, $this->timezone()),
        )[$employeeId] ?? [];

        $recaps = RekapPresensi::query()
            ->where('karyawan_id', $employeeId)
            ->whereBetween('tanggal_presensi', [$this->startDate, $this->endDate])
            ->orderByDesc('tanggal_presensi')
            ->get();

        $overtimeDates = PengajuanLembur::query()
            ->where('karyawan_id', $employeeId)
            ->where('status', 'Disetujui')
            ->whereBetween('tanggal_lembur', [$this->startDate, $this->endDate])
            ->pluck('tanggal_lembur')
            ->map(fn ($date): string => CarbonImmutable::parse($date, $this->timezone())->toDateString())
            ->flip();

        $records = [];

        foreach ($recaps as $recap) {
            $date = CarbonImmutable::parse($recap->tanggal_presensi->toDateString(), $this->timezone());

            if ($date->isWeekend()) {
                continue;
            }

            $dateKey = $date->toDateString();
            $isPresent = $recap->status_kehadiran === 'Hadir' && $recap->waktu_masuk !== null;
            $isLate = $isPresent && (int) ($recap->menit_terlambat ?? 0) > 0;
            $isOvertime = $isPresent && $overtimeDates->has($dateKey);
            $statusKey = match (true) {
                ! $isPresent => 'tidak-hadir',
                $isOvertime => 'lembur',
                $isLate => 'terlambat',
                default => 'hadir',
            };
            $label = match ($recap->status_kehadiran) {
                'Izin' => 'Izin',
                'Cuti' => 'Cuti',
                'Tidak-Hadir' => 'Tidak Hadir',
                default => match ($statusKey) {
                    'hadir' => 'Hadir',
                    'terlambat' => 'Terlambat',
                    'lembur' => 'Lembur',
                    default => 'Tidak Hadir',
                },
            };

            $records[$dateKey] = $this->formatRecord(
                $date,
                $recap->waktu_masuk?->timezone($this->timezone())->format('H:i'),
                $recap->waktu_keluar?->timezone($this->timezone())->format('H:i'),
                $statusKey,
                $label,
                $sourceRecords[$dateKey]['in'] ?? null,
                $sourceRecords[$dateKey]['out'] ?? null,
            );
        }

        $this->addApprovedLeaveRecords($records, PengajuanIzin::class, $employeeId, 'Izin');
        $this->addApprovedLeaveRecords($records, PengajuanCuti::class, $employeeId, 'Cuti');

        krsort($records);

        return array_values(array_filter($records, fn (array $record): bool =>
            $this->statusFilter === 'semua' || $record['display_status_key'] === $this->statusFilter
        ));
    }

    #[Computed]
    public function filteredHistory(): array
    {
        return $this->historyRecords;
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

    private function addApprovedLeaveRecords(array &$records, string $model, int $employeeId, string $label): void
    {
        $leaves = $model::query()
            ->where('karyawan_id', $employeeId)
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $this->endDate)
            ->whereDate('tanggal_selesai', '>=', $this->startDate)
            ->get(['tanggal_mulai', 'tanggal_selesai']);

        foreach ($leaves as $leave) {
            $date = CarbonImmutable::parse(max($leave->tanggal_mulai->toDateString(), $this->startDate), $this->timezone());
            $lastDate = CarbonImmutable::parse(min($leave->tanggal_selesai->toDateString(), $this->endDate), $this->timezone());

            for (; $date->lte($lastDate); $date = $date->addDay()) {
                if ($date->isWeekend()) {
                    continue;
                }

                $dateKey = $date->toDateString();

                if (! isset($records[$dateKey])) {
                    $records[$dateKey] = $this->formatRecord($date, null, null, 'tidak-hadir', $label);
                }
            }
        }
    }

    private function formatRecord(
        CarbonImmutable $date,
        ?string $checkIn,
        ?string $checkOut,
        string $statusKey,
        string $statusLabel,
        ?string $checkInSource = null,
        ?string $checkOutSource = null,
    ): array {
        return [
            'date' => $date->toDateString(),
            'date_label' => $date->format('d').' '.self::MONTHS[(int) $date->format('n')].' '.$date->format('Y'),
            'check_in' => $checkIn ?? '—',
            'check_in_source' => $checkInSource,
            'check_out' => $checkOut ?? '—',
            'check_out_source' => $checkOutSource,
            'display_status_key' => $statusKey,
            'display_status_label' => $statusLabel,
        ];
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = $parts[0] ?? '?';
        $last = count($parts) > 1 ? $parts[array_key_last($parts)] : '';

        return mb_strtoupper(mb_substr($first, 0, 1).mb_substr($last, 0, 1), 'UTF-8');
    }

    private function normalizeDate(string $property): void
    {
        if ($this->{$property} !== '' && ! $this->isValidDate($this->{$property})) {
            $this->{$property} = '';
        }
    }

    private function isValidDate(string $date): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    private function timezone(): string
    {
        return (string) config('attendance.mobile.timezone', 'Asia/Jakarta');
    }
}
