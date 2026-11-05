<?php

namespace App\Actions\Attendance;

use App\Enums\JenisPresensi;
use Carbon\CarbonInterface;

final readonly class MobileAttendanceResult
{
    public function __construct(
        public string $uuid,
        public string $nama,
        public JenisPresensi $jenis,
        public CarbonInterface $waktu,
        public ?CarbonInterface $waktuMasuk,
        public int $menitTerlambat,
        public bool $duplikat,
        public ?float $jarakMeter,
        public ?string $kantorNama,
    ) {}

    public function message(): string
    {
        $label = $this->jenis === JenisPresensi::Masuk ? 'masuk' : 'keluar';

        if ($this->duplikat) {
            return "Presensi {$label} sudah tercatat sebelumnya pukul {$this->waktu->format('H:i')}.";
        }

        $message = "Presensi {$label} berhasil pukul {$this->waktu->format('H:i')}.";

        if ($this->jenis === JenisPresensi::Masuk && $this->menitTerlambat > 0) {
            return $message.' Terlambat '.$this->menitTerlambat.' menit.';
        }

        return $message;
    }

    public function toArray(): array
    {
        return [
            'uuid_presensi' => $this->uuid,
            'nama' => $this->nama,
            'jenis_presensi' => $this->jenis->value,
            'waktu_presensi' => $this->waktu->format('Y-m-d H:i:s'),
            'waktu_masuk' => $this->waktuMasuk?->format('Y-m-d H:i:s'),
            'menit_terlambat' => $this->menitTerlambat,
            'duplikat' => $this->duplikat,
            'lokasi' => $this->kantorNama === null
                ? null
                : [
                    'nama' => $this->kantorNama,
                    'jarak_meter' => $this->jarakMeter,
                ],
        ];
    }
}
