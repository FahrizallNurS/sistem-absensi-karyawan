<?php

namespace App\Notifications\Mobile;

use App\Enums\JenisPresensi;
use App\Enums\SumberPresensi;
use App\Support\Attendance\AttendanceSource;
use Carbon\CarbonInterface;

final class AttendanceRecordedNotification extends MobileNotification
{
    public function __construct(
        private readonly JenisPresensi $jenis,
        private readonly CarbonInterface $waktu,
        private readonly int $menitTerlambat = 0,
        private readonly ?SumberPresensi $sumber = null,
    ) {}

    protected function title(): string
    {
        return 'Presensi '.mb_strtolower($this->jenis->value).' berhasil';
    }

    protected function body(): string
    {
        $via = match ($this->sumber) {
            SumberPresensi::MobileGps => ' melalui Mobile GPS',
            SumberPresensi::IotFingerprint => ' melalui Mesin IoT Fingerprint',
            SumberPresensi::Website => ' melalui Website',
            default => '',
        };

        $body = "Tercatat pukul {$this->waktu->format('H:i')}{$via}.";

        return $this->menitTerlambat > 0
            ? "{$body} Terlambat {$this->menitTerlambat} menit."
            : $body;
    }

    protected function data(): array
    {
        $data = [
            'kategori' => 'presensi',
            'tipe' => 'presensi.'.mb_strtolower($this->jenis->value),
            'waktu' => $this->waktu->toIso8601String(),
        ];

        if ($this->sumber !== null) {
            $data['sumber'] = AttendanceSource::fromLog($this->sumber);
            $data['metode'] = match ($this->sumber) {
                SumberPresensi::IotFingerprint => 'fingerprint',
                SumberPresensi::MobileGps => 'mobile_gps',
                SumberPresensi::Website => 'website',
            };
        }

        return $data;
    }
}