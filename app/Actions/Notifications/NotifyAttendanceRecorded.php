<?php

namespace App\Actions\Notifications;

use App\Enums\JenisPresensi;
use App\Models\LogPresensi;
use App\Models\RekapPresensi;
use App\Notifications\Mobile\AttendanceRecordedNotification;
use App\Support\Attendance\DailyPunches;

final class NotifyAttendanceRecorded
{
    public function __construct(private readonly DailyPunches $punches) {}

    public function handle(LogPresensi $log, ?RekapPresensi $recap): void
    {
        // Tap berulang hanya jejak audit; yang diberitahukan cuma tap pertama.
        $first = $this->punches->firstOfType(
            $log->karyawan_id,
            $log->jenis_presensi,
            $log->waktu_presensi,
        );

        if ($first !== null && $first->isNot($log)) {
            return;
        }

        $log->loadMissing('karyawan.user');
        $user = $log->karyawan?->user;

        if ($user === null) {
            return;
        }

        $user->notify(new AttendanceRecordedNotification(
            $log->jenis_presensi,
            $log->waktu_presensi,
            $log->jenis_presensi === JenisPresensi::Masuk
                ? (int) ($recap?->menit_terlambat ?? 0)
                : 0,
            $log->sumber_presensi,
        ));
    }
}