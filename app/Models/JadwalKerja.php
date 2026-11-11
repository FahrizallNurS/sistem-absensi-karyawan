<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'induk_jadwal_id',
    'nama_jadwal',
    'jam_masuk',
    'jam_pulang',
    'toleransi_terlambat',
    'is_default',
    'is_active',
    'berlaku_mulai',
    'hari_kerja',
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
            'berlaku_mulai' => 'date',
            'hari_kerja' => 'array',
        ];
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_jadwal_id');
    }

    public function versi(): HasMany
    {
        return $this->hasMany(self::class, 'induk_jadwal_id');
    }

    public function scopeAktif(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function grupId(): int
    {
        return $this->induk_jadwal_id ?? $this->id;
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
