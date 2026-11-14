<?php

namespace App\Livewire\Owner\Dashboard;

use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use App\Models\RekapPresensi;
use App\Support\ArrayPagination;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Beranda Owner', 'livewirePage' => true])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    public string $chartPeriod = 'today';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(): void
    {
        // Nama pemilik dibaca langsung dari akun yang sedang login di Blade.
    }

    public function setChartPeriod(string $period): void
    {
        if (in_array($period, ['today', 'week', 'month'], true)) {
            $this->chartPeriod = $period;
        }
    }

    #[Computed]
    public function ownerName(): string
    {
        return Auth::user()?->nama ?? 'Owner';
    }

    #[Computed]
    public function dashboardStats(): array
    {
        $pendingStatus = 'Pending';

        return [
            'employees' => $this->activeEmployees()->count(),
            'izin' => PengajuanIzin::query()->where('status', $pendingStatus)->count(),
            'cuti' => PengajuanCuti::query()->where('status', $pendingStatus)->count(),
            'lembur' => PengajuanLembur::query()->where('status', $pendingStatus)->count(),
            'reimbursement' => PengajuanReimbursement::query()->where('status', $pendingStatus)->count(),
        ];
    }

    #[Computed]
    public function dashboardAttendance(): array
    {
        $today = CarbonImmutable::today($this->timezone());
        $avatarClasses = ['avatar-blue', 'avatar-yellow', 'avatar-purple', 'avatar-gray', 'avatar-pink'];
        $employees = $this->activeEmployees()
            ->with(['user:id,nama,email', 'rekapPresensi' => fn ($query) => $query->whereDate('tanggal_presensi', $today)])
            ->get();
        $approvedOvertime = PengajuanLembur::query()
            ->whereIn('karyawan_id', $employees->modelKeys())
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_lembur', $today)
            ->pluck('karyawan_id')
            ->flip();

        $records = $employees->map(function (Karyawan $employee, int $index) use ($avatarClasses, $approvedOvertime): array {
            /** @var RekapPresensi|null $attendance */
            $attendance = $employee->rekapPresensi->first();
            $checkIn = $attendance?->waktu_masuk?->timezone($this->timezone())->format('H:i');
            $checkOut = $attendance?->waktu_keluar?->timezone($this->timezone())->format('H:i');
            $isPresent = $attendance?->status_kehadiran === 'Hadir' && $checkIn !== null;
            $statusKey = ! $isPresent
                ? 'tidak-hadir'
                : ($approvedOvertime->has($employee->id)
                    ? 'lembur'
                    : ((int) ($attendance->menit_terlambat ?? 0) > 0 ? 'terlambat' : 'hadir'));
            $statusLabel = match ($statusKey) {
                'hadir' => 'Hadir',
                'terlambat' => 'Terlambat',
                'lembur' => 'Lembur',
                default => 'Tidak Hadir',
            };

            $lastActivity = $checkOut
                ? 'Keluar '.$checkOut
                : ($checkIn ? 'Masuk '.$checkIn : 'Belum Tercatat');

            return [
                'id' => $employee->employee_code,
                'name' => $employee->user?->nama ?? '—',
                'initials' => $this->initials($employee->user?->nama),
                'position' => $employee->jabatan ?: '—',
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'attendance_status_key' => $statusKey,
                'attendance_status_label' => $statusLabel,
                'status_class' => match ($statusKey) {
                    'hadir' => 'status-hadir',
                    'tidak-hadir' => 'status-tidak-hadir',
                    'terlambat' => 'status-terlambat',
                    'lembur' => 'status-lembur',
                },
                'last_activity_label' => $lastActivity,
                'sort_time' => $checkOut ?? $checkIn ?? '00:00',
                'avatar_class' => $avatarClasses[$index % count($avatarClasses)],
            ];
        });

        return $records->sortByDesc('sort_time')->values()->all();
    }

    #[Computed]
    public function dashboardChartData(): array
    {
        $today = CarbonImmutable::today($this->timezone());
        $employeeCount = $this->activeEmployees()->count();

        $todayRows = RekapPresensi::query()
            ->whereDate('tanggal_presensi', $today)
            ->whereHas('karyawan.user', fn ($query) => $query->where('is_active', true)->whereIn('role', ['admin', 'karyawan']))
            ->get(['waktu_masuk', 'status_kehadiran']);

        $leaveCountToday = $todayRows->whereIn('status_kehadiran', ['Izin', 'Cuti'])->count();
        $eligibleEmployeeCountToday = max(0, $employeeCount - $leaveCountToday);
        $eligibleTodayRows = $todayRows->reject(fn (RekapPresensi $row) => in_array($row->status_kehadiran, ['Izin', 'Cuti'], true));
        $todayCheckIns = $eligibleTodayRows
            ->filter(fn (RekapPresensi $row) => $row->waktu_masuk !== null)
            ->groupBy(fn (RekapPresensi $row) => $row->waktu_masuk->timezone($this->timezone())->format('H:i'))
            ->sortKeys();
        $todayChart = null;

        if ($todayCheckIns->isNotEmpty()) {
            $labels = ['Awal'];
            $present = [0];
            $absent = [$eligibleEmployeeCountToday];
            $presentCount = 0;

            foreach ($todayCheckIns as $time => $rows) {
                $presentCount += $rows->count();
                $labels[] = str_replace(':', '.', $time);
                $present[] = min($presentCount, $employeeCount);
                $absent[] = max(0, $eligibleEmployeeCountToday - $presentCount);
            }

            $todayChart = [
                'labels' => $labels,
                'hadir' => $present,
                'tidak' => $absent,
                'description' => 'Akumulasi karyawan yang sudah melakukan presensi berdasarkan waktu masuk hari ini.',
            ];
        }

        return [
            'today' => $todayChart,
            'week' => $this->dailyChart($today->subDays(6), $today, '7 hari terakhir'),
            'month' => $this->dailyChart($today->subDays(29), $today, '30 hari terakhir'),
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
                'description' => 'Grafik berdasarkan catatan presensi pada periode terpilih.',
                'empty_message' => match ($this->chartPeriod) {
                    'week' => 'Belum ada data presensi dalam 7 hari terakhir.',
                    'month' => 'Belum ada data presensi dalam 30 hari terakhir.',
                    default => 'Belum ada data presensi untuk hari ini.',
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
        $xStep = count($labels) > 1 ? ($bounds['right'] - $bounds['left']) / (count($labels) - 1) : 0;
        $pointFor = static fn (int $value, int $index): array => [
            'x' => count($labels) > 1 ? $bounds['left'] + ($index * $xStep) : ($bounds['left'] + $bounds['right']) / 2,
            'y' => $bounds['bottom'] - (($value / $yMax) * ($bounds['bottom'] - $bounds['top'])),
        ];
        $makePoints = static fn (array $values): array => array_map($pointFor, $values, array_keys($values));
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

    private function activeEmployees(): \Illuminate\Database\Eloquent\Builder
    {
        return Karyawan::query()
            ->whereHas('user', fn ($query) => $query->where('is_active', true)->whereIn('role', ['admin', 'karyawan']));
    }

    private function dailyChart(CarbonImmutable $start, CarbonImmutable $end, string $periodLabel): ?array
    {
        $employeeCount = $this->activeEmployees()->count();
        $rowsByDate = RekapPresensi::query()
            ->whereBetween('tanggal_presensi', [$start->toDateString(), $end->toDateString()])
            ->whereHas('karyawan.user', fn ($query) => $query->where('is_active', true)->whereIn('role', ['admin', 'karyawan']))
            ->get(['tanggal_presensi', 'status_kehadiran'])
            ->groupBy(fn (RekapPresensi $row) => $row->tanggal_presensi->toDateString());

        if ($rowsByDate->isEmpty()) {
            return null;
        }

        $labels = [];
        $present = [];
        $absent = [];

        for ($date = $start; $date <= $end; $date = $date->addDay()) {
            $key = $date->toDateString();
            $rows = $rowsByDate->get($key, new Collection());
            $excluded = $rows->whereIn('status_kehadiran', ['Izin', 'Cuti'])->count();
            $eligibleCount = max(0, $employeeCount - $excluded);
            $presentCount = $rows->where('status_kehadiran', 'Hadir')->count();

            $labels[] = $date->format('d/m');
            $present[] = $presentCount;
            $absent[] = max(0, $eligibleCount - $presentCount);
        }

        return [
            'labels' => $labels,
            'hadir' => $present,
            'tidak' => $absent,
            'description' => 'Rekap jumlah karyawan hadir dan tidak hadir selama '.$periodLabel.'.',
        ];
    }

    private function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = collect(array_slice($parts, 0, 2))
            ->map(fn (string $part) => mb_substr($part, 0, 1))
            ->implode('');

        return mb_strtoupper($initials ?: '?');
    }

    private function timezone(): string
    {
        return (string) config('attendance.mobile.timezone', 'Asia/Jakarta');
    }
}
