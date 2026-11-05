<?php

namespace App\Livewire\Admin\Presensi;

use App\Actions\Attendance\GetAttendanceHistoryAction;
use App\Models\Karyawan;
use App\Support\ArrayPagination;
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

    private const PER_PAGE = 5;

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

    public function mount(string $employee): void
    {
        $employeeId = filter_var($employee, FILTER_VALIDATE_INT);

        abort_if($employeeId === false, 404);
        abort_unless(Karyawan::query()->whereKey($employeeId)->exists(), 404);

        $this->employeeId = $employeeId;
        $this->month = $this->selectedMonth()->format('Y-m');
    }

    public function updatedMonth(): void
    {
        $this->month = $this->selectedMonth()->format('Y-m');
        $this->resetPage();
    }

    public function render(): View
    {
        $employee = Karyawan::query()
            ->with('user')
            ->findOrFail($this->employeeId);

        $month = $this->selectedMonth();
        $history = app(GetAttendanceHistoryAction::class)->execute(
            $employee->user,
            $month->format('Y-m'),
        );

        $rows = collect($history['riwayat'])
            ->map(function (array $item): array {
                return [
                    'date' => $this->formatDate($item['tanggal']),
                    'check_in' => $item['waktu_masuk'],
                    'check_out' => $item['waktu_keluar'],
                    'status' => $this->recordStatus(
                        $item['status'],
                        $item['waktu_masuk'],
                        $item['waktu_keluar'],
                    ),
                ];
            })
            ->all();

        $records = ArrayPagination::make(
            $rows,
            $this->getPage(),
            self::PER_PAGE,
            request()->url()
        );

        return view('livewire.admin.presensi.history', [
            'employee' => [
                'id' => $employee->id,
                'employee_code' => 'EMP-'.str_pad((string) $employee->id, 4, '0', STR_PAD_LEFT),
                'name' => $employee->user->nama,
                'position' => $employee->jabatan,
                'account_status' => $employee->user->is_active ? 'active' : 'inactive',
            ],
            'records' => $records,
            'month' => $month->format('Y-m'),
            'periodLabel' => $this->formatPeriod($month),
        ]);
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

    private function recordStatus(string $status, ?string $checkIn, ?string $checkOut): string
    {
        return match ($status) {
            'Hadir' => match (true) {
                $checkIn === null => 'unrecorded',
                $checkOut === null => 'missing_checkout',
                default => 'complete',
            },
            'Izin' => 'izin',
            'Cuti' => 'cuti',
            'Tidak-Hadir' => 'absent',
            default => 'unrecorded',
        };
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
