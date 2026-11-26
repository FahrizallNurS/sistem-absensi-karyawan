<?php

namespace App\Livewire\Owner\Dashboard;

use App\Enums\ChartPeriod;
use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use App\Models\RekapPresensi;
use App\Models\User;
use App\Support\Pagination\ArrayPagination;
use App\Support\Dashboard\AttendanceChartBuilder;
use App\Support\Profile\ProfilePhoto;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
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

    /** Role yang tercatat sebagai karyawan dan ikut dihitung pada presensi. */
    private const ATTENDEE_ROLES = ['admin', 'karyawan'];

    private const STATUS_PRESENT = 'Hadir';

    /** Status yang tidak dihitung sebagai "tidak hadir". */
    private const EXCUSED_STATUSES = ['Izin', 'Cuti'];

    private const CHART_DESCRIPTION = 'Grafik berdasarkan catatan presensi pada periode terpilih.';

    public string $chartPeriod = ChartPeriod::Today->value;

    public function boot(): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->canAccessOwnerPanel(), 403);
    }

    public function mount(): void
    {
        // Nama pemilik dibaca langsung dari akun yang sedang login di Blade.
    }

    public function setChartPeriod(string $period): void
    {
        $this->chartPeriod = ChartPeriod::tryFrom($period)?->value ?? $this->chartPeriod;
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
            'employees' => $this->activeEmployeeCount,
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
            ->with(['user:id,nama,email,profil_foto_path', 'rekapPresensi' => fn ($query) => $query->whereDate('tanggal_presensi', $today)])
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
                'photo_url' => $employee->user ? ProfilePhoto::ownerUrl($employee->user) : null,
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
    public function activePeriod(): ChartPeriod
    {
        return ChartPeriod::fromValue($this->chartPeriod);
    }

    #[Computed]
    public function activeEmployeeCount(): int
    {
        return $this->activeEmployees()->count();
    }

    /**
     * Data grafik untuk periode terpilih saja (periode lain tidak di-query).
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function chartViewData(): array
    {
        $period = $this->activePeriod;

        $series = $period->isCumulative()
            ? $this->todaySeries()
            : $this->dailySeries($period);

        $chart = $series === null
            ? null
            : app(AttendanceChartBuilder::class)->build($series, $period->isCumulative());

        if ($chart === null) {
            return [
                'available' => false,
                'description' => self::CHART_DESCRIPTION,
                'empty_message' => $period->emptyMessage(),
            ];
        }

        return ['available' => true, ...$chart];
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

    private function activeEmployees(): Builder
    {
        return Karyawan::query()->whereHas('user', $this->activeUserConstraint());
    }

    private function attendanceRows(): Builder
    {
        return RekapPresensi::query()->whereHas('karyawan.user', $this->activeUserConstraint());
    }

    private function activeUserConstraint(): Closure
    {
        return fn ($query) => $query
            ->where('is_active', true)
            ->whereIn('role', self::ATTENDEE_ROLES);
    }

    private function isExcused(RekapPresensi $row): bool
    {
        return in_array($row->status_kehadiran, self::EXCUSED_STATUSES, true);
    }

    /** Jumlah karyawan yang wajib hadir, di luar yang sedang izin atau cuti. */
    private function eligibleCount(Collection $rows): int
    {
        return max(0, $this->activeEmployeeCount - $rows->filter($this->isExcused(...))->count());
    }

    /**
     * Akumulasi karyawan yang sudah presensi menurut jam masuk hari ini.
     *
     * @return array{labels: list<string>, hadir: list<int>, tidak: list<int>, description: string}|null
     */
    private function todaySeries(): ?array
    {
        $rows = $this->attendanceRows()
            ->whereDate('tanggal_presensi', CarbonImmutable::today($this->timezone()))
            ->get(['waktu_masuk', 'status_kehadiran']);

        $checkIns = $rows
            ->reject($this->isExcused(...))
            ->filter(fn (RekapPresensi $row) => $row->waktu_masuk !== null)
            ->groupBy(fn (RekapPresensi $row) => $row->waktu_masuk->timezone($this->timezone())->format('H:i'))
            ->sortKeys();

        if ($checkIns->isEmpty()) {
            return null;
        }

        $eligible = $this->eligibleCount($rows);
        $labels = ['Awal'];
        $present = [0];
        $absent = [$eligible];
        $accumulated = 0;

        foreach ($checkIns as $time => $group) {
            $accumulated += $group->count();
            $labels[] = str_replace(':', '.', (string) $time);
            $present[] = min($accumulated, $this->activeEmployeeCount);
            $absent[] = max(0, $eligible - $accumulated);
        }

        return [
            'labels' => $labels,
            'hadir' => $present,
            'tidak' => $absent,
            'description' => 'Akumulasi karyawan yang sudah melakukan presensi berdasarkan waktu masuk hari ini.',
        ];
    }

    /**
     * Rekap harian karyawan hadir dan tidak hadir untuk periode 7 atau 30 hari.
     *
     * @return array{labels: list<string>, hadir: list<int>, tidak: list<int>, description: string}|null
     */
    private function dailySeries(ChartPeriod $period): ?array
    {
        $end = CarbonImmutable::today($this->timezone());
        $start = $end->subDays($period->days() - 1);

        $rowsByDate = $this->attendanceRows()
            ->whereBetween('tanggal_presensi', [$start->toDateString(), $end->toDateString()])
            ->get(['tanggal_presensi', 'status_kehadiran'])
            ->groupBy(fn (RekapPresensi $row) => $row->tanggal_presensi->toDateString());

        if ($rowsByDate->isEmpty()) {
            return null;
        }

        $labels = [];
        $present = [];
        $absent = [];

        for ($date = $start; $date <= $end; $date = $date->addDay()) {
            $rows = $rowsByDate->get($date->toDateString(), new Collection());
            $presentCount = $rows->where('status_kehadiran', self::STATUS_PRESENT)->count();

            $labels[] = $date->format('d/m');
            $present[] = $presentCount;
            $absent[] = max(0, $this->eligibleCount($rows) - $presentCount);
        }

        return [
            'labels' => $labels,
            'hadir' => $present,
            'tidak' => $absent,
            'description' => 'Rekap jumlah karyawan hadir dan tidak hadir selama '.$period->phrase().'.',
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
