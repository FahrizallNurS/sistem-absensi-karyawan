<?php

namespace App\Actions\Submissions;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;

final class FindSubmissionAction
{
    public function execute(
        JenisPengajuan $type,
        int $id,
        ?int $karyawanId = null,
    ): ?array {
        return match ($type) {
            JenisPengajuan::Cuti => $this->fromCuti(
                $this->findSubmission(PengajuanCuti::class, $id, $karyawanId)
            ),
            JenisPengajuan::Izin => $this->fromIzin(
                $this->findSubmission(PengajuanIzin::class, $id, $karyawanId)
            ),
            JenisPengajuan::Lembur => $this->fromLembur(
                $this->findSubmission(PengajuanLembur::class, $id, $karyawanId)
            ),
            JenisPengajuan::Reimbursement => $this->fromReimbursement(
                $this->findSubmission(
                    PengajuanReimbursement::class,
                    $id,
                    $karyawanId,
                )
            ),
        };
    }

    private function findSubmission(
        string $modelClass,
        int $id,
        ?int $karyawanId,
    ): PengajuanCuti|PengajuanIzin|PengajuanLembur|PengajuanReimbursement|null {
        $query = $modelClass::query()->with('karyawan.user');

        if ($karyawanId !== null) {
            $query->where('karyawan_id', $karyawanId);
        }

        return $query->find($id);
    }

    private function fromCuti(?PengajuanCuti $submission): ?array
    {
        if ($submission === null) {
            return null;
        }

        return $this->base($submission, JenisPengajuan::Cuti, [
            'purpose' => $submission->jenis_cuti ?: 'Cuti',
            'start_date' => $this->date($submission->tanggal_mulai),
            'end_date' => $this->date($submission->tanggal_selesai),
            'reason' => $submission->keterangan,
        ]);
    }

    private function fromIzin(?PengajuanIzin $submission): ?array
    {
        if ($submission === null) {
            return null;
        }

        $detail = [
            'purpose' => $submission->jenis_izin ?: 'Izin',
            'start_date' => $this->date($submission->tanggal_mulai),
            'end_date' => $this->date($submission->tanggal_selesai),
            'reason' => $submission->keterangan,
        ];

        $attachment = $this->attachment($submission->file_lampiran_path);

        if ($attachment !== null) {
            $detail['attachment'] = $attachment;
        }

        return $this->base($submission, JenisPengajuan::Izin, $detail);
    }

    private function fromLembur(?PengajuanLembur $submission): ?array
    {
        if ($submission === null) {
            return null;
        }

        $date = $this->date($submission->tanggal_lembur);
        $timezone = config('attendance.mobile.timezone');
        $start = CarbonImmutable::parse(
            $date.' '.substr((string) $submission->jam_mulai, 0, 5),
            $timezone,
        );
        $end = CarbonImmutable::parse(
            $date.' '.substr((string) $submission->jam_selesai, 0, 5),
            $timezone,
        );

        if ($end->lessThan($start)) {
            $end = $end->addDay();
        }

        $minutes = (int) $start->diffInMinutes($end);
        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;
        $crossesMidnight = $end->toDateString() !== $start->toDateString();

        $duration = implode(' ', array_filter([
            $hours > 0 ? "{$hours} jam" : null,
            $remainder > 0 ? "{$remainder} menit" : null,
        ]));

        return $this->base($submission, JenisPengajuan::Lembur, [
            'date' => $date,
            'start_time' => $start->format('H:i'),
            'end_time' => $end->format('H:i'),
            'end_date' => $end->toDateString(),
            'ends_next_day' => $crossesMidnight,
            'start_time_label' => $start->format('H.i').' WIB',
            'end_time_label' => $end->format('H.i').' WIB'
                .($crossesMidnight ? ' (keesokan hari)' : ''),
            'duration_minutes' => $minutes,
            'duration_label' => $duration !== '' ? $duration : '0 menit',
            'reason' => $submission->alasan_lembur,
        ]);
    }

    private function fromReimbursement(
        ?PengajuanReimbursement $submission
    ): ?array {
        if ($submission === null) {
            return null;
        }

        $amount = $submission->nominal === null
            ? null
            : (float) $submission->nominal;

        // DIUBAH: key 'note' => null dihapus (tidak punya sumber data).
        $detail = [
            'expense_date' => $this->date($submission->tanggal_transaksi),
            'purpose' => $submission->keperluan_pengeluaran,
            'amount' => $amount,
            'amount_label' => $amount === null
                ? '-'
                : 'Rp'.number_format($amount, 0, ',', '.'),
        ];

        $receipt = $this->attachment($submission->file_lampiran_path);

        if ($receipt !== null) {
            $detail['receipt'] = $receipt;
        }

        // DIUBAH: catatan admin ikut dipetakan bersama bukti transfer.
        $transferProof = $this->attachment($submission->bukti_transfer_path);

        if ($transferProof !== null) {
            $detail['transfer_proof'] = $transferProof;
            $detail['transfer_note'] = $submission->catatan_admin;
        }

        return $this->base(
            $submission,
            JenisPengajuan::Reimbursement,
            $detail,
        );
    }

    private function base(
        PengajuanCuti|PengajuanIzin|PengajuanLembur|PengajuanReimbursement $submission,
        JenisPengajuan $type,
        array $detail,
    ): ?array {
        $employee = $submission->karyawan;
        $user = $employee?->user;

        if ($employee === null || $user === null) {
            return null;
        }

        $name = trim((string) $user->nama);

        return [
            'id' => (int) $submission->getKey(),
            'employee_id' => (int) $employee->getKey(),
            'employee_code' => $employee->employee_code,
            'name' => $name !== '' ? $name : '-',
            'initials' => $this->initials($name),
            'position' => (string) $employee->jabatan,
            'type' => $type->value,
            'type_label' => $type->label(),
            'submitted_at' => CarbonImmutable::parse($submission->created_at)
                ->toIso8601String(),
            'status' => StatusPengajuan::fromDatabase($submission->status)
                ?->key() ?? 'menunggu',
            'rejection_reason' => $submission->alasan_penolakan,
            // BARU: waktu pengajuan diproses admin (null jika masih Pending)
            'processed_at' => $submission->diproses_pada?->toIso8601String(),
            'detail' => $detail,
        ];
    }

    private function date(CarbonInterface|string|null $value): string
    {
        if ($value === null) {
            return '';
        }

        return CarbonImmutable::parse($value)->toDateString();
    }

    private function attachment(?string $path): ?array
    {
        $path = trim((string) $path);

        if ($path === '') {
            return null;
        }

        return [
            'name' => basename(str_replace('\\', '/', $path)),
            'size' => 'Lampiran',
            'path' => Storage::url($path),
            'disk_path' => $path,
        ];
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', $name) ?: [];

        return mb_strtoupper(implode('', array_map(
            static fn (string $part): string => mb_substr($part, 0, 1),
            array_slice($parts, 0, 2),
        )));
    }
}