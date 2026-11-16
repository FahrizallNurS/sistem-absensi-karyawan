<?php

namespace App\Notifications\Mobile;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;

final class SubmissionDecidedNotification extends MobileNotification
{
    public function __construct(
        private readonly JenisPengajuan $type,
        private readonly int $submissionId,
        private readonly StatusPengajuan $status,
    ) {}

    protected function title(): string
    {
        return sprintf(
            'Pengajuan %s %s',
            mb_strtolower($this->type->label()),
            mb_strtolower($this->status->label()),
        );
    }

    protected function body(): string
    {
        return sprintf(
            'Pengajuan %s Anda telah %s. Ketuk untuk melihat detail.',
            mb_strtolower($this->type->label()),
            mb_strtolower($this->status->label()),
        );
    }

    protected function data(): array
    {
        return [
            'kategori' => 'pengajuan',
            'tipe' => "pengajuan.{$this->type->value}.{$this->status->key()}",
            'jenis' => $this->type->value,
            'id' => $this->submissionId,
            'status' => $this->status->key(),
        ];
    }
}