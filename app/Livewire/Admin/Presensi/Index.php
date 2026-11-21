<?php

namespace App\Livewire\Admin\Presensi;

use App\Exceptions\Device\DeviceException;
use App\Livewire\Concerns\WithStatusFilter;
use App\Models\Karyawan;
use App\Models\LokasiKantor;
use App\Models\RekapPresensi;
use App\Support\Attendance\AttendanceRecordStatus;
use App\Support\Attendance\LatenessFormatter;
use App\Support\Attendance\PunchSources;
use App\Support\Attendance\ScheduleResolver;
use App\Support\Pagination\ArrayPagination;
use App\Support\Pagination\TablePagination;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts::admin', [
    'title' => 'Monitoring Presensi | Presensi Pintar',
])]
class Index extends Component
{
    use WithPagination;
    use WithStatusFilter;

    #[Url(except: '')]
    public string $date = '';

    #[Url(except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->date = $this->selectedDate()->toDateString();
    }

    public function updatedDate(): void
    {
        $this->date = $this->selectedDate()->toDateString();
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $date = $this->selectedDate();
        $employees = $this->employees($date);
        $recaps = $this->recapsFor($employees, $date);
        $sources = app(PunchSources::class)->between($employees->modelKeys(), $date, $date);

        $rows = $employees
            ->map(fn (Karyawan $employee): array => $this->toRow(
                $employee,
                $recaps->get($employee->id),
                $date,
                $sources[$employee->id][$date->toDateString()] ?? [],
            ))
            ->pipe($this->filterByStatus(...))
            ->sortBy([
                ['status_rank', 'asc'],
                ['check_in', 'asc'],
                ['id', 'asc'],
            ])
            ->values()
            ->all();

        $records = ArrayPagination::make(
            $rows,
            $this->getPage(),
            TablePagination::PER_PAGE,
            request()->url()
        );

        $office = LokasiKantor::query()->active()->first();

        return view('livewire.admin.presensi.index', [
            'records' => $records,
            'date' => $date->toDateString(),
            'dateLabel' => $date->format('d/m/Y'),
            'statusOptions' => $this->statusOptions(),
            'hasActiveFilters' => $this->hasActiveFilters(),
            'location' => $office === null
                ? []
                : ['name' => $office->nama_kantor, 'is_active' => true],
        ]);
    }

    /**
     * Monitoring fokus pada kehadiran, jadi Izin & Cuti tidak jadi opsi filter.
     */
    protected function statusOptions(): array
    {
        return AttendanceRecordStatus::filterOptions(withLeave: false);
    }

    protected function filterProperties(): array
    {
        return ['status', 'search'];
    }

    protected function hasActiveFilters(): bool
    {
        return $this->activeStatus() !== '' || $this->searchTerm() !== '';
    }

    private function searchTerm(): string
    {
        return trim($this->search);
    }

    /**
     * Karyawan aktif yang sudah terdaftar pada tanggal $date, disaring berdasarkan
     * nama atau ID (employee_code adalah accessor, jadi pencarian dilakukan di
     * collection, bukan di query SQL).
     */
    private function employees(CarbonImmutable $date): EloquentCollection
    {
        $term = $this->searchTerm();

        return Karyawan::query()
            ->with('user')
            ->registeredOnOrBefore($date)
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->orderBy('id')
            ->get()
            ->when($term !== '', fn (EloquentCollection $employees) => $employees->filter(
                fn (Karyawan $employee): bool => Str::contains(
                    $employee->user->nama.' '.$employee->employee_code,
                    $term,
                    ignoreCase: true,
                ),
            ));
    }

    private function recapsFor(EloquentCollection $employees, CarbonImmutable $date): Collection
    {
        return RekapPresensi::query()
            ->whereIn('karyawan_id', $employees->modelKeys())
            ->whereDate('tanggal_presensi', $date->toDateString())
            ->get()
            ->keyBy('karyawan_id');
    }

    /**
     * @param  array{in?: string, out?: string}  $sources
     */
    private function toRow(Karyawan $employee, ?RekapPresensi $recap, CarbonImmutable $date, array $sources): array
    {
        $status = $this->statusFor($employee, $recap, $date);

        return [
            'id' => $employee->id,
            'employee_code' => $employee->employee_code,
            'name' => $employee->user->nama,
            'photo_url' => $employee->user->profile_photo_url,
            'position' => $employee->jabatan,
            'account_status' => $employee->user->is_active ? 'active' : 'inactive',
            'check_in' => $recap?->waktu_masuk?->format('H:i'),
            'check_in_source' => $sources['in'] ?? null,
            'check_out' => $recap?->waktu_keluar?->format('H:i'),
            'check_out_source' => $sources['out'] ?? null,
            'late' => LatenessFormatter::format($recap?->menit_terlambat ?? 0),
            'status' => $status,
            'status_rank' => AttendanceRecordStatus::rank($status),
        ];
    }

    private function statusFor(Karyawan $employee, ?RekapPresensi $recap, CarbonImmutable $date): string
    {
        if ($recap !== null) {
            return AttendanceRecordStatus::fromRecap($recap);
        }

        // Hari libur tanpa tap memang tidak punya baris rekap.
        return $this->isDayOff($employee->id, $date)
            ? AttendanceRecordStatus::HOLIDAY
            : AttendanceRecordStatus::UNRECORDED;
    }

    private function isDayOff(int $karyawanId, CarbonImmutable $date): bool
    {
        try {
            return ! app(ScheduleResolver::class)
                ->forDate($karyawanId, $date)
                ->isWorkday($date);
        } catch (DeviceException) {
            // Karyawan tanpa jadwal: jangan tebak, biarkan "Belum Tercatat".
            return false;
        }
    }

    private function selectedDate(): CarbonImmutable
    {
        $timezone = config('attendance.mobile.timezone');

        try {
            $date = CarbonImmutable::createFromFormat('Y-m-d', $this->date, $timezone);
        } catch (Throwable) {
            $date = false;
        }

        if ($date === false) {
            $today = CarbonImmutable::now($timezone);

            $this->date = $today->toDateString();

            return $today->startOfDay();
        }

        return $date->startOfDay();
    }
}
