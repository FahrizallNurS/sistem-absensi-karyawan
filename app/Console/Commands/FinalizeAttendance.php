<?php

namespace App\Console\Commands;

use App\Actions\Attendance\FinalizeAttendanceDay;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

final class FinalizeAttendance extends Command
{
    protected $signature = 'attendance:finalize
                            {--days=3 : Jumlah hari ke belakang yang ditutup, dimulai dari kemarin}';

    protected $description = 'Tutup rekap presensi hari yang sudah lewat: Tanpa Absensi dan tap pulang yang terlewat';

    public function handle(FinalizeAttendanceDay $finalize): int
    {
        $days = max(1, (int) $this->option('days'));
        $today = CarbonImmutable::now(config('attendance.mobile.timezone'))->startOfDay();

        // Dari yang terlama supaya urutannya kronologis.
        for ($offset = $days; $offset >= 1; $offset--) {
            $date = $today->subDays($offset);

            $this->info("{$date->toDateString()}: {$finalize->handle($date)} karyawan diproses");
        }

        return self::SUCCESS;
    }
}