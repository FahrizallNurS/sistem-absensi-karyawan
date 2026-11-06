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
            'jenis' => $type->value,
            'jenis_label' => $type->label(),
            'id' => (int) $this->resource['id'],
            'status' => $status->key(),
            'status_label' => $status->label(),
            'submitted_at' => (string) $this->resource['submitted_at'],
        ];
    }
}
