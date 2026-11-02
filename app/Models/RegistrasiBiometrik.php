<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'slot_fingerprint',
    'status',
    'didaftarkan_pada',
])]
class RegistrasiBiometrik extends Model
{
    protected $table = 'registrasi_biometrik';

    protected function casts(): array
    {
        return [
            'didaftarkan_pada' => 'datetime',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}
