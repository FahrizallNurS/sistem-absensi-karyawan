<?php

namespace App\Support\Attendance;

use App\Enums\JenisPresensi;
use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Models\LogPresensi;
use App\Models\LokasiKantor;
use App\Models\RekapPresensi;
use Carbon\CarbonImmutable;

final readonly class AttendanceDay
{
    public function __construct(
        public CarbonImmutable $date,
        public Karyawan $karyawan,
        public JadwalKerja $schedule,
        public ?LokasiKantor $office,
        public ?LogPresensi $checkIn,
        public ?LogPresensi $checkOut,
        public ?RekapPresensi $recap,
        public JenisPresensi $expectedPunch,
        public bool $canPunch,
    ) {}

    public function isWorkday(): bool
    {
        return $this->schedule->isWorkday($this->date);
    }

    public function hasCheckedIn(): bool
    {
        return $this->checkIn !== null;
    }

    public function hasCheckedOut(): bool
    {
        return $this->checkOut !== null;
    }

    public function isComplete(): bool
    {
        return $this->hasCheckedIn() && $this->hasCheckedOut();
    }

    public function nextAction(): ?JenisPresensi
    {
        if ($this->isComplete()) {
            return null;
        }

        return $this->expectedPunch;
    }
}