<?php

namespace Tests\Unit\Support;

use App\Models\RekapPresensi;
use App\Support\Attendance\AttendanceRecordStatus;
use Carbon\CarbonImmutable;
use Tests\TestCase;

final class AttendanceRecordStatusTest extends TestCase
{
    public function test_status_is_resolved_from_recap_and_times(): void
    {
        $this->assertSame(
            AttendanceRecordStatus::UNRECORDED,
            AttendanceRecordStatus::resolve(null, false, false),
        );
        $this->assertSame(
            AttendanceRecordStatus::COMPLETE,
            AttendanceRecordStatus::resolve('Hadir', true, true),
        );
        $this->assertSame(
            AttendanceRecordStatus::MISSING_CHECKOUT,
            AttendanceRecordStatus::resolve('Hadir', true, false),
        );
        $this->assertSame(
            AttendanceRecordStatus::UNRECORDED,
            AttendanceRecordStatus::resolve('Hadir', false, false),
        );
        $this->assertSame(
            AttendanceRecordStatus::IZIN,
            AttendanceRecordStatus::resolve('Izin', false, false),
        );
        $this->assertSame(
            AttendanceRecordStatus::CUTI,
            AttendanceRecordStatus::resolve('Cuti', false, false),
        );
        $this->assertSame(
            AttendanceRecordStatus::ABSENT,
            AttendanceRecordStatus::resolve('Tidak-Hadir', false, false),
        );
    }

    public function test_status_is_resolved_from_recap_model(): void
    {
        $recap = new RekapPresensi([
            'status_kehadiran' => 'Hadir',
            'waktu_masuk' => CarbonImmutable::parse('2026-11-04 07:51:00'),
            'waktu_keluar' => CarbonImmutable::parse('2026-11-04 16:06:00'),
        ]);

        $this->assertSame(
            AttendanceRecordStatus::COMPLETE,
            AttendanceRecordStatus::fromRecap($recap),
        );
        $this->assertSame(
            AttendanceRecordStatus::UNRECORDED,
            AttendanceRecordStatus::fromRecap(null),
        );
    }

    public function test_status_rank_orders_attendance_before_leave_and_absence(): void
    {
        $this->assertSame(0, AttendanceRecordStatus::rank(AttendanceRecordStatus::COMPLETE));
        $this->assertSame(1, AttendanceRecordStatus::rank(AttendanceRecordStatus::MISSING_CHECKOUT));
        $this->assertSame(2, AttendanceRecordStatus::rank(AttendanceRecordStatus::IZIN));
        $this->assertSame(2, AttendanceRecordStatus::rank(AttendanceRecordStatus::CUTI));
        $this->assertSame(3, AttendanceRecordStatus::rank(AttendanceRecordStatus::ABSENT));
        $this->assertSame(4, AttendanceRecordStatus::rank(AttendanceRecordStatus::UNRECORDED));
    }
}
