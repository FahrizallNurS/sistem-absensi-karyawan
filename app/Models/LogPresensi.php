<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\JenisPresensi;
use App\Enums\SumberPresensi;

#[Fillable([
    'uuid_presensi',
    'karyawan_id',
    'registrasi_biometrik_id',
    'lokasi_kantor_id',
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