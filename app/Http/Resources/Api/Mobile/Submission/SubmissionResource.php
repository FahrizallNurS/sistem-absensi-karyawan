<?php

namespace App\Http\Resources\Api\Mobile\Submission;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

final class SubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $status = StatusPengajuan::fromDatabase($this->status)
            ?? StatusPengajuan::Pending;

        $jenis = $this->jenis();

        return [
            'jenis' => $jenis->value,
            'id' => (int) $this->id,
            'status' => $status->key(),
            'status_label' => $status->label(),
            'submitted_at' => CarbonImmutable::parse($this->created_at)
                ->toIso8601String(),
            'uuid_pengajuan' => $this->uuid_pengajuan,
            'keterangan' => $this->keteranganFor($jenis),
            // Field jam dan durasi hanya ada untuk lembur; jenis lain tidak berubah.
            $this->mergeWhen(
                $jenis === JenisPengajuan::Lembur,
                fn (): array => $this->resource->overtimeWindow()->toArray(),
            ),
        ];
    }

    private function jenis(): JenisPengajuan
    {
        return match (true) {
            $this->resource instanceof PengajuanCuti => JenisPengajuan::Cuti,
            $this->resource instanceof PengajuanIzin => JenisPengajuan::Izin,
            $this->resource instanceof PengajuanLembur => JenisPengajuan::Lembur,
            $this->resource instanceof PengajuanReimbursement => JenisPengajuan::Reimbursement,
            default => throw new LogicException('Jenis pengajuan tidak dikenali.'),
        };
    }

    // BARU: tiap jenis menyimpan keterangannya di kolom yang berbeda.
    private function keteranganFor(JenisPengajuan $jenis): ?string
    {
        return match ($jenis) {
            JenisPengajuan::Cuti, JenisPengajuan::Izin => $this->keterangan,
            JenisPengajuan::Lembur => $this->alasan_lembur,
            JenisPengajuan::Reimbursement => $this->keperluan_pengeluaran,
        };
    }
}