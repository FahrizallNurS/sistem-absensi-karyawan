<?php

namespace App\Console\Commands;

use App\Services\Employees\EmployeeRegistrationDraft;
use Illuminate\Console\Command;

final class PurgeExpiredEmployeeRegistrationDrafts extends Command
{
    protected $signature = 'employees:purge-expired-drafts';

    protected $description = 'Hapus draft pendaftaran karyawan yang ditinggalkan dan sudah kedaluwarsa';

    public function handle(): int
    {
        $purged = EmployeeRegistrationDraft::purgeExpired();

        $this->info("Draft kedaluwarsa dihapus: {$purged}");

        return self::SUCCESS;
    }
}
