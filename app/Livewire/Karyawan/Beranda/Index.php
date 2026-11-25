<?php

namespace App\Livewire\Karyawan\Beranda;

use App\Actions\Attendance\GetAttendanceDay;
use App\Actions\Attendance\GetEmployeeAttendanceHistoryAction;
use App\Actions\Attendance\RecordMobileAttendance;
use App\Enums\JenisPresensi;
use App\Enums\SumberPresensi;
use App\Exceptions\Device\DeviceException;
use App\Exceptions\Mobile\MobileAttendanceException;
use App\Models\LokasiKantor;
use App\Support\Pagination\ArrayPagination;
use App\Support\Pagination\TablePagination;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.karyawan', [
    'title' => 'Beranda | Presensi Pintar',
])]
class Index extends Component
{
    use WithPagination;

    public bool $showAttendanceModal = false;

    public string $attendanceStep = 'confirm'; // 'confirm' | 'success'

    public string $recordedTime = '';

    public string $recordedActionLabel = 'masuk';

    public ?string $attendanceError = null;

    public function openAttendanceModal(): void
    {
        $this->attendanceError = null;
        $this->attendanceStep = 'confirm';
        $this->showAttendanceModal = true;
    }

    public function closeAttendanceModal(): void
    {
        $this->attendanceError = null;
        $this->showAttendanceModal = false;
        $this->attendanceStep = 'confirm';
    }

