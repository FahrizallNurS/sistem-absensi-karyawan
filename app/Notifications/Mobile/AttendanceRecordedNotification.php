<?php

namespace App\Notifications\Mobile;

use App\Enums\JenisPresensi;
use Carbon\CarbonInterface;

final class AttendanceRecordedNotification extends MobileNotification
{
    public function __construct(
        private readonly JenisPresensi $jenis,
        private readonly CarbonInterface $waktu,
        private readonly int $menitTerlambat = 0,
    ) {}

    protected function title(): string
    {
        return 'Presensi '.mb_strtolower($this->jenis->value).' berhasil';
    }

    protected function body(): string
    {
        $body = "Tercatat pukul {$this->waktu->format('H:i')}.";

        return $this->menitTerlambat > 0
            ? "{$body} Terlambat {$this->menitTerlambat} menit."
            : $body;
    }

    protected function data(): array
    {
        return [
            'kategori' => 'presensi',
            'tipe' => 'presensi.'.mb_strtolower($this->jenis->value),
            'waktu' => $this->waktu->toIso8601String(),
        ];
    }
}