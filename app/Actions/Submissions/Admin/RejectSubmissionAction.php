<?php

namespace App\Actions\Submissions\Admin;

use App\Actions\Submissions\Admin\Concerns\LocksPendingSubmission;
use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use Illuminate\Support\Facades\DB;

final class RejectSubmissionAction
{
    use LocksPendingSubmission;

    public function execute(
        JenisPengajuan $type,
        int $submissionId,
        string $reason,
    ): void {
        DB::transaction(function () use ($type, $submissionId, $reason): void {
            $this->lockPending($type, $submissionId)->update([
                'status' => StatusPengajuan::Ditolak->value,
                'alasan_penolakan' => trim($reason),
                'diproses_pada' => now(),
            ]);
        });
    }
}