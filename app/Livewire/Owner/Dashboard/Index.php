<?php

namespace App\Livewire\Owner\Dashboard;

use App\Support\ArrayPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Beranda Owner', 'livewirePage' => true])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    #[Locked]
    public array $employeeSamples = [];

    #[Locked]
    public array $attendanceSamples = [];

    #[Locked]
    public array $pendingSubmissionCounts = [];

    #[Locked]
    public string $ownerName = '';

    #[Locked]
    public string $chartPeriod = 'today';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(): void
    {
        $samples = require resource_path('data/owner-panel-samples.php');
        $this->employeeSamples = $samples['employees'];
        $this->attendanceSamples = $samples['attendance'];

        foreach ($samples['submissions'] as $type => $submissionPage) {
            $this->pendingSubmissionCounts[$type] = count(array_filter(
                $submissionPage['rows'] ?? [],
                static fn (array $row): bool => ($row['office'] ?? null) === 'crog'
                    && ($row['status_key'] ?? null) === 'menunggu'
            ));
        }

        $this->ownerName = Auth::user()?->nama ?? 'Owner';
    }

    public function setChartPeriod(string $period): void
    {
        if (in_array($period, ['today', 'week', 'month'], true)) {
            $this->chartPeriod = $period;
        }
    }

    #[Computed]
    public function dashboardStats(): array
    {
        $activeEmployees = $this->activeEmployees();

        return [
            'employees' => count($activeEmployees),
            'izin' => $this->pendingSubmissionCounts['izin'] ?? 0,
            'cuti' => $this->pendingSubmissionCounts['cuti'] ?? 0,
            'lembur' => $this->pendingSubmissionCounts['lembur'] ?? 0,
            'reimbursement' => $this->pendingSubmissionCounts['reimbursement'] ?? 0,
        ];
    }

    #[Computed]
    public function dashboardAttendance(): array
    {
        $records = [];
        $avatarClasses = ['avatar-blue', 'avatar-yellow', 'avatar-purple', 'avatar-gray', 'avatar-pink'];
        $statusLabels = [
            'hadir' => 'Hadir',
            'izin' => 'Izin',
            'belum-pulang' => 'Belum Pulang',
            'belum-tercatat' => 'Belum Tercatat',
            'terlambat' => 'Terlambat',
            'lembur' => 'Lembur',
        ];
        $statusClasses = [
            'hadir' => 'status-hadir',
            'izin' => 'status-izin',
            'belum-pulang' => 'status-belum-pulang',
            'belum-tercatat' => 'status-belum',
            'terlambat' => 'status-terlambat',
            'lembur' => 'status-lembur',
        ];

        foreach ($this->activeEmployees() as $index => $employee) {
            $attendance = $this->attendanceSamples[$employee['id']] ?? [
                'check_in' => '—',
                'check_out' => '—',
                'attendance_status_key' => 'belum-tercatat',
                'attendance_status_label' => 'Belum Tercatat',
            ];
            $statusKey = $attendance['attendance_status_key'] ?? 'belum-tercatat';
            $checkIn = (string) ($attendance['check_in'] ?? '—');
            $checkOut = (string) ($attendance['check_out'] ?? '—');

            if ($this->isValidTime($checkOut)) {
                $lastActivityLabel = 'Keluar ' . $checkOut;
                $sortTime = $checkOut;
            } elseif ($this->isValidTime($checkIn)) {
                $lastActivityLabel = 'Masuk ' . $checkIn;
                $sortTime = $checkIn;
            } elseif ($statusKey === 'izin') {
                $lastActivityLabel = 'Izin';
                $sortTime = '00:00';
            } else {
                $lastActivityLabel = 'Belum Tercatat';
                $sortTime = '00:00';
            }

            $records[] = array_merge($employee, $attendance, [
                'attendance_status_key' => $statusKey,
                'attendance_status_label' => $statusLabels[$statusKey]
                    ?? ($attendance['attendance_status_label'] ?? 'Belum Tercatat'),
                'status_class' => $statusClasses[$statusKey] ?? 'status-belum',
                'last_activity_label' => $lastActivityLabel,
                'sort_time' => $sortTime,
                'avatar_class' => $avatarClasses[$index % count($avatarClasses)],
            ]);
        }

        usort(
            $records,
            static fn (array $left, array $right): int => strcmp($right['sort_time'], $left['sort_time'])
        );

        return $records;
    }

    #[Computed]
    public function dashboardChartData(): array
    {
        $eligibleEmployees = array_values(array_filter(
            $this->activeEmployees(),
            function (array $employee): bool {
                $statusKey = $this->attendanceSamples[$employee['id']]['attendance_status_key'] ?? 'belum-tercatat';

                return ! in_array($statusKey, ['izin', 'cuti'], true);
            }
        ));
        $checkInEvents = [];

        foreach ($eligibleEmployees as $employee) {
            $checkIn = (string) ($this->attendanceSamples[$employee['id']]['check_in'] ?? '—');

            if ($this->isValidTime($checkIn)) {
                $checkInEvents[] = $checkIn;
            }
        }

        sort($checkInEvents);
        $eventsByTime = array_count_values($checkInEvents);
        $labels = ['Awal'];
        $present = [0];
        $absent = [count($eligibleEmployees)];
        $presentCount = 0;

        foreach ($eventsByTime as $time => $numberOfCheckIns) {
            $presentCount += $numberOfCheckIns;
            $labels[] = str_replace(':', '.', $time);
            $present[] = min($presentCount, count($eligibleEmployees));
            $absent[] = max(0, count($eligibleEmployees) - $presentCount);
        }

        return [
            'today' => [
                'labels' => $labels,
                'hadir' => $present,
                'tidak' => $absent,
                'description' => 'Akumulasi karyawan yang sudah melakukan presensi berdasarkan waktu masuk hari ini.',
            ],
            'week' => null,
            'month' => null,
        ];
    }

    #[Computed]
    public function chartViewData(): array
    {
        $selected = $this->dashboardChartData[$this->chartPeriod] ?? null;

        if (! is_array($selected)
            || empty($selected['labels'])
            || count($selected['labels']) !== count($selected['hadir'] ?? [])
            || count($selected['labels']) !== count($selected['tidak'] ?? [])) {
            return [
                'available' => false,
                'description' => $this->chartPeriod === 'today'
                    ? 'Belum ada data presensi untuk hari ini.'
                    : 'Grafik berdasarkan catatan presensi pada periode terpilih.',
                'empty_message' => match ($this->chartPeriod) {
                    'week' => 'Riwayat presensi 7 hari terakhir belum tersedia pada sumber data saat ini.',
                    'month' => 'Riwayat presensi 30 hari terakhir belum tersedia pada sumber data saat ini.',
                    default => 'Data presensi untuk periode ini belum tersedia.',
                },
            ];
        }

        $bounds = ['left' => 76, 'right' => 690, 'top' => 32, 'bottom' => 184];
        $labels = array_values($selected['labels']);
        $present = array_map(static fn ($value): int => max(0, (int) $value), $selected['hadir']);
        $absent = array_map(static fn ($value): int => max(0, (int) $value), $selected['tidak']);
        $maxValue = max(1, ...$present, ...$absent);
        $tickStep = max(1, (int) ceil($maxValue / 5));
        $yMax = $tickStep * 5;
        $xStep = count($labels) > 1
            ? ($bounds['right'] - $bounds['left']) / (count($labels) - 1)
            : 0;
        $pointFor = static function (int $value, int $index) use ($bounds, $xStep, $labels, $yMax): array {
            return [
                'x' => count($labels) > 1
                    ? $bounds['left'] + ($index * $xStep)
                    : ($bounds['left'] + $bounds['right']) / 2,
                'y' => $bounds['bottom'] - (($value / $yMax) * ($bounds['bottom'] - $bounds['top'])),
            ];
        };
        $makePoints = static function (array $values) use ($pointFor): array {
            return array_map(
                static fn (int $value, int $index): array => $pointFor($value, $index),
                $values,
                array_keys($values)
            );
        };
        $presentPoints = $makePoints($present);
        $absentPoints = $makePoints($absent);
        $pointString = static fn (array $points): string => implode(' ', array_map(
            static fn (array $point): string => $point['x'].','.$point['y'],
            $points
        ));
        $grid = [];

        for ($tick = 0; $tick <= 5; $tick++) {
            $grid[] = [
                'value' => $yMax - ($tick * $tickStep),
                'y' => $bounds['top'] + (($bounds['bottom'] - $bounds['top']) / 5) * $tick,
            ];
        }

        $areaPoints = array_merge($presentPoints, [
            ['x' => $bounds['right'], 'y' => $bounds['bottom']],
            ['x' => $bounds['left'], 'y' => $bounds['bottom']],
        ]);

        return [
            'available' => true,
            'description' => $selected['description'] ?? '',
            'labels' => $labels,
            'grid' => $grid,
            'present_points' => $presentPoints,
            'absent_points' => $absentPoints,
            'present_line' => $pointString($presentPoints),
            'absent_line' => $pointString($absentPoints),
            'area' => $pointString($areaPoints),
        ];
    }

    #[Computed]
    public function paginatedAttendance(): LengthAwarePaginator
    {
        return ArrayPagination::make(
            $this->dashboardAttendance,
            $this->getPage(),
            self::PER_PAGE,
            route('owner.dashboard')
        );
    }

    public function render(): View
    {
        return view('livewire.owner.dashboard.index');
    }

    private function activeEmployees(): array
    {
        return array_values(array_filter(
            $this->employeeSamples,
            static fn (array $employee): bool => ($employee['office'] ?? null) === 'crog'
                && ($employee['status_key'] ?? null) === 'aktif'
        ));
    }

    private function isValidTime(string $time): bool
    {
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time) === 1;
    }
}
