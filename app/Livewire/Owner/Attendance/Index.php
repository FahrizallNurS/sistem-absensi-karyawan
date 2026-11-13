<?php

namespace App\Livewire\Owner\Attendance;

use App\Support\ArrayPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Pemantauan Presensi', 'livewirePage' => true])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    private const FILTERS = ['semua', 'hadir', 'tidak-hadir', 'terlambat', 'lembur'];

    #[Locked]
    public array $employeeSamples = [];

    #[Locked]
    public array $attendanceSamples = [];

    public string $search = '';

    public string $statusFilter = 'semua';

    public string $selectedDate = '';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(): void
    {
        $samples = require resource_path('data/owner-panel-samples.php');
        $this->employeeSamples = $samples['employees'];
        $this->attendanceSamples = $samples['attendance'];
        $this->selectedDate = now('Asia/Jakarta')->format('Y-m-d');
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
        if ($this->selectedDate !== '' && ! $this->isValidDate($this->selectedDate)) {
            $this->selectedDate = now('Asia/Jakarta')->format('Y-m-d');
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
        $today = now('Asia/Jakarta')->format('Y-m-d');
        $avatarClasses = [
            'EMP-001' => 'avatar-blue',
            'EMP-014' => 'avatar-yellow',
            'EMP-023' => 'avatar-purple',
            'EMP-036' => 'avatar-gray',
            'EMP-042' => 'avatar-pink',
            'EMP-050' => 'avatar-blue',
            'EMP-055' => 'avatar-yellow',
            'EMP-060' => 'avatar-purple',
        ];
        $activeEmployees = array_filter(
            $this->employeeSamples,
            static fn (array $employee): bool => ($employee['office'] ?? null) === 'crog'
                && ($employee['status_key'] ?? null) === 'aktif'
        );

        return array_map(function (array $employee) use ($today, $avatarClasses): array {
            $attendance = $this->attendanceSamples[$employee['id']] ?? [
                'check_in' => '—',
                'check_out' => '—',
                'attendance_status_key' => 'belum-tercatat',
                'attendance_status_label' => 'Belum Tercatat',
                'badge_class' => 'badge-belum',
            ];
            $statusKey = strtolower(trim((string) ($attendance['attendance_status_key'] ?? 'belum-tercatat')));
            $checkIn = trim((string) ($attendance['check_in'] ?? '—'));
            $hasValidCheckIn = $this->isValidTime($checkIn);
            $absenceStatuses = ['belum-tercatat', 'izin', 'cuti', 'tidak-hadir'];
            $presentStatuses = ['hadir', 'terlambat', 'belum-pulang', 'lembur'];
            $isPresent = ! in_array($statusKey, $absenceStatuses, true)
                && (in_array($statusKey, $presentStatuses, true) || $hasValidCheckIn);
            $isLate = $isPresent && (
                $statusKey === 'terlambat'
                || ($hasValidCheckIn && strcmp($checkIn, '08:05') > 0)
            );
            $summaryStatusKey = $statusKey === 'lembur'
                ? 'lembur'
                : ($isLate ? 'terlambat' : ($isPresent ? 'hadir' : 'tidak-hadir'));
            $checkInIsMuted = in_array($statusKey, $absenceStatuses, true);

            return array_merge($employee, $attendance, [
                'attendance_date' => $today,
                'avatar_class' => $avatarClasses[$employee['id']] ?? 'avatar-blue',
                'check_in_display' => $checkInIsMuted
                    ? (in_array($statusKey, ['izin', 'cuti'], true) ? ucfirst($statusKey) : 'Belum Tercatat')
                    : $checkIn,
                'check_out_display' => $attendance['check_out'] ?? '—',
                'check_in_muted' => $checkInIsMuted,
                'presensi_status_key' => $summaryStatusKey,
                'presensi_status_label' => match ($summaryStatusKey) {
                    'hadir' => 'Hadir',
                    'terlambat' => 'Terlambat',
                    'lembur' => 'Lembur',
                    default => 'Tidak Hadir',
                },
                'presensi_badge_class' => match ($summaryStatusKey) {
                    'hadir' => 'badge-hadir',
                    'terlambat' => 'badge-terlambat',
                    'lembur' => 'badge-lembur',
                    default => 'badge-tidak-hadir',
                },
                'is_present' => $isPresent,
                'is_late' => $isLate,
            ]);
        }, array_values($activeEmployees));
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
            $matchesDate = $this->selectedDate === '' || $record['attendance_date'] === $this->selectedDate;
            $matchesStatus = match ($this->statusFilter) {
                'hadir' => $record['is_present'],
                'tidak-hadir' => ! $record['is_present'],
                'terlambat' => $record['is_late'],
                'lembur' => $record['presensi_status_key'] === 'lembur',
                default => true,
            };
            $searchable = mb_strtolower(implode(' ', [
                $record['name'],
                $record['id'],
                $record['position'],
                $record['check_in_display'],
                $record['check_out_display'],
                $record['presensi_status_label'],
            ]), 'UTF-8');

            return $matchesDate && $matchesStatus && ($query === '' || str_contains($searchable, $query));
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
        return view('livewire.owner.attendance.index');
    }

    private function isValidTime(string $time): bool
    {
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time) === 1;
    }

    private function isValidDate(string $date): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
