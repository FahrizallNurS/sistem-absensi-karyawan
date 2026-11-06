<?php

namespace App\Actions\Submissions\Mobile;

use App\Enums\StatusPengajuan;
use App\Exceptions\Mobile\MobileSubmissionException;
use App\Models\PengajuanLembur;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class StoreLemburSubmission
{
    public function handle(User $user, array $data): SubmissionStoreResult
    {
        $employee = $user->karyawan
            ?? throw MobileSubmissionException::employeeNotFound();

        $uuid = (string) $data['uuid_pengajuan'];

        $existing = PengajuanLembur::query()
            ->where('uuid_pengajuan', $uuid)
            ->first();

        if ($existing !== null) {
            return $this->resultForExisting($existing, $employee->id);
        }

        $this->assertNoOverlap(
            $employee->id,
            $data['tanggal_lembur'],
            $data['jam_mulai'],
            $data['jam_selesai'],
        );

        try {
            $submission = DB::transaction(
                fn (): PengajuanLembur => PengajuanLembur::create([
                    'uuid_pengajuan' => $uuid,
                    'karyawan_id' => $employee->id,
                    'tanggal_lembur' => $data['tanggal_lembur'],
                    'jam_mulai' => $data['jam_mulai'],
                    'jam_selesai' => $data['jam_selesai'],
                    'alasan_lembur' => $data['alasan_lembur'],
                    'status' => StatusPengajuan::Pending->value,
                ])
            );
        } catch (UniqueConstraintViolationException $exception) {
            $existing = PengajuanLembur::query()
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
        string $date,
        string $startTime,
        string $endTime,
    ): void {
        $timezone = config('attendance.mobile.timezone');

        $requestStart = $this->dateTime($date, $startTime, $timezone);
        $requestEnd = $this->dateTime($date, $endTime, $timezone);

        if ($requestEnd->lessThan($requestStart)) {
            $requestEnd = $requestEnd->addDay();
        }

        $day = CarbonImmutable::parse($date, $timezone);
        $statuses = config('submission.overlap_statuses');

        $lemburs = PengajuanLembur::query()
            ->where('karyawan_id', $employeeId)
            ->whereIn('status', $statuses)
            ->whereDate('tanggal_lembur', '>=', $day->subDay()->toDateString())
            ->whereDate('tanggal_lembur', '<=', $day->addDay()->toDateString())
            ->get(['tanggal_lembur', 'jam_mulai', 'jam_selesai']);

        foreach ($lemburs as $lembur) {
            $existingDate = $this->date($lembur->tanggal_lembur);

            $existingStart = $this->dateTime(
                $existingDate,
                (string) $lembur->jam_mulai,
                $timezone,
            );

            $existingEnd = $this->dateTime(
                $existingDate,
                (string) $lembur->jam_selesai,
                $timezone,
            );

            if ($existingEnd->lessThan($existingStart)) {
                $existingEnd = $existingEnd->addDay();
            }

            $overlaps = $requestStart->lessThan($existingEnd)
                && $existingStart->lessThan($requestEnd);

            if ($overlaps) {
                throw MobileSubmissionException::overlap([
                    'jenis_pengajuan' => 'lembur',
                    'tanggal_lembur' => $existingDate,
                    'jam_mulai' => $existingStart->format('H:i'),
                    'jam_selesai' => $existingEnd->format('H:i'),
                ]);
            }
        }
    }

    private function dateTime(
        string $date,
        string $time,
        string $timezone,
    ): CarbonImmutable {
        return CarbonImmutable::parse($date.' '.$time, $timezone);
    }

    private function date(CarbonInterface|string|null $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        return CarbonImmutable::parse((string) $value)->toDateString();
    }

    private function resultForExisting(
        PengajuanLembur $submission,
        int $employeeId,
    ): SubmissionStoreResult {
        if ($submission->karyawan_id !== $employeeId) {
            throw MobileSubmissionException::uuidConflict();
        }

        return new SubmissionStoreResult($submission, true);
    }
}
