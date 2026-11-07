<?php

namespace App\Actions\Submissions\Admin;

use App\Actions\Attendance\RebuildDailyRecap;
use App\Enums\JenisPengajuan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ApproveSubmissionAction
{
    public function __construct(
        private readonly RebuildDailyRecap $rebuildRecap,
    ) {}

    public function execute(
        JenisPengajuan $type,
        int $submissionId,
    ): void {
        $submission = match ($type) {
            JenisPengajuan::Izin => PengajuanIzin::query()->findOrFail($submissionId),
            JenisPengajuan::Cuti => PengajuanCuti::query()->findOrFail($submissionId),
            JenisPengajuan::Lembur => PengajuanLembur::query()->findOrFail($submissionId),
            JenisPengajuan::Reimbursement => PengajuanReimbursement::query()->findOrFail($submissionId),
        };

        DB::transaction(function () use ($submission, $type): void {
            $submission->update([
                'status' => 'Disetujui',
                'diproses_pada' => now(),
            ]);

            if ($type === JenisPengajuan::Izin || $type === JenisPengajuan::Cuti) {
                $this->rebuildRecapForDateRange(
                    $submission->karyawan_id,
                    $submission->tanggal_mulai,
                    $submission->tanggal_selesai,
                );
            }
        });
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
            if (!$current->isSunday()) {
                $this->rebuildRecap->handle($karyawanId, $current);
            }
            $current = $current->addDay();
        }
    }
}