    public function confirmAttendance(
        ?float $latitude = null,
        ?float $longitude = null,
        ?float $accuracy = null,
    ): void {
        $this->attendanceError = null;

        $user = Auth::user();
        $karyawan = $user?->karyawan;

        if ($user === null || $karyawan === null) {
            $this->attendanceError = 'Data profil karyawan tidak ditemukan.';

            return;
        }

        if ($latitude === null || $longitude === null) {
            $this->attendanceError = 'Koordinat lokasi GPS tidak terbaca. Aktifkan izin lokasi lalu coba lagi.';

            return;
        }

        $tz = config('attendance.mobile.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);

        try {
            $day = app(GetAttendanceDay::class)->handle($karyawan, $now);
            $nextAction = $day->nextAction();

            if ($nextAction === null) {
                $this->attendanceError = 'Presensi masuk dan pulang hari ini sudah tercatat.';

                return;
            }

            $result = app(RecordMobileAttendance::class)->handle(
                user: $user,
                uuid: (string) Str::uuid(),
                jenis: $nextAction,
                latitude: $latitude,
                longitude: $longitude,
                accuracy: $accuracy ?? 10.0,
                sumber: SumberPresensi::Website,
            );

            $this->recordedActionLabel = $nextAction === JenisPresensi::Keluar ? 'pulang' : 'masuk';
            $this->recordedTime = $result->waktu->setTimezone($tz)->format('H:i');
            $this->attendanceStep = 'success';

            unset($this->monthlyHistory);
        } catch (MobileAttendanceException|DeviceException $e) {
            $this->attendanceError = $e->getMessage();
        }
    }

    /**
     * @return array{rows: list<array<string, mixed>>, summary: array<string, int>}
     */
    #[Computed]
    public function monthlyHistory(): array
    {
        $tz = config('attendance.mobile.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);

        return app(GetEmployeeAttendanceHistoryAction::class)->execute(
            Auth::user(),
            $now,
        );
    }

    /**
     * Riwayat presensi minggu berjalan (Senin – Minggu), terbaru di paling atas.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function weeklyRows(): array
    {
        $tz = config('attendance.mobile.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);

        $weekStart = $now->startOfWeek(CarbonInterface::MONDAY)->toDateString();
        $weekEnd = $now->endOfWeek(CarbonInterface::SUNDAY)->toDateString();

        $rows = collect($this->monthlyHistory['rows'])
            ->filter(static fn (array $row): bool => $row['date_iso'] >= $weekStart && $row['date_iso'] <= $weekEnd);

        if ($now->startOfWeek(CarbonInterface::MONDAY)->month !== $now->month) {
            $prevMonthHistory = app(GetEmployeeAttendanceHistoryAction::class)->execute(
                Auth::user(),
                $now->subMonthNoOverflow(),
            );

            $prevRows = collect($prevMonthHistory['rows'])
                ->filter(static fn (array $row): bool => $row['date_iso'] >= $weekStart && $row['date_iso'] <= $weekEnd);

            $rows = $prevRows->concat($rows)->unique('date_iso');
        }

        return $rows->sortByDesc('date_iso')->values()->all();
    }

    public function render(): View
    {
        $tz = config('attendance.mobile.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz)->locale('id');
        $user = Auth::user();
        $karyawan = $user?->karyawan;

        $greeting = match (true) {
            $now->hour < 11 => 'Selamat pagi',
            $now->hour < 15 => 'Selamat siang',
            $now->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $monthSummary = $this->monthlyHistory['summary'];
        $summary = [
            'masuk' => $monthSummary['kehadiran'] ?? 0,
            'terlambat' => $monthSummary['terlambat'] ?? 0,
            'tanpa_absen' => $monthSummary['tanpa_absensi'] ?? 0,
        ];

        $today = $this->buildTodayState($karyawan, $now, $tz);
        $isClockOut = $today['clock_in'] !== null && $today['clock_out'] === null;

        $weekStart = $now->startOfWeek(CarbonInterface::MONDAY)->locale('id');
        $weekEnd = $now->endOfWeek(CarbonInterface::SUNDAY)->locale('id');
        $weekPeriodLabel = 'minggu ini ('.$weekStart->translatedFormat('d M').' – '.$weekEnd->translatedFormat('d M Y').')';

        return view('livewire.karyawan.beranda.index', [
            'greeting' => $greeting,
            'firstName' => explode(' ', trim($user?->nama ?? 'Karyawan'))[0],
            'formattedDate' => $now->translatedFormat('l, d F Y'),
            'shortDate' => $now->translatedFormat('d M Y'),
            'monthLabel' => $now->translatedFormat('F Y'),
            'summary' => $summary,
            'today' => $today,
            'isClockOut' => $isClockOut,
            'records' => ArrayPagination::make(
                $this->weeklyRows,
                $this->getPage(),
                TablePagination::PER_PAGE,
                request()->url(),
            ),
            'weekPeriodLabel' => $weekPeriodLabel,
        ]);
    }

    private function buildTodayState($karyawan, CarbonImmutable $now, string $tz): array
    {
        $defaultOffice = LokasiKantor::query()->active()->orderBy('id')->first();

        $fallback = [
            'schedule_start' => '08.00',
            'schedule_end' => '17.00',
            'schedule_type' => 'Jadwal reguler',
            'work_days' => 'Senin – Jumat',
            'location' => $defaultOffice?->nama_kantor ?? 'Kantor pusat',
            'latitude' => (float) ($defaultOffice?->latitude ?? -7.6298),
            'longitude' => (float) ($defaultOffice?->longitude ?? 111.5239),
            'radius_meters' => (int) ($defaultOffice?->radius_meter ?? 100),
            'device_active' => $defaultOffice !== null,
            'clock_in' => null,
            'clock_in_status' => 'Belum Presensi',
            'clock_out' => null,
            'clock_out_status' => 'Belum Presensi',
            'can_punch' => false,
            'is_complete' => false,
        ];

        if ($karyawan === null) {
            return $fallback;
        }

        try {
            $day = app(GetAttendanceDay::class)->handle($karyawan, $now);
            $office = $day->office ?? $defaultOffice;
            $schedule = $day->schedule;
            $recap = $day->recap;

            $clockInTime = $day->checkIn?->waktu_presensi?->setTimezone($tz)->format('H.i')
                ?? ($recap?->waktu_masuk ? substr(str_replace(':', '.', (string) $recap->waktu_masuk), 0, 5) : null);

            $clockOutTime = $day->checkOut?->waktu_presensi?->setTimezone($tz)->format('H.i')
                ?? ($recap?->waktu_keluar ? substr(str_replace(':', '.', (string) $recap->waktu_keluar), 0, 5) : null);

            $lateMinutes = (int) ($recap?->menit_terlambat ?? 0);
            $clockInStatus = match (true) {
                $clockInTime === null => 'Belum Presensi',
                $lateMinutes > 0 => "Terlambat {$lateMinutes} menit",
                default => 'Tepat waktu',
            };

            $clockOutStatus = $clockOutTime !== null ? 'Sudah Presensi' : 'Belum Presensi';

            return [
                'schedule_start' => substr(str_replace(':', '.', (string) $schedule->jam_masuk), 0, 5),
                'schedule_end' => substr(str_replace(':', '.', (string) $schedule->jam_pulang), 0, 5),
                'schedule_type' => $schedule->nama_jadwal ?: 'Jadwal reguler',
                'work_days' => $this->formatWorkDays($schedule->hari_kerja),
                'location' => $office?->nama_kantor ?? 'Kantor pusat',
                'latitude' => (float) ($office?->latitude ?? -7.6298),
                'longitude' => (float) ($office?->longitude ?? 111.5239),
                'radius_meters' => (int) ($office?->radius_meter ?? 100),
                'device_active' => $office !== null,
                'clock_in' => $clockInTime,
                'clock_in_status' => $clockInStatus,
                'clock_out' => $clockOutTime,
                'clock_out_status' => $clockOutStatus,
                'can_punch' => $day->canPunch,
                'is_complete' => $day->isComplete(),
            ];
        } catch (DeviceException) {
            return $fallback;
        }
    }

    private function formatWorkDays(?array $days): string
    {
        $list = $days ?: ['senin', 'selasa', 'rabu', 'kamis', 'jumat'];
        $labels = array_map(static fn (string $d): string => ucfirst(strtolower($d)), $list);

        if (count($labels) <= 1) {
            return $labels[0] ?? 'Senin – Jumat';
        }

        return $labels[0].' – '.$labels[array_key_last($labels)];
    }
}