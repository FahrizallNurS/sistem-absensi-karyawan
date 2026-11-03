<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nama_kantor',
    'alamat',
    'latitude',
    'longitude',
    'radius_meter',
    'is_active',
])]
class LokasiKantor extends Model
{
    protected $table = 'lokasi_kantor';

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'radius_meter' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function logPresensi(): HasMany
    {
        return $this->hasMany(LogPresensi::class, 'lokasi_kantor_id');
    }
}