<?php

namespace App\Actions\Submissions\Mobile;

use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;

final readonly class SubmissionStoreResult
{
    public function __construct(
        public PengajuanCuti|PengajuanIzin|PengajuanLembur|PengajuanReimbursement $submission,
        public bool $duplikat,
    ) {}
}
