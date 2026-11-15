<?php

namespace App\Actions\Attendance;

use App\Exceptions\Device\DeviceException;
use App\Models\Karyawan;
use Carbon\CarbonImmutable;

final class FinalizeAttendanceDay
{
    public function __construct(
        private readonly RebuildDailyRecap $recap,
    ) {
    }

    /**
     * Menutup rekap semua karyawan aktif pada tanggal yang sudah berlalu:
     * hari kerja tanpa tap jadi Tanpa Absensi, tap pulang yang terlewat diisi
     * dari jam pulang jadwal. Aman dijalankan ulang.
     *
     * @return int Jumlah karyawan yang diproses.
     */
    public function handle(CarbonImmutable $date): int
    {
        $processed = 0;

        Karyawan::query()
            ->activeMatching()
            // Hari pendaftaran tidak dihitung, supaya karyawan baru tidak langsung tanpa absensi.
            ->whereDate('created_at', '<', $date->toDateString())
            ->each(function (Karyawan $employee) use ($date, &$processed): void {
                try {
                    $this->recap->handle($employee->id, $date);
                    $processed++;
                } catch (DeviceException $exception) {
                    // Karyawan tanpa jadwal tidak boleh menggagalkan karyawan lain.
                    report($exception);
                }
            });

        return $processed;
    }
}