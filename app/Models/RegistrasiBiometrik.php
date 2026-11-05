<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'karyawan_id',
    'slot_fingerprint',
    'status',
    'didaftarkan_pada',
])]
class RegistrasiBiometrik extends Model
{
    // Nilai kolom status. 'pending' = default migrasi; 'terdaftar' = pilihan kita
    // saat mesin mengonfirmasi enroll berhasil.
    public const STATUS_PENDING = 'pending';
    public const STATUS_TERDAFTAR = 'terdaftar';

    protected $table = 'registrasi_biometrik';

    protected function casts(): array
    {
        return [
            'slot_fingerprint' => 'integer',
            'didaftarkan_pada' => 'datetime',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function dataBiometrik(): HasOne
    {
        return $this->hasOne(DataBiometrik::class, 'registrasi_biometrik_id');
    }

    public function logPresensi(): HasMany
    {
        return $this->hasMany(LogPresensi::class, 'registrasi_biometrik_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isEnrolled(): bool
    {
        return $this->status === self::STATUS_TERDAFTAR;
    }
    
}