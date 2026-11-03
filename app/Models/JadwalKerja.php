<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nama_jadwal',
    'jam_masuk',
    'jam_pulang',
    'toleransi_terlambat',
    'is_default',
    'is_active',
])]
class JadwalKerja extends Model
{
    protected $table = 'jadwal_kerja';

    // Sesuai skema: tabel ini tidak punya created_at / updated_at.
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'toleransi_terlambat' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function jadwalKaryawan(): HasMany
    {
        return $this->hasMany(JadwalKaryawan::class, 'jadwal_kerja_id');
    }

    public function rekapPresensi(): HasMany
    {
        return $this->hasMany(RekapPresensi::class, 'jadwal_kerja_id');
    }
}