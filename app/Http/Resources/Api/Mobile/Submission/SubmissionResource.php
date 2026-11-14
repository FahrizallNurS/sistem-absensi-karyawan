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

        return [
            'jenis' => $this->jenis()->value,
            'id' => (int) $this->id,
            'status' => $status->key(),
            'status_label' => $status->label(),
            'submitted_at' => CarbonImmutable::parse($this->created_at)
                ->toIso8601String(),
            'uuid_pengajuan' => $this->uuid_pengajuan,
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
}
