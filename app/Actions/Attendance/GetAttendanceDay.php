<?php

namespace App\Actions\Attendance;

use App\Enums\JenisPresensi;
use App\Models\Karyawan;
use App\Models\LogPresensi;
use App\Models\LokasiKantor;
use App\Models\RekapPresensi;
use App\Support\Attendance\AttendanceDay;
use App\Support\Attendance\DailyPunches;
use App\Support\Attendance\ScheduleResolver;
use App\Support\Attendance\WorkdayGate;
use Carbon\CarbonImmutable;

final class GetAttendanceDay
{
    public function __construct(
        private readonly ScheduleResolver $schedules,
        private readonly DailyPunches $punches,
        private readonly WorkdayGate $workdays,
    ) {}

    public function handle(Karyawan $karyawan, CarbonImmutable $at): AttendanceDay
    {
        $karyawan->loadMissing('user');

        $logs = LogPresensi::query()
            ->where('karyawan_id', $karyawan->id)
            ->whereBetween('waktu_presensi', [
                $at->copy()->startOfDay(),
                $at->copy()->endOfDay(),
            ])
            ->orderBy('waktu_presensi')
            ->orderBy('id')
            ->get();

        $schedule = $this->schedules->forDate($karyawan->id, $at);

        // Yang dihitung selalu tap pertama per jenis, sama seperti RebuildDailyRecap.
        return new AttendanceDay(
            date: $at,
            karyawan: $karyawan,
            schedule: $schedule,
            office: LokasiKantor::query()->active()->orderBy('id')->first(),
            checkIn: $logs->first(
                fn (LogPresensi $log): bool => $log->jenis_presensi === JenisPresensi::Masuk
            ),
            checkOut: $logs->first(
                fn (LogPresensi $log): bool => $log->jenis_presensi === JenisPresensi::Keluar
            ),
            recap: RekapPresensi::query()
                ->where('karyawan_id', $karyawan->id)
                ->whereDate('tanggal_presensi', $at->toDateString())
                ->first(),
            expectedPunch: $this->punches->expectedType($schedule, $karyawan->id, $at),
            canPunch: $this->workdays->allows($schedule, $karyawan->id, $at),
        );
    }
}