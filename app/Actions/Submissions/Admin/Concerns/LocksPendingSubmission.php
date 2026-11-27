<?php

namespace App\Actions\Submissions\Admin\Concerns;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Exceptions\SubmissionAlreadyProcessedException;
use App\Exceptions\SubmissionSelfDecisionException;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait LocksPendingSubmission
{
    private function lockPending(
        JenisPengajuan $type,
        int $submissionId,
        User $actor,
    ): Model {
        $submission = $type->modelClass()::query()
            ->with('karyawan:id,users_id')
            ->lockForUpdate()
            ->findOrFail($submissionId);

        if ($submission->status !== StatusPengajuan::Pending->value) {
            throw SubmissionAlreadyProcessedException::make();
        }

        if ($submission->karyawan?->users_id === $actor->getKey()) {
            throw SubmissionSelfDecisionException::make();
        }

        return $submission;
    }
}