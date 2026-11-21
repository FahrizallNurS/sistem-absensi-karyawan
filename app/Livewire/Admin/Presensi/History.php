<?php

namespace App\Livewire\Admin\Presensi;

use App\Actions\Attendance\GetAttendanceHistoryAction;
use App\Livewire\Concerns\WithStatusFilter;
use App\Models\Karyawan;
use App\Support\Attendance\AttendanceRecordStatus;
use App\Support\Attendance\LatenessFormatter;
use App\Support\Attendance\PunchSources;
use App\Support\Pagination\ArrayPagination;
use App\Support\Pagination\TablePagination;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts::admin', [
    'title' => 'Riwayat Presensi | Presensi Pintar',
])]
class History extends Component
{
    use WithPagination;
    use WithStatusFilter;
    private const MONTHS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    #[Locked]
    public int $employeeId;

    #[Url(except: '')]
    public string $month = '';

    #[Url(except: '')]
    public string $date = '';

    public function mount(string $employee): void
    {
        $employeeId = filter_var($employee, FILTER_VALIDATE_INT);

        abort_if($employeeId === false, 404);
        abort_unless(Karyawan::query()->whereKey($employeeId)->exists(), 404);

        $this->employeeId = $employeeId;

        $requestedDate = $this->parseDate($this->date)
            ?? $this->parseDate((string) request()->query('date', ''));

        if ($requestedDate !== null) {
            $this->date = $requestedDate->toDateString();
            $this->month = $requestedDate->format('Y-m');

            return;
        }

        $this->date = '';

        if ($this->month === '') {
            $queryMonth = request()->query('month');

            if (is_string($queryMonth)) {
                $this->month = $queryMonth;
            }
        }

        $this->month = $this->selectedMonth()->format('Y-m');
    }

    public function updatedMonth(): void
    {
        $this->date = '';
        $this->month = $this->selectedMonth()->format('Y-m');
        $this->resetPage();
    }

    /**
     * Riwayat menampilkan semua status, termasuk Izin & Cuti dari pengajuan yang disetujui.
     */
    protected function statusOptions(): array
    {
        return AttendanceRecordStatus::filterOptions();
    }

    public function render(): View
    {
        $employee = Karyawan::query()
            ->with('user')
            ->findOrFail($this->employeeId);

        $month = $this->selectedMonth();
        $focusDate = $this->parseDate($this->date);
        $focusDate = $focusDate?->format('Y-m') === $month->format('Y-m')
            ? $focusDate
            : null;
        $focusDateIso = $focusDate?->toDateString();

        $history = app(GetAttendanceHistoryAction::class)->execute(
            $employee->user,
            $month->format('Y-m'),
        );

        // Metode jam masuk/keluar per tanggal; kosong untuk data tanpa log presensi.
        $sources = app(PunchSources::class)->between(
            [$employee->id],
            $month,
            $month->endOfMonth(),
        )[$employee->id] ?? [];

        $rows = collect($history['riwayat'])
            ->map(function (array $item) use ($focusDateIso, $sources): array {
                $lateLabel = LatenessFormatter::format($item['menit_terlambat'] ?? 0);

                return [
                    'date' => $this->formatDate($item['tanggal']),
                    'date_iso' => $item['tanggal'],
                    'check_in' => $item['waktu_masuk'],
                    'check_in_source' => $sources[$item['tanggal']]['in'] ?? null,
                    'check_out' => $item['waktu_keluar'],
                    'check_out_source' => $sources[$item['tanggal']]['out'] ?? null,
                    'late' => $lateLabel,
                    'status' => AttendanceRecordStatus::resolve(
                        $item['status'],
                        $item['waktu_masuk'] !== null,
                        $item['waktu_keluar'] !== null,
                    ),
                    'is_highlighted' => $focusDateIso !== null
                        && $item['tanggal'] === $focusDateIso,
                ];
            });

        // Dicek sebelum disaring, supaya filter status tidak terbaca sebagai "tanggal tidak ada".
        $focusDateExists = $rows->contains('is_highlighted', true);

        $rows = $this->filterByStatus($rows)->values()->all();

        $focusIndex = $focusDateIso === null
            ? false
            : collect($rows)->search(
                fn (array $row): bool => $row['is_highlighted']
            );

        if ($focusIndex !== false && ! array_key_exists('page', $this->paginators)) {
                $this->setPage(intdiv($focusIndex, TablePagination::PER_PAGE) + 1);
        }

        $records = ArrayPagination::make(
            $rows,
            $this->getPage(),
            TablePagination::PER_PAGE,
            request()->url()
        );

        return view('livewire.admin.presensi.history', [
            'employee' => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'name' => $employee->user->nama,
                'photo_url' => $employee->user->profile_photo_url,
                'position' => $employee->jabatan,
                'account_status' => $employee->user->is_active ? 'active' : 'inactive',
            ],
            'records' => $records,
            'month' => $month->format('Y-m'),
            'periodLabel' => $this->formatPeriod($month),
            'focusDate' => $focusDateIso ?? '',
            'focusDateLabel' => $focusDateIso === null
                ? ''
                : $this->formatDate($focusDateIso),
            'focusDateFound' => $focusDateExists,
            'focusDateHidden' => $focusDateExists && $focusIndex === false,
            'statusOptions' => $this->statusOptions(),
            'hasActiveFilters' => $this->hasActiveFilters(),
        ]);
    }

    private function parseDate(string $date): ?CarbonImmutable
    {
        if ($date === '') {
            return null;
        }

        try {
            $parsed = CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $date,
                config('attendance.mobile.timezone'),
            );
        } catch (Throwable) {
            return null;
        }

        return $parsed === false ? null : $parsed;
    }

    private function selectedMonth(): CarbonImmutable
    {
        $timezone = config('attendance.mobile.timezone');

        try {
            $month = CarbonImmutable::createFromFormat('Y-m', $this->month, $timezone);
        } catch (Throwable) {
            $month = false;
        }

        if ($month === false) {
            $now = CarbonImmutable::now($timezone);

            $this->month = $now->format('Y-m');

            return $now->startOfMonth();
        }

        return $month->startOfMonth();
    }

    private function formatDate(string $date): string
    {
        $date = CarbonImmutable::parse($date);

        return $date->format('d').' '
            .self::MONTHS[(int) $date->format('n')].' '
            .$date->format('Y');
    }

    private function formatPeriod(CarbonImmutable $month): string
    {
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        return $start->format('d').' '
            .self::MONTHS[(int) $start->format('n')].' '
            .$start->format('Y').' - '
            .$end->format('d').' '
            .self::MONTHS[(int) $end->format('n')].' '
            .$end->format('Y');
    }
}