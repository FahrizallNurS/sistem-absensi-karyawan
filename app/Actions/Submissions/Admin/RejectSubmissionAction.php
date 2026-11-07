<?php

namespace App\Actions\Submissions\Admin;

use App\Enums\JenisPengajuan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use Illuminate\Support\Facades\DB;

final class RejectSubmissionAction
{
    public function execute(
        JenisPengajuan $type,
        int $submissionId,
        string $reason,
    ): void {
        $submission = match ($type) {
            JenisPengajuan::Izin => PengajuanIzin::query()->findOrFail($submissionId),
            JenisPengajuan::Cuti => PengajuanCuti::query()->findOrFail($submissionId),
            JenisPengajuan::Lembur => PengajuanLembur::query()->findOrFail($submissionId),
            JenisPengajuan::Reimbursement => PengajuanReimbursement::query()->findOrFail($submissionId),
        };

        DB::transaction(function () use ($submission, $reason): void {
            $submission->update([
                'status' => 'Ditolak',
                'alasan_penolakan' => $reason,
                'diproses_pada' => now(),
            ]);
        });
    }
}
