<?php

namespace App\Actions\Submissions\Admin\Concerns;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Exceptions\SubmissionAlreadyProcessedException;
use Illuminate\Database\Eloquent\Model;

trait LocksPendingSubmission
{
    /**
     * Ambil pengajuan dengan row lock dan pastikan statusnya masih Pending.
     * Wajib dipanggil di dalam DB::transaction().
     */
    private function lockPending(JenisPengajuan $type, int $submissionId): Model
    {
        $submission = $type->modelClass()::query()
            ->lockForUpdate()
            ->findOrFail($submissionId);

        if ($submission->status !== StatusPengajuan::Pending->value) {
            throw SubmissionAlreadyProcessedException::make();
        }

        return $submission;
    }
}