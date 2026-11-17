<?php

namespace App\Console\Commands;

use App\Actions\Attendance\FinalizeAttendanceDay;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

final class FinalizeAttendance extends Command
{
    protected $signature = 'attendance:finalize
                            {--days=3 : Jumlah hari ke belakang yang ditutup, dimulai dari kemarin}
                            {--from= : Tanggal awal (Y-m-d) untuk mengisi data lama sampai kemarin, menggantikan --days}';

    protected $description = 'Tutup rekap presensi hari yang sudah lewat: Tanpa Absensi dan tap pulang yang terlewat';

    public function handle(FinalizeAttendanceDay $finalize): int
    {
        $timezone = config('attendance.mobile.timezone');
        $yesterday = CarbonImmutable::now($timezone)->startOfDay()->subDay();
        $start = $this->startDate($yesterday, $timezone);

        if ($start === null) {
            return self::FAILURE;
        }

        // Dari yang terlama supaya urutannya kronologis.
        for ($date = $start; $date->lte($yesterday); $date = $date->addDay()) {
            $this->info("{$date->toDateString()}: {$finalize->handle($date)} karyawan diproses");
        }

        return self::SUCCESS;
    }

    private function startDate(CarbonImmutable $yesterday, string $timezone): ?CarbonImmutable
    {
        $from = $this->option('from');

        if ($from === null) {
            return $yesterday->subDays(max(1, (int) $this->option('days')) - 1);
        }

        try {
            $start = CarbonImmutable::createFromFormat('!Y-m-d', (string) $from, $timezone);
        } catch (Throwable) {
            $start = false;
        }

        // Pembandingan ulang menolak tanggal yang "meluber", misalnya 2026-02-31.
        if ($start === false || $start->toDateString() !== $from) {
            $this->error('Format --from tidak valid. Gunakan Y-m-d, contoh: 2026-11-01.');

            return null;
        }

        if ($start->gt($yesterday)) {
            $this->error('--from harus kemarin atau lebih lama, karena hari ini belum berakhir.');

            return null;
        }

        return $start;
    }
}