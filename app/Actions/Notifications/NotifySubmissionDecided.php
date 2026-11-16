<?php

namespace App\Actions\Notifications;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Notifications\Mobile\SubmissionDecidedNotification;
use Illuminate\Database\Eloquent\Model;

final class NotifySubmissionDecided
{
    public function handle(JenisPengajuan $type, Model $submission): void
    {
        $status = StatusPengajuan::fromDatabase($submission->status);
        $user = $submission->karyawan?->user;

        if ($status === null || $user === null) {
            return;
        }

        $user->notify(new SubmissionDecidedNotification(
            $type,
            (int) $submission->getKey(),
            $status,
        ));
    }
}