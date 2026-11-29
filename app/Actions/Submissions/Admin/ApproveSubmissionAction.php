<?php

namespace App\Actions\Submissions\Admin;

use App\Actions\Attendance\RebuildDailyRecap;
use App\Actions\Notifications\NotifySubmissionDecided;
use App\Actions\Submissions\Admin\Concerns\LocksPendingSubmission;
use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\User;
use App\Support\Submissions\SubmissionAttachmentStorage;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

final class ApproveSubmissionAction
{
    use LocksPendingSubmission;

    public function __construct(
        private readonly RebuildDailyRecap $rebuildRecap,
        private readonly SubmissionAttachmentStorage $storage,
        private readonly NotifySubmissionDecided $notifier, // BARU
    ) {}

    public function execute(
            JenisPengajuan $type,
            int $submissionId,
            User $actor,
            ?UploadedFile $transferProof = null,
            ?string $note = null,
        ): void {
        if ($type === JenisPengajuan::Reimbursement && $transferProof === null) {
            throw new InvalidArgumentException(
                'Bukti transfer wajib diunggah untuk reimbursement.'
            );
        }

        $storedPath = null;

        try {
           DB::transaction(function () use (
                $type,
                $submissionId,
                $actor,
                $transferProof,
                $note,
                &$storedPath,
            ): void {
                $submission = $this->lockPending($type, $submissionId, $actor);

                $attributes = [
                    'status' => StatusPengajuan::Disetujui->value,
                    'diproses_pada' => now(),
                ];

                if ($type === JenisPengajuan::Reimbursement) {
                    $storedPath = $this->storage->store($transferProof, $type);

                    $attributes += [
                        'bukti_transfer_path' => $storedPath,
                        'catatan_admin' => filled($note) ? trim($note) : null,
                    ];
                }

                $submission->update($attributes);

                if ($type === JenisPengajuan::Izin || $type === JenisPengajuan::Cuti) {
                    $this->rebuildRecapForDateRange(
                        $submission->karyawan_id,
                        $submission->tanggal_mulai,
                        $submission->tanggal_selesai,
                    );
                }

                if ($type === JenisPengajuan::Lembur) {
                    $this->rebuildRecapForDateRange(
                        $submission->karyawan_id,
                        $submission->tanggal_lembur,
                        $submission->tanggal_lembur,
                    );
                }

                // BARU: dijadwalkan ke queue setelah transaksi ini commit.
                $this->notifier->handle($type, $submission);
            });
        } catch (Throwable $exception) {
            // Transaksi di-rollback, jangan tinggalkan file yatim.
            $this->storage->delete($storedPath);

            throw $exception;
        }
    }

    private function rebuildRecapForDateRange(
        int $karyawanId,
        mixed $startDate,
        mixed $endDate,
    ): void {
        $start = CarbonImmutable::parse($startDate);
        $end = CarbonImmutable::parse($endDate);

        $current = $start;
        while ($current->lte($end)) {
            if (! $current->isSunday()) {
                $this->rebuildRecap->handle($karyawanId, $current);
            }
            $current = $current->addDay();
        }
    }
}
