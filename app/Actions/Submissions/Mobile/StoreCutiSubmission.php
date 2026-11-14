<?php

namespace App\Actions\Submissions\Mobile;

use App\Enums\StatusPengajuan;
use App\Exceptions\Mobile\MobileSubmissionException;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class StoreCutiSubmission
{
    public function handle(User $user, array $data): SubmissionStoreResult
    {
        $employee = $user->karyawan
            ?? throw MobileSubmissionException::employeeNotFound();

        $uuid = (string) $data['uuid_pengajuan'];

        $existing = PengajuanCuti::query()
            ->where('uuid_pengajuan', $uuid)
            ->first();

        if ($existing !== null) {
            return $this->resultForExisting($existing, $employee->id);
        }

        $this->assertNoOverlap(
            $employee->id,
            $data['tanggal_mulai'],
            $data['tanggal_selesai'],
        );

        try {
            $submission = DB::transaction(
                fn (): PengajuanCuti => PengajuanCuti::create([
                    'uuid_pengajuan' => $uuid,
                    'karyawan_id' => $employee->id,
                    'jenis_cuti' => $data['jenis_cuti'],
                    'tanggal_mulai' => $data['tanggal_mulai'],
                    'tanggal_selesai' => $data['tanggal_selesai'],
                    'keterangan' => $data['keterangan'],
                    'status' => StatusPengajuan::Pending->value,
                ])
            );
        } catch (UniqueConstraintViolationException $exception) {
            $existing = PengajuanCuti::query()
                ->where('uuid_pengajuan', $uuid)
                ->first();

            if ($existing === null) {
                throw $exception;
            }

            return $this->resultForExisting($existing, $employee->id);
        }

        return new SubmissionStoreResult($submission, false);
    }

    private function assertNoOverlap(
        int $employeeId,
        string $startDate,
        string $endDate,
    ): void {
        $statuses = config('submission.overlap_statuses');

        $izin = PengajuanIzin::query()
            ->where('karyawan_id', $employeeId)
            ->whereIn('status', $statuses)
            ->whereDate('tanggal_mulai', '<=', $endDate)
            ->whereDate('tanggal_selesai', '>=', $startDate)
            ->first(['tanggal_mulai', 'tanggal_selesai']);

        if ($izin !== null) {
            throw $this->overlapException('izin', $izin);
        }

        $cuti = PengajuanCuti::query()
            ->where('karyawan_id', $employeeId)
            ->whereIn('status', $statuses)
            ->whereDate('tanggal_mulai', '<=', $endDate)
            ->whereDate('tanggal_selesai', '>=', $startDate)
            ->first(['tanggal_mulai', 'tanggal_selesai']);

        if ($cuti !== null) {
            throw $this->overlapException('cuti', $cuti);
        }
    }

    private function overlapException(
        string $type,
        PengajuanCuti|PengajuanIzin $submission,
    ): MobileSubmissionException {
        return MobileSubmissionException::overlap([
            'jenis_pengajuan' => $type,
            'tanggal_mulai' => $this->date($submission->tanggal_mulai),
            'tanggal_selesai' => $this->date($submission->tanggal_selesai),
        ]);
    }

    private function date(CarbonInterface|string|null $value): ?string
    {
        return $value === null
            ? null
            : CarbonImmutable::parse($value)->toDateString();
    }

    private function resultForExisting(
        PengajuanCuti $submission,
        int $employeeId,
    ): SubmissionStoreResult {
        if ($submission->karyawan_id !== $employeeId) {
            throw MobileSubmissionException::uuidConflict();
        }

        return new SubmissionStoreResult($submission, true);
    }
}
