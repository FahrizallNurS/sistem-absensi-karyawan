<?php

namespace App\Actions\Attendance;

use App\Models\LokasiKantor;
use Carbon\CarbonImmutable;

final readonly class AttendanceLocationResult
{
    public function __construct(
        public bool $bisaPresensi,
        public string $kodeStatus,
        public string $pesan,
        public float $latitude,
        public float $longitude,
        public float $akurasiMeter,
        public float $jarakMeter,
        public int $radiusMeter,
        public int $maksimalAkurasiMeter,
        public bool $diDalamRadius,
        public bool $akurasiValid,
        public LokasiKantor $kantor,
        public CarbonImmutable $diperiksaPada,
    ) {}

    public function toArray(): array
    {
        return [
            'bisa_presensi' => $this->bisaPresensi,
            'kode_status' => $this->kodeStatus,
            'pesan' => $this->pesan,
            'diperiksa_pada' => $this->diperiksaPada->format('Y-m-d H:i:s'),
            'lokasi' => [
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'akurasi_meter' => $this->akurasiMeter,
            ],
            'kantor' => [
                'id' => $this->kantor->id,
                'nama' => $this->kantor->nama_kantor,
                'alamat' => $this->kantor->alamat,
                'latitude' => (float) $this->kantor->latitude,
                'longitude' => (float) $this->kantor->longitude,
                'radius_meter' => $this->radiusMeter,
            ],
            'jarak_meter' => $this->jarakMeter,
            'radius_meter' => $this->radiusMeter,
            'di_dalam_radius' => $this->diDalamRadius,
            'akurasi_valid' => $this->akurasiValid,
            'maksimal_akurasi_meter' => $this->maksimalAkurasiMeter,
        ];
    }
}
