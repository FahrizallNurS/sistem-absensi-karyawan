<?php

namespace App\Livewire\Admin\Presensi;

use App\Models\Karyawan;
use App\Models\LokasiKantor;
use App\Models\RekapPresensi;
use App\Support\ArrayPagination;
use App\Support\Attendance\AttendanceRecordStatus;
use App\Support\Attendance\LatenessFormatter;
use Carbon\CarbonImmutable;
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

    private const PER_PAGE = 5;

    #[Url(except: '')]
    public string $date = '';

    public function mount(): void
    {
        $this->date = $this->selectedDate()->toDateString();
    }

    public function updatedDate(): void
    {
        $this->date = $this->selectedDate()->toDateString();
        $this->resetPage();
    }

    public function render(): View
    {
        $date = $this->selectedDate();
        $employees = Karyawan::query()
            ->with('user')
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->orderBy('id')
            ->get();

        $recaps = RekapPresensi::query()
            ->whereIn('karyawan_id', $employees->modelKeys())
            ->whereDate('tanggal_presensi', $date->toDateString())
            ->get()
            ->keyBy('karyawan_id');

        $rows = $employees
            ->map(function (Karyawan $employee) use ($recaps): array {
                $recap = $recaps->get($employee->id);
                $status = AttendanceRecordStatus::fromRecap($recap);

                $late = $recap?->menit_terlambat ?? 0;
                $lateLabel = LatenessFormatter::format($late);

                return [
                    'id' => $employee->id,
                    'employee_code' => $employee->employee_code,
                    'name' => $employee->user->nama,
                    'photo_url' => $employee->user->profile_photo_url,
                    'position' => $employee->jabatan,
                    'account_status' => $employee->user->is_active ? 'active' : 'inactive',
                    'check_in' => $recap?->waktu_masuk?->format('H:i'),
                    'check_out' => $recap?->waktu_keluar?->format('H:i'),
                    'late' => $lateLabel,
                    'status' => $status,
                    'status_rank' => AttendanceRecordStatus::rank($status),
                ];
            })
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
            self::PER_PAGE,
            request()->url()
        );

        $office = LokasiKantor::query()->active()->first();

        return view('livewire.admin.presensi.index', [
            'records' => $records,
            'date' => $date->toDateString(),
            'dateLabel' => $date->format('d/m/Y'),
            'location' => $office === null
                ? []
                : ['name' => $office->nama_kantor, 'is_active' => true],
        ]);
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
