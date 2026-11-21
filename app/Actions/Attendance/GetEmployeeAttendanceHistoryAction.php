<?php

namespace App\Actions\Attendance;

use App\Models\User;
use App\Support\Attendance\AttendanceRecordStatus as Status;
use App\Support\Attendance\LatenessFormatter;
use App\Support\Attendance\PunchSources;
use Carbon\CarbonImmutable;

/**
 * Riwayat presensi satu bulan untuk halaman Riwayat di panel karyawan.
 *
 * Tidak menghitung ulang apa pun: data mentah tetap dari
 * GetAttendanceHistoryAction, status dari AttendanceRecordStatus, sumber dari
 * PunchSources, dan format keterlambatan dari LatenessFormatter. Class ini
 * hanya merangkainya menjadi baris tabel dan angka ringkasan, sehingga
 * kosakata status panel karyawan selalu sama dengan panel admin.
 *
 * @phpstan-type Row array{
 *     date_iso: string,
 *     date: string,
 *     date_long: string,
 *     day: string,
 *     check_in: ?string,
 *     check_in_source: ?string,
 *     check_out: ?string,
 *     check_out_source: ?string,
 *     late: ?string,
 *     status: string,
 *     note: ?string,
 * }
 * @phpstan-type Summary array{
 *     kehadiran: int,
 *     izin: int,
 *     cuti: int,
 *     tanpa_absensi: int,
 * }
 */
final class GetEmployeeAttendanceHistoryAction
{
    private const LOCALE = 'id';

    public function __construct(
        private readonly GetAttendanceHistoryAction $history,
        private readonly PunchSources $sources,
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

        $sources = $this->sources->between(
            [$user->karyawan->id],
            $month->startOfMonth(),
            $month->endOfMonth(),
        )[$user->karyawan->id] ?? [];

        $rows = array_map(
            fn (array $item): array => $this->toRow($item, $sources[$item['tanggal']] ?? []),
            $history['riwayat'],
        );

        return [
            'rows' => $rows,
            'summary' => $this->summarize($rows),
        ];
    }

    /**
     * @param  array<string, mixed>  $item   Satu entri dari GetAttendanceHistoryAction.
     * @param  array{in?: string, out?: string}  $punch  Sumber presensi pada tanggal itu.
     * @return Row
     */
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

    /**
     * Kehadiran = Lengkap + Belum Keluar. Libur dan Belum Tercatat tidak
     * dihitung di kartu mana pun. Terlambat bukan status, jadi tidak punya angka.
     *
     * @param  list<Row>  $rows
     * @return Summary
     */
    private function summarize(array $rows): array
    {
        $count = array_count_values(array_column($rows, 'status'));

        return [
            'kehadiran' => ($count[Status::COMPLETE] ?? 0) + ($count[Status::MISSING_CHECKOUT] ?? 0),
            'izin' => $count[Status::IZIN] ?? 0,
            'cuti' => $count[Status::CUTI] ?? 0,
            'tanpa_absensi' => $count[Status::ABSENT] ?? 0,
        ];
    }
}