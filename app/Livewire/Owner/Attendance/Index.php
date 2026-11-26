<?php

namespace App\Livewire\Owner\Attendance;

use App\Models\Karyawan;
use App\Support\Profile\ProfilePhoto;
use App\Livewire\Forms\LocationForm;
use App\Models\LokasiKantor;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\RekapPresensi;
use App\Models\User;
use App\Support\Attendance\LatenessFormatter;
use App\Support\Attendance\PunchSources;
use App\Support\Pagination\ArrayPagination;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use App\Services\Geocoding\NominatimReverseGeocoder;

#[Layout('owner.layouts.app', [
    'title' => 'Pemantauan Presensi',
    'livewirePage' => true,
    'ownerLocationAssets' => true,
])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 10;

    private const FILTERS = ['semua', 'hadir', 'tidak-hadir', 'terlambat', 'lembur'];

    private const LOCATION_ACTIVATE = 'activate';

    private const LOCATION_DELETE = 'delete';

    public LocationForm $form;

    #[Locked]
    public ?int $pendingLocationId = null;

    #[Locked]
    public ?string $pendingLocationAction = null;

    public string $activeTab = 'monitoring';

    public bool $showLocationForm = false;

    public ?string $locationNotice = null;

    public string $locationNoticeTone = 'success';

    #[Locked]
    public ?string $autoFilledAddress = null;

    private NominatimReverseGeocoder $geocoder;

    public string $search = '';

    public string $statusFilter = 'semua';

    public string $selectedDate = '';

    public function boot(NominatimReverseGeocoder $geocoder): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->canAccessOwnerPanel(), 403);
        $this->geocoder = $geocoder;
    }

    public function showTab(string $tab): void
    {
        if (! in_array($tab, ['monitoring', 'locations'], true)) {
            return;
        }

        $this->activeTab = $tab;
    }

    public function beginCreateLocation(): void
    {
        $this->form->reset();
        $this->form->radius_meter = LokasiKantor::RADIUS_DEFAULT;
        $this->form->locationId = null;
        $this->autoFilledAddress = null;
        $this->showLocationForm = true;
        $this->locationNotice = null;
        $this->resetValidation();
    }

    public function beginEditLocation(int $id): void
    {
        $location = LokasiKantor::query()->findOrFail($id);
        $this->form->setLocation($location);
        $this->autoFilledAddress = null;
        $this->showLocationForm = true;
        $this->locationNotice = null;
        $this->resetValidation();
    }

    public function cancelLocationForm(): void
    {
        $this->showLocationForm = false;
        $this->form->reset();
        $this->autoFilledAddress = null;
        $this->resetValidation();
    }

    public function updateCoordinates(float $latitude, float $longitude): void
    {
        if (
            ! is_finite($latitude)
            || ! is_finite($longitude)
            || $latitude < LokasiKantor::LATITUDE_MIN
            || $latitude > LokasiKantor::LATITUDE_MAX
            || $longitude < LokasiKantor::LONGITUDE_MIN
            || $longitude > LokasiKantor::LONGITUDE_MAX
        ) {
            return;
        }

        $this->form->latitude = round($latitude, 7);
        $this->form->longitude = round($longitude, 7);

        $addressIsEmpty = trim($this->form->alamat) === '';
        $addressIsAutoFilled = $this->form->alamat === $this->autoFilledAddress;

        if ($addressIsEmpty || $addressIsAutoFilled) {
            $address = $this->geocoder->addressFor($this->form->latitude, $this->form->longitude);

            if ($address !== null) {
                $this->form->alamat = $address;
                $this->autoFilledAddress = $address;
                $this->resetValidation('form.alamat');
            }
        }

        $this->resetValidation(['form.latitude', 'form.longitude']);
    }

    public function saveLocation(): void
    {
        $creating = $this->form->locationId === null;
        $location = DB::transaction(function () use ($creating): LokasiKantor {
            $hasActiveLocation = LokasiKantor::query()->active()->exists();
            $location = $this->form->save();

            // Lokasi baru menjadi aktif hanya bila belum ada lokasi aktif.
            if ($creating && $hasActiveLocation) {
                $location->update(['is_active' => false]);
            }

            return $location;
        });

        $this->showLocationForm = false;
        $this->form->reset();
        $this->locationNotice = $creating
            ? 'Lokasi kantor berhasil ditambahkan.'
            : 'Perubahan lokasi kantor berhasil disimpan.';
        $this->locationNoticeTone = 'success';
        $this->autoFilledAddress = null;
        $this->resetValidation();
    }

    public function requestLocationActivation(int $id): void
    {
        $this->openLocationDialog(self::LOCATION_ACTIVATE, $id);
    }

    public function requestLocationDeletion(int $id): void
    {
        $this->openLocationDialog(self::LOCATION_DELETE, $id);
    }

    public function cancelAction(): void
    {
        $this->pendingLocationId = null;
        $this->pendingLocationAction = null;
    }

    public function confirmAction(): void
    {
        if ($this->pendingLocationId === null || $this->pendingLocationAction === null) {
            $this->cancelAction();

            return;
        }

        $location = LokasiKantor::query()->find($this->pendingLocationId);

        if ($location === null) {
            $this->cancelAction();
            $this->notifyLocation('Lokasi tidak ditemukan. Mungkin sudah dihapus.', 'error');

            return;
        }

        if ($this->pendingLocationAction === self::LOCATION_ACTIVATE) {
            $location->activate();
            $this->notifyLocation("Lokasi aktif kini {$location->nama_kantor}.");
        } elseif ($this->pendingLocationAction === self::LOCATION_DELETE) {
            if (! $location->isDeletable()) {
                $this->notifyLocation('Lokasi aktif tidak dapat dihapus. Aktifkan lokasi lain terlebih dahulu.', 'error');
            } else {
                $location->delete();
                $this->notifyLocation("Lokasi {$location->nama_kantor} berhasil dihapus.");
            }
        }

        $this->cancelAction();
    }

    public function mount(): void
    {
        $this->selectedDate = CarbonImmutable::now($this->timezone())->toDateString();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        if (! in_array($this->statusFilter, self::FILTERS, true)) {
            $this->statusFilter = 'semua';
        }

        $this->resetPage();
    }

    public function updatedSelectedDate(): void
    {
        if ($this->selectedDate === '' || ! $this->isValidDate($this->selectedDate)) {
            $this->selectedDate = CarbonImmutable::now($this->timezone())->toDateString();
        }

        $this->resetPage();
    }

    public function setStatusFilter(string $filter): void
    {
        if (! in_array($filter, self::FILTERS, true)) {
            return;
        }

        $this->statusFilter = $filter;
        $this->resetPage();
    }

    #[Computed]
    public function attendanceRecords(): array
    {
        $date = $this->selectedDate !== '' && $this->isValidDate($this->selectedDate)
            ? $this->selectedDate
            : CarbonImmutable::now($this->timezone())->toDateString();

        $employees = Karyawan::query()
            ->with('user')
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->orderBy('id')
            ->get();

        $recaps = RekapPresensi::query()
            ->whereIn('karyawan_id', $employees->modelKeys())
            ->whereDate('tanggal_presensi', $date)
            ->get()
            ->keyBy('karyawan_id');

        $dateObject = CarbonImmutable::parse($date, $this->timezone());
        $sources = app(PunchSources::class)->between(
            $employees->modelKeys(),
            $dateObject,
            $dateObject,
        );

        $approvedOvertime = PengajuanLembur::query()
            ->whereIn('karyawan_id', $employees->modelKeys())
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_lembur', $date)
            ->pluck('karyawan_id')
            ->flip();

        $approvedLeaves = $this->approvedLeaveTypes($employees->modelKeys(), $date);
        $avatarClasses = ['avatar-blue', 'avatar-yellow', 'avatar-purple', 'avatar-gray', 'avatar-pink'];

        return $employees->map(function (Karyawan $employee) use ($date, $recaps, $approvedOvertime, $approvedLeaves, $avatarClasses, $sources): array {
            $recap = $recaps->get($employee->id);
            $leaveType = $approvedLeaves[$employee->id] ?? null;
            $checkIn = $recap?->waktu_masuk?->timezone($this->timezone())->format('H:i');
            $checkOut = $recap?->waktu_keluar?->timezone($this->timezone())->format('H:i');
            $isPresent = $recap?->status_kehadiran === 'Hadir' && $checkIn !== null;
            $isLate = $isPresent && (int) ($recap->menit_terlambat ?? 0) > 0;
            $isOvertime = $isPresent && $approvedOvertime->has($employee->id);
            $statusKey = ! $isPresent
                ? 'tidak-hadir'
                : ($isOvertime ? 'lembur' : ($isLate ? 'terlambat' : 'hadir'));
            $checkInDisplay = $checkIn
                ?? ($leaveType ?? '—');
            $sourceByPunch = $sources[$employee->id][$date] ?? [];

            return [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'name' => $employee->user?->nama ?? 'Nama tidak tersedia',
                'initials' => $this->initials($employee->user?->nama),
                'photo_url' => $employee->user ? ProfilePhoto::ownerUrl($employee->user) : null,
                'avatar_class' => $avatarClasses[($employee->id - 1) % count($avatarClasses)],
                'position' => $employee->jabatan,
                'email' => $employee->user?->email ?? '',
                'attendance_date' => $date,
                'check_in_display' => $checkInDisplay,
                'check_in_source' => $sourceByPunch['in'] ?? null,
                'check_out_display' => $checkOut ?? '—',
                'check_out_source' => $sourceByPunch['out'] ?? null,
                'lateness_display' => LatenessFormatter::format((int) ($recap?->menit_terlambat ?? 0)),
                'check_in_muted' => ! $isPresent,
                'presensi_status_key' => $statusKey,
                'presensi_status_label' => match ($statusKey) {
                    'hadir' => 'Hadir',
                    'terlambat' => 'Terlambat',
                    'lembur' => 'Lembur',
                    default => 'Tidak Hadir',
                },
                'is_present' => $isPresent,
                'is_late' => $isLate,
            ];
        })->all();
    }

    #[Computed]
    public function attendanceStats(): array
    {
        $records = $this->attendanceRecords;

        return [
            'total' => count($records),
            'hadir' => count(array_filter($records, static fn (array $record): bool => $record['is_present'])),
            'tidak' => count(array_filter($records, static fn (array $record): bool => ! $record['is_present'])),
            'terlambat' => count(array_filter($records, static fn (array $record): bool => $record['is_late'])),
        ];
    }

    #[Computed]
    public function filteredAttendance(): array
    {
        $query = mb_strtolower(trim($this->search), 'UTF-8');

        return array_values(array_filter($this->attendanceRecords, function (array $record) use ($query): bool {
            $matchesStatus = match ($this->statusFilter) {
                'hadir' => $record['is_present'],
                'tidak-hadir' => ! $record['is_present'],
                'terlambat' => $record['is_late'],
                'lembur' => $record['presensi_status_key'] === 'lembur',
                default => true,
            };
            $searchable = mb_strtolower(implode(' ', [
                $record['name'],
                $record['employee_code'],
                $record['position'],
                $record['check_in_display'],
                $record['check_out_display'],
                $record['presensi_status_label'],
            ]), 'UTF-8');

            return $matchesStatus && ($query === '' || str_contains($searchable, $query));
        }));
    }

    #[Computed]
    public function paginatedAttendance(): LengthAwarePaginator
    {
        return ArrayPagination::make(
            $this->filteredAttendance,
            $this->getPage(),
            self::PER_PAGE,
            route('owner.presensi')
        );
    }

    public function render(): View
    {
        $locations = $this->activeTab === 'locations'
            ? LokasiKantor::query()->orderBy('id')->get()
            : collect();
        $pendingLocation = $this->pendingLocationId === null
            ? null
            : $locations->firstWhere('id', $this->pendingLocationId)
                ?? LokasiKantor::query()->find($this->pendingLocationId);

        return view('livewire.owner.attendance.index', [
            'locations' => $locations,
            'activeLocation' => $locations->firstWhere('is_active', true),
            'activationTarget' => $this->pendingLocationAction === self::LOCATION_ACTIVATE
                ? $pendingLocation
                : null,
            'deletionTarget' => $this->pendingLocationAction === self::LOCATION_DELETE
                ? $pendingLocation
                : null,
            'coordinates' => [
                'latitude' => $this->form->latitude,
                'longitude' => $this->form->longitude,
            ],
            'radius' => $this->form->radius_meter,
        ]);
    }

    private function openLocationDialog(string $action, int $id): void
    {
        $location = LokasiKantor::query()->findOrFail($id);
        $this->locationNotice = null;
        $this->pendingLocationId = $location->getKey();
        $this->pendingLocationAction = $action;
    }

    private function notifyLocation(string $message, string $tone = 'success'): void
    {
        $this->locationNotice = $message;
        $this->locationNoticeTone = $tone;
    }

    private function approvedLeaveTypes(array $employeeIds, string $date): array
    {
        $types = [];

        foreach (PengajuanIzin::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $date)
            ->whereDate('tanggal_selesai', '>=', $date)
            ->get(['karyawan_id']) as $leave) {
            $types[$leave->karyawan_id] = 'Izin';
        }

        foreach (PengajuanCuti::query()
            ->whereIn('karyawan_id', $employeeIds)
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $date)
            ->whereDate('tanggal_selesai', '>=', $date)
            ->get(['karyawan_id']) as $leave) {
            $types[$leave->karyawan_id] = 'Cuti';
        }

        return $types;
    }

    private function initials(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = $parts[0] ?? '?';
        $last = count($parts) > 1 ? $parts[array_key_last($parts)] : '';

        return mb_strtoupper(mb_substr($first, 0, 1).mb_substr($last, 0, 1), 'UTF-8');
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
