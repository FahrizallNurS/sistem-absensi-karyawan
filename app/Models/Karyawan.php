<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'jk_karyawan',
    'jabatan',
    'pas_foto_path',
    'ktp_path',
    'kk_path',
])]
class Karyawan extends Model
{
    protected $table = 'karyawan';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id');
    }

    public function registrasiBiometrik(): HasOne
    {
        return $this->hasOne(
            RegistrasiBiometrik::class,
            'karyawan_id'
        );
    }
}
