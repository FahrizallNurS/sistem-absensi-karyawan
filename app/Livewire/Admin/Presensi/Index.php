<?php

namespace App\Livewire\Admin\Presensi;

use App\Enums\JenisPresensi;
use App\Models\Karyawan;
use App\Models\LogPresensi;
use App\Models\LokasiKantor;
use App\Support\ArrayPagination;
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

        $logs = LogPresensi::query()
            ->whereIn('karyawan_id', $employees->modelKeys())
            ->whereBetween('waktu_presensi', [
                $date->copy()->startOfDay(),
                $date->copy()->endOfDay(),
            ])
            ->orderBy('waktu_presensi')
            ->orderBy('id')
            ->get()
            ->groupBy('karyawan_id');

        $rows = $employees
            ->map(function (Karyawan $employee) use ($logs): array {
                $employeeLogs = $logs->get($employee->id, collect());
                $checkIn = $employeeLogs->first(
                    fn (LogPresensi $log): bool => $log->jenis_presensi === JenisPresensi::Masuk
                );
                $checkOut = $employeeLogs->last(
                    fn (LogPresensi $log): bool => $log->jenis_presensi === JenisPresensi::Keluar
                );
                $status = $this->recordStatus($checkIn, $checkOut);

                return [
                    'id' => $employee->id,
                    'employee_code' => 'EMP-'.str_pad((string) $employee->id, 4, '0', STR_PAD_LEFT),
                    'name' => $employee->user->nama,
                    'position' => $employee->jabatan,
                    'account_status' => $employee->user->is_active ? 'active' : 'inactive',
                    'check_in' => $checkIn?->waktu_presensi?->format('H:i'),
                    'check_out' => $checkOut?->waktu_presensi?->format('H:i'),
                    'status' => $status,
                    'status_rank' => match ($status) {
                        'complete' => 0,
                        'missing_checkout' => 1,
                        default => 2,
                    },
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

    private function recordStatus(?LogPresensi $checkIn, ?LogPresensi $checkOut): string
    {
        if ($checkIn === null) {
            return 'unrecorded';
        }

        return $checkOut === null ? 'missing_checkout' : 'complete';
    }
}
