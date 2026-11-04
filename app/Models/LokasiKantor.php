<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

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
    use SoftDeletes;

    public const int NAMA_MIN_LENGTH = 2;

    public const int NAMA_MAX_LENGTH = 100;

    public const int ALAMAT_MIN_LENGTH = 10;

    public const int ALAMAT_MAX_LENGTH = 255;

    public const int RADIUS_MIN = 10;

    public const int RADIUS_MAX = 5000;

    public const int RADIUS_DEFAULT = 100;

    public const float LATITUDE_MIN = -90;

    public const float LATITUDE_MAX = 90;

    public const float LONGITUDE_MIN = -180;

    public const float LONGITUDE_MAX = 180;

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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isDeletable(): bool
    {
        return ! $this->is_active;
    }

    public function activate(): void
    {
        DB::transaction(function (): void {
            // Serialisasi aktivasi agar tidak ada dua lokasi aktif.
            static::query()->lockForUpdate()->get(['id']);

            static::query()
                ->active()
                ->whereKeyNot($this->getKey())
                ->update(['is_active' => false]);

            $this->update(['is_active' => true]);
        });
    }
}
