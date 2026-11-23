<?php

namespace App\Actions\Submissions;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Riwayat pengajuan (izin, cuti, lembur, reimbursement) milik satu karyawan
 * pada satu bulan, berdasarkan TANGGAL KEJADIAN. Pengajuan izin/cuti yang
 * rentangnya menyentuh bulan itu ikut tampil.
 *
 * @phpstan-type Row array{
 *     uid: string,
 *     type: string,
 *     id: int,
 *     type_label: string,
 *     purpose: ?string,
 *     submitted_iso: string,
 *     submitted_date: string,
 *     submitted_time: string,
 *     event_label: string,
 *     event_extra: ?string,
 *     status: string,
 * }
 */
final class GetEmployeeSubmissionHistoryAction
{
    /**
     * @return array{rows: list<Row>, summary: array<string, int>}
     */
    public function execute(User $user, CarbonImmutable $month): array
    {
        $karyawanId = $user->karyawan?->id;

        if ($karyawanId === null) {
            return ['rows' => [], 'summary' => $this->summarize([])];
        }

        $start = $month->startOfMonth()->toDateString();
        $end = $month->endOfMonth()->toDateString();

        $rows = collect()
            ->merge($this->cuti($karyawanId, $start, $end))
            ->merge($this->izin($karyawanId, $start, $end))
            ->merge($this->lembur($karyawanId, $start, $end))
            ->merge($this->reimbursement($karyawanId, $start, $end))
            ->sortByDesc('submitted_iso')
            ->values()
            ->all();

        return [
            'rows' => $rows,
            'summary' => $this->summarize($rows),
        ];
    }

    private function cuti(int $karyawanId, string $start, string $end): Collection
    {
        return PengajuanCuti::query()
            ->where('karyawan_id', $karyawanId)
            ->whereDate('tanggal_mulai', '<=', $end)
            ->whereDate('tanggal_selesai', '>=', $start)
            ->get()
            ->map(fn (PengajuanCuti $item): array => $this->row(
                JenisPengajuan::Cuti,
                $item,
                $item->jenis_cuti ?: null,
                $this->period($item->tanggal_mulai, $item->tanggal_selesai),
            ));
    }

    private function izin(int $karyawanId, string $start, string $end): Collection
    {
        return PengajuanIzin::query()
            ->where('karyawan_id', $karyawanId)
            ->whereDate('tanggal_mulai', '<=', $end)
            ->whereDate('tanggal_selesai', '>=', $start)
            ->get()
            ->map(fn (PengajuanIzin $item): array => $this->row(
                JenisPengajuan::Izin,
                $item,
                $item->jenis_izin ?: null,
                $this->period($item->tanggal_mulai, $item->tanggal_selesai),
            ));
    }

    private function lembur(int $karyawanId, string $start, string $end): Collection
    {
        return PengajuanLembur::query()
            ->where('karyawan_id', $karyawanId)
            ->whereDate('tanggal_lembur', '>=', $start)
            ->whereDate('tanggal_lembur', '<=', $end)
            ->get()
            ->map(function (PengajuanLembur $item): array {
                $window = $item->overtimeWindow();

                return $this->row(
                    JenisPengajuan::Lembur,
                    $item,
                    null,
                    $this->date($item->tanggal_lembur),
                    $window->startTime().' – '.$window->endTime().' · '.$window->durationLabel(),
                );
            });
    }

    private function reimbursement(int $karyawanId, string $start, string $end): Collection
    {
        return PengajuanReimbursement::query()
            ->where('karyawan_id', $karyawanId)
            ->whereDate('tanggal_transaksi', '>=', $start)
            ->whereDate('tanggal_transaksi', '<=', $end)
            ->get()
            ->map(fn (PengajuanReimbursement $item): array => $this->row(
                JenisPengajuan::Reimbursement,
                $item,
                null,
                $this->date($item->tanggal_transaksi),
                $item->nominal === null
                    ? null
                    : 'Rp'.number_format((float) $item->nominal, 0, ',', '.'),
            ));
    }

    /**
     * @return Row
     */
    private function row(
        JenisPengajuan $type,
        Model $item,
        ?string $purpose,
        string $eventLabel,
        ?string $eventExtra = null,
    ): array {
        $submitted = CarbonImmutable::parse($item->created_at)
            ->setTimezone(config('attendance.mobile.timezone'))
            ->locale('id');

        return [
            'uid' => $type->value.'-'.$item->getKey(),
            'type' => $type->value,
            'id' => (int) $item->getKey(),
            'type_label' => $type->label(),
            'purpose' => $purpose,
            'submitted_iso' => $submitted->toIso8601String(),
            'submitted_date' => $submitted->translatedFormat('d M Y'),
            'submitted_time' => $submitted->format('H:i'),
            'event_label' => $eventLabel,
            'event_extra' => $eventExtra,
            'status' => StatusPengajuan::fromDatabase($item->status)?->key() ?? 'menunggu',
        ];
    }

    private function period(CarbonInterface $start, CarbonInterface $end): string
    {
        return $start->isSameDay($end)
            ? $this->date($start)
            : $this->date($start).' – '.$this->date($end);
    }

    private function date(CarbonInterface $date): string
    {
        return CarbonImmutable::parse($date)->locale('id')->translatedFormat('d M Y');
    }

    /**
     * Jumlah pengajuan per jenis pada bulan itu.
     *
     * @param  list<Row>  $rows
     * @return array<string, int>
     */
    private function summarize(array $rows): array
    {
        $count = array_count_values(array_column($rows, 'type'));

        return collect(JenisPengajuan::cases())
            ->mapWithKeys(static fn (JenisPengajuan $type): array => [
                $type->value => (int) ($count[$type->value] ?? 0),
            ])
            ->all();
    }
}