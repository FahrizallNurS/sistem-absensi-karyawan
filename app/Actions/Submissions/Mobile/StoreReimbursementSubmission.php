<?php

namespace App\Actions\Submissions\Mobile;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Exceptions\Mobile\MobileSubmissionException;
use App\Models\PengajuanReimbursement;
use App\Models\User;
use App\Support\Submissions\SubmissionAttachmentStorage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

final class StoreReimbursementSubmission
{
    public function __construct(
        private readonly SubmissionAttachmentStorage $storage,
    ) {}

    public function handle(
        User $user,
        array $data,
        UploadedFile $lampiran,
    ): SubmissionStoreResult {
        $employee = $user->karyawan
            ?? throw MobileSubmissionException::employeeNotFound();

        $uuid = (string) $data['uuid_pengajuan'];

        $existing = PengajuanReimbursement::query()
            ->where('uuid_pengajuan', $uuid)
            ->first();

        if ($existing !== null) {
            return $this->resultForExisting($existing, $employee->id);
        }

        $path = $this->storage->store(
            $lampiran,
            JenisPengajuan::Reimbursement,
        );

        try {
            $submission = DB::transaction(
                fn (): PengajuanReimbursement => PengajuanReimbursement::create([
                    'uuid_pengajuan' => $uuid,
                    'karyawan_id' => $employee->id,
                    'tanggal_transaksi' => $data['tanggal_transaksi'],
                    'keperluan_pengeluaran' => $data['keperluan_pengeluaran'],
                    'file_lampiran_path' => $path,
                    'nominal' => number_format(
                        (float) $data['nominal'],
                        2,
                        '.',
                        '',
                    ),
                    'status' => StatusPengajuan::Pending->value,
                ])
            );
        } catch (UniqueConstraintViolationException $exception) {
            $this->storage->delete($path);

            $existing = PengajuanReimbursement::query()
                ->where('uuid_pengajuan', $uuid)
                ->first();

            if ($existing === null) {
                throw $exception;
            }

            return $this->resultForExisting($existing, $employee->id);
        } catch (Throwable $exception) {
            $this->storage->delete($path);

            throw $exception;
        }

        return new SubmissionStoreResult($submission, false);
    }

    private function resultForExisting(
        PengajuanReimbursement $submission,
        int $employeeId,
    ): SubmissionStoreResult {
        if ($submission->karyawan_id !== $employeeId) {
            throw MobileSubmissionException::uuidConflict();
        }

        return new SubmissionStoreResult($submission, true);
    }
}
