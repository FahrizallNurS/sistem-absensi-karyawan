<?php

namespace App\Actions\Attendance;

use App\Models\RekapPresensi;
use App\Models\User;
use App\Support\Attendance\AttendanceRecordStatus as Status;
use App\Support\Attendance\LatenessFormatter;
use App\Support\Attendance\PunchSources;
use Carbon\CarbonImmutable;

/**
 * @phpstan-type Row array{
 *     date_iso: string,
 *     date: string,
 *     date_long: string,
 *     day: string,
 *     check_in: ?string,
 *     check_in_source: mixed,
 *     check_out: ?string,
 *     check_out_source: mixed,
 *     late: ?string,
 *     status: string,
 *     note: ?string,
 * }
 * @phpstan-type Summary array{kehadiran: int, terlambat: int, tanpa_absensi: int}
 */
final class GetEmployeeAttendanceHistoryAction
{
    private const LOCALE = 'id';

    public function __construct(
        private readonly PunchSources $sources,
    ) {}

    /**
     * Baris dan ringkasan berasal dari kumpulan data yang sama, sehingga
     * keduanya selalu konsisten untuk bulan yang diminta.
     *
     * @return array{rows: list<Row>, summary: Summary}
     */
    public function execute(User $user, CarbonImmutable $month): array
    {
        $karyawan = $user->karyawan;

        if ($karyawan === null) {
            return $this->result([]);
        }

        $from = $month->startOfMonth();
        $to = $this->lastVisibleDay($month);

        // Bulan yang belum dimulai tidak punya riwayat.
        if ($to->lt($from)) {
            return $this->result([]);
        }

        $punches = $this->sources->between([$karyawan->id], $from, $to)[$karyawan->id] ?? [];

        $rows = RekapPresensi::query()
            ->where('karyawan_id', $karyawan->id)
            ->whereBetween('tanggal_presensi', [$from->toDateString(), $to->toDateString()])
            ->orderBy('tanggal_presensi')
            ->get()
            // Sama seperti riwayat admin: hari Minggu diabaikan.
            ->reject(static fn (RekapPresensi $recap): bool => $recap->tanggal_presensi->isSunday())
            ->map(fn (RekapPresensi $recap): array => $this->toRow(
                $recap,
                $punches[$recap->tanggal_presensi->toDateString()] ?? [],
            ))
            ->reject(fn (array $row): bool => $this->isHidden($row))
            ->values()
            ->all();

        return $this->result($rows);
    }

    /** Tanggal setelah hari ini tidak ditampilkan. */
    private function lastVisibleDay(CarbonImmutable $month): CarbonImmutable
    {
        $endOfToday = CarbonImmutable::now(config('attendance.mobile.timezone'))->endOfDay();

        return $month->endOfMonth()->min($endOfToday);
    }

    /**
     * @param  list<Row>  $rows
     * @return array{rows: list<Row>, summary: Summary}
     */
    private function result(array $rows): array
    {
        return [
            'rows' => $rows,
            'summary' => $this->summarize($rows),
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

    /**
     * @param  array<string, mixed>  $punch  Sumber tap masuk/keluar pada tanggal tersebut.
     * @return Row
     */
    private function toRow(RekapPresensi $recap, array $punch): array
    {
        $date = $recap->tanggal_presensi->toImmutable()->locale(self::LOCALE);

        return [
            'date_iso' => $date->toDateString(),
            'date' => $date->translatedFormat('d M Y'),
            'date_long' => $date->translatedFormat('l, d F Y'),
            'day' => $date->translatedFormat('l'),
            'check_in' => $recap->waktu_masuk?->format('H:i'),
            'check_in_source' => $punch['in'] ?? null,
            'check_out' => $recap->waktu_keluar?->format('H:i'),
            'check_out_source' => $punch['out'] ?? null,
            'late' => LatenessFormatter::format((int) $recap->menit_terlambat),
            'status' => Status::resolve(
                $recap->status_kehadiran,
                $recap->waktu_masuk !== null,
                $recap->waktu_keluar !== null,
            ),
            'note' => $this->note($recap->catatan),
        ];
    }

    /** Catatan kosong atau hanya spasi dianggap tidak ada. */
    private function note(?string $value): ?string
    {
        $note = trim((string) $value);

        return $note !== '' ? $note : null;
    }

    /**
     * @param  list<Row>  $rows
     * @return Summary
     */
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