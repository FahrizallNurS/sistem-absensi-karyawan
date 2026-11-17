<?php

namespace App\Http\Resources\Api\Mobile\Submission;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SubmissionListItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $type = JenisPengajuan::from((string) $this->resource['type']);
        $status = StatusPengajuan::fromKey((string) $this->resource['status'])
            ?? StatusPengajuan::Pending;

        return [
            'id' => (int) $this->resource['id'],
            'jenis' => $type->value,
            'jenis_label' => $type->label(),
            'status' => $status->key(),
            'status_label' => $status->label(),
            'submitted_at' => (string) $this->resource['submitted_at'],
            'rejection_reason' => $this->resource['rejection_reason'] ?? null,
            'purpose' => $this->resource['purpose'] ?? null,
            'keterangan' => $this->resource['keterangan'] ?? null, // BARU
            'start_date' => $this->resource['start_date'] ?? null,
            'end_date' => $this->resource['end_date'] ?? null,
        ];
    }
}