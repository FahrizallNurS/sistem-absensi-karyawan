<?php

namespace App\Http\Resources\Api\Mobile\Submission;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SubmissionDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $type = JenisPengajuan::from((string) $this->resource['type']);
        $status = StatusPengajuan::fromKey((string) $this->resource['status'])
            ?? StatusPengajuan::Pending;

        $detail = $this->resource['detail'] ?? [];

        foreach (['attachment', 'receipt'] as $key) {
            if (isset($detail[$key]) && is_array($detail[$key])) {
                $detail[$key] = $this->streamAttachment(
                    $detail[$key],
                    route('api.mobile.pengajuan.lampiran', [
                        'jenis' => $type->value,
                        'id' => (int) $this->resource['id'],
                    ]),
                );
            }
        }

        if (isset($detail['transfer_proof']) && is_array($detail['transfer_proof'])) {
            $detail['transfer_proof'] = $this->streamAttachment(
                $detail['transfer_proof'],
                route(
                    'api.mobile.pengajuan.reimbursement.bukti-transfer',
                    ['id' => (int) $this->resource['id']],
                ),
            );
        }

        return [
            'id' => (int) $this->resource['id'],
            'jenis' => $type->value,
            'jenis_label' => $type->label(),
            'status' => $status->key(),
            'status_label' => $status->label(),
            'submitted_at' => (string) $this->resource['submitted_at'],
            'rejection_reason' => $this->resource['rejection_reason'] ?? null,
            'detail' => $detail,
        ];
    }

    /**
     * @param  array{name?: string|null}  $attachment
     * @return array{name: string|null, url: string}
     */
    private function streamAttachment(
        array $attachment,
        string $url,
    ): array {
        return [
            'name' => $attachment['name'] ?? null,
            'url' => $url,
        ];
    }
}
