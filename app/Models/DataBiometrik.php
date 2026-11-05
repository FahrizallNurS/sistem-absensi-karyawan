<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registrasi_biometrik_id',
    'template_terenkripsi',
    'format_template',
    'model_sensor',
    'versi_firmware',
    'dicadangkan_pada',
])]
// Template tidak boleh ikut keluar saat model dijadikan JSON/array.
#[Hidden(['template_terenkripsi'])]
class DataBiometrik extends Model
{
    protected $table = 'data_biometrik';

    protected function casts(): array
    {
        return [
            // Isi dengan data asli (base64 dari mesin). Laravel yang mengenkripsi
            // saat disimpan (APP_KEY) dan mendekripsi saat dibaca.
            'template_terenkripsi' => 'encrypted',
            'dicadangkan_pada' => 'datetime',
        ];
    }

    public function registrasiBiometrik(): BelongsTo
    {
        return $this->belongsTo(RegistrasiBiometrik::class, 'registrasi_biometrik_id');
    }
}