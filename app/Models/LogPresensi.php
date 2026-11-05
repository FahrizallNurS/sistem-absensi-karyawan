<?php

namespace App\Models;

use App\Enums\JenisPresensi;
use App\Enums\SumberPresensi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uuid_presensi',
    'karyawan_id',
    'registrasi_biometrik_id',
    'lokasi_kantor_id',
    'latitude',
    'longitude',
    'akurasi_meter',
    'jarak_meter',
    'kantor_nama',
    'kantor_latitude',
    'kantor_longitude',
    'kantor_radius_meter',
    'jenis_presensi',
    'sumber_presensi',
    'waktu_presensi',
])]
class LogPresensi extends Model
{
    protected $table = 'log_presensi';

    // Log tidak diubah setelah dibuat: tidak ada kolom updated_at.
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'jenis_presensi' => JenisPresensi::class,
            'sumber_presensi' => SumberPresensi::class,
            'waktu_presensi' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'akurasi_meter' => 'float',
            'jarak_meter' => 'float',
            'kantor_latitude' => 'float',
            'kantor_longitude' => 'float',
            'kantor_radius_meter' => 'integer',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function registrasiBiometrik(): BelongsTo
    {
        return $this->belongsTo(RegistrasiBiometrik::class, 'registrasi_biometrik_id');
    }

    public function lokasiKantor(): BelongsTo
    {
        return $this->belongsTo(LokasiKantor::class, 'lokasi_kantor_id');
    }
}
