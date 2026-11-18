<?php

namespace App\Console\Commands;

use App\Actions\Attendance\RebuildDailyRecap;
use App\Exceptions\Device\DeviceException;
use App\Models\RekapPresensi;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

final class AutoCheckoutAttendance extends Command
{
    protected $signature = 'attendance:auto-checkout';

    protected $description = 'Isi tap pulang yang terlewat setelah jeda dari jam pulang jadwal atau selesai lembur';

    public function handle(RebuildDailyRecap $recap): int
    {
        $timezone = config('attendance.mobile.timezone');
        $yesterday = CarbonImmutable::now($timezone)->startOfDay()->subDay();

        // Kemarin ikut disisir: jam acuan + jeda bisa melewati tengah malam.
        $rows = RekapPresensi::query()
            ->whereIn('status_kehadiran', ['Hadir', 'Libur'])
            ->whereNotNull('waktu_masuk')
            ->whereNull('waktu_keluar')
            ->whereDate('tanggal_presensi', '>=', $yesterday->toDateString())
            ->get();

        $filled = 0;

        foreach ($rows as $row) {
            try {
                $date = CarbonImmutable::createFromFormat(
                    '!Y-m-d',
                    $row->tanggal_presensi->toDateString(),
                    $timezone,
                );

                if ($recap->handle($row->karyawan_id, $date)?->keluar_otomatis) {
                    $filled++;
                }
            } catch (DeviceException $exception) {
                // Karyawan tanpa jadwal tidak boleh menggagalkan karyawan lain.
                report($exception);
            }
        }

        $this->info("{$filled} tap pulang diisi otomatis");

        return self::SUCCESS;
    }
}