<?php

namespace App\Actions\Submissions\Admin;

use App\Actions\Notifications\NotifySubmissionDecided; 
use App\Actions\Submissions\Admin\Concerns\LocksPendingSubmission;
use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RejectSubmissionAction
{
    use LocksPendingSubmission;

    // BARU
    public function __construct(
        private readonly NotifySubmissionDecided $notifier,
    ) {}

    public function execute(
        JenisPengajuan $type,
        int $submissionId,
        User $actor,
        string $reason,
    ): void {
        DB::transaction(function () use ($type, $submissionId, $actor, $reason): void {
        $submission = $this->lockPending($type, $submissionId, $actor);

            $submission->update([
                'status' => StatusPengajuan::Ditolak->value,
                'alasan_penolakan' => trim($reason),
                'diproses_pada' => now(),
            ]);

            $this->notifier->handle($type, $submission); 
        });
    }
}
