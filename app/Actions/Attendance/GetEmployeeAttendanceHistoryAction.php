<?php

namespace App\Actions\Attendance;

use App\Exceptions\Device\DeviceException;
use App\Models\User;
use App\Support\Attendance\AttendanceRecordStatus as Status;
use App\Support\Attendance\LatenessFormatter;
use App\Support\Attendance\PunchSources;
use App\Support\Attendance\ScheduleResolver;
use Carbon\CarbonImmutable;

final class GetEmployeeAttendanceHistoryAction
{
    private const LOCALE = 'id';

    public function __construct(
        private readonly GetAttendanceHistoryAction $history,
        private readonly PunchSources $sources,
        private readonly ScheduleResolver $schedules,
    ) {}

    /**
     * @return array{rows: list<Row>, summary: Summary}
     */
    public function execute(User $user, CarbonImmutable $month): array
    {
        $history = $this->history->execute($user, $month->format('Y-m'));

        if (! ($history['has_karyawan'] ?? false)) {
            return ['rows' => [], 'summary' => $this->summarize([])];
        }

        $karyawan = $user->karyawan;

        $today = CarbonImmutable::now(config('attendance.mobile.timezone'))->startOfDay();
        $first = $month->startOfMonth();
        $last = $month->endOfMonth()->startOfDay();

        // Tanggal setelah hari ini tidak ditampilkan.
        if ($last->gt($today)) {
            $last = $today;
        }

        $sources = $this->sources->between(
            [$karyawan->id],
            $month->startOfMonth(),
            $month->endOfMonth(),
        )[$karyawan->id] ?? [];

        $byDate = array_column($history['riwayat'], null, 'tanggal');
        $registeredOn = $karyawan->created_at?->toDateString() ?? '1970-01-01';

        $rows = [];

        for ($day = $first; $day->lte($last); $day = $day->addDay()) {
            $key = $day->toDateString();

            $item = $byDate[$key]
                ?? $this->missingDay($karyawan->id, $day, $today, $registeredOn);

            if ($item === null) {
                continue;
            }

            $row = $this->toRow($item, $sources[$key] ?? []);

            if ($this->isHidden($row)) {
                continue;
            }

            $rows[] = $row;
        }

        return [
            'rows' => $rows,
            'summary' => $this->summarize($rows),
        ];
    }

    private function missingDay(
        int $karyawanId,
        CarbonImmutable $day,
        CarbonImmutable $today,
        string $registeredOn,
    ): ?array {
        // Sama seperti riwayat admin: hari Minggu diabaikan.
        if ($day->isSunday()) {
            return null;
        }

        $isToday = $day->isSameDay($today);

        // Penutupan harian tidak menghitung hari pendaftaran dan hari sebelumnya.
        if (! $isToday && $day->toDateString() <= $registeredOn) {
            return null;
        }

        try {
            $isWorkday = $this->schedules->forDate($karyawanId, $day)->isWorkday($day);
        } catch (DeviceException) {
            // Karyawan tanpa jadwal: tidak ada hari kerja yang bisa dihitung.
            return null;
        }

        if (! $isWorkday) {
            return null;
        }

        return [
            'tanggal' => $day->toDateString(),
            // null => "Belum Tercatat" (hari ini); hari lampau => "Tanpa Absensi".
            'status' => $isToday ? null : 'Tidak-Hadir',
            'waktu_masuk' => null,
            'waktu_keluar' => null,
            'menit_terlambat' => 0,
            'keterangan' => null,
        ];
    }

    /** Izin, cuti, dan libur tanpa tap tidak tampil di tab presensi. */
    private function isHidden(array $row): bool
    {
        if (in_array($row['status'], [Status::IZIN, Status::CUTI], true)) {
            return true;
        }

        return $row['status'] === Status::HOLIDAY && blank($row['check_in']);
    }

    private function toRow(array $item, array $punch): array
    {
        $date = CarbonImmutable::parse($item['tanggal'])->locale(self::LOCALE);

        return [
            'date_iso' => $item['tanggal'],
            'date' => $date->translatedFormat('d M Y'),
            'date_long' => $date->translatedFormat('l, d F Y'),
            'day' => $date->translatedFormat('l'),
            'check_in' => $item['waktu_masuk'],
            'check_in_source' => $punch['in'] ?? null,
            'check_out' => $item['waktu_keluar'],
            'check_out_source' => $punch['out'] ?? null,
            'late' => LatenessFormatter::format((int) ($item['menit_terlambat'] ?? 0)),
            'status' => Status::resolve(
                $item['status'],
                $item['waktu_masuk'] !== null,
                $item['waktu_keluar'] !== null,
            ),
            'note' => $this->note($item['keterangan'] ?? null),
        ];
    }

    /** Keterangan kosong atau hanya spasi dianggap tidak ada. */
    private function note(mixed $value): ?string
    {
        $note = is_string($value) ? trim($value) : '';

        return $note !== '' ? $note : null;
    }

    private function summarize(array $rows): array
    {
        $count = array_count_values(array_column($rows, 'status'));

        return [
            'kehadiran' => ($count[Status::COMPLETE] ?? 0) + ($count[Status::MISSING_CHECKOUT] ?? 0),
            'terlambat' => count(array_filter($rows, static fn (array $row): bool => filled($row['late']))),
            'tanpa_absensi' => $count[Status::ABSENT] ?? 0,
        ];
    }
}