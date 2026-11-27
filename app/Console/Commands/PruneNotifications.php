<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PruneNotifications extends Command
{
    private const RETENTION_DAYS = 90;

    protected $signature = 'notifications:prune';

    protected $description = 'Hapus notifikasi yang sudah dibaca dan berumur lebih dari 90 hari';

    public function handle(): int
    {
        $deleted = DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('created_at', '<', now()->subDays(self::RETENTION_DAYS))
            ->delete();

        $this->info("{$deleted} notifikasi lama yang sudah dibaca berhasil dibersihkan.");

        return self::SUCCESS;
    }
}
