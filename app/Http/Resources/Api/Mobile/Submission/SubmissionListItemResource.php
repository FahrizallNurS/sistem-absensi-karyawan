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

        // Hanya terisi untuk lembur; jenis lain tetap null (lihat ListSubmissionsAction).
        $overtime = $this->resource['overtime'] ?? [];

        return [
            'id' => (int) $this->resource['id'],
            'jenis' => $type->value,
            'jenis_label' => $type->label(),
            'status' => $status->key(),
            'status_label' => $status->label(),
            'submitted_at' => (string) $this->resource['submitted_at'],
            'rejection_reason' => $this->resource['rejection_reason'] ?? null,
            'purpose' => $this->resource['purpose'] ?? null,
            'keterangan' => $this->resource['keterangan'] ?? null,
            'start_date' => $this->resource['start_date'] ?? null,
            'end_date' => $this->resource['end_date'] ?? null,
            'start_time' => $overtime['start_time'] ?? null,
            'end_time' => $overtime['end_time'] ?? null,
            'ends_next_day' => $overtime['ends_next_day'] ?? null,
            'start_time_label' => $overtime['start_time_label'] ?? null,
            'end_time_label' => $overtime['end_time_label'] ?? null,
            'duration_minutes' => $overtime['duration_minutes'] ?? null,
            'duration_label' => $overtime['duration_label'] ?? null,
        ];
    }
}