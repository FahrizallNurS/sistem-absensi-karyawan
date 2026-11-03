<?php

namespace App\Actions\Attendance;

use App\Enums\JenisPresensi;
use Carbon\CarbonInterface;

final readonly class AttendanceResult
{
    public function __construct(
        public string $nama,
        public JenisPresensi $jenis,
        public CarbonInterface $waktu,
        public ?CarbonInterface $waktuMasuk,
        public int $menitTerlambat,
        public bool $duplikat,
    ) {
    }

    /** Teks singkat untuk layar mesin. */
    public function message(): string
    {
        if ($this->jenis === JenisPresensi::Keluar) {
            return 'Presensi keluar pukul '.$this->waktu->format('H:i');
        }

        // Tap masuk berikutnya tidak mengubah apa pun: yang dihitung tap pertama.
        if ($this->waktuMasuk !== null && ! $this->waktuMasuk->equalTo($this->waktu)) {
            return 'Presensi masuk sudah tercatat pukul '.$this->waktuMasuk->format('H:i');
        }

        $message = 'Presensi masuk pukul '.$this->waktu->format('H:i');

        return $this->menitTerlambat > 0
            ? $message.', terlambat '.$this->menitTerlambat.' menit'
            : $message;
    }

    public function toArray(): array
    {
        return [
            'nama' => $this->nama,
            'jenis' => $this->jenis->value,
            'waktu' => $this->waktu->format('Y-m-d H:i:s'),
            'menit_terlambat' => $this->menitTerlambat,
            'duplikat' => $this->duplikat,
        ];
    }
}