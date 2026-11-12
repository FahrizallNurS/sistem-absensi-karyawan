<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'ssid',
    'password_terenkripsi',
])]
// Password tidak boleh ikut keluar saat model dijadikan JSON/array.
#[Hidden(['password_terenkripsi'])]
class KonfigurasiWifi extends Model
{
    /** Tabel ini sengaja hanya berisi satu baris. */
    public const SINGLETON_ID = 1;

    protected $table = 'konfigurasi_wifi';

    protected function casts(): array
    {
        return [
            // Laravel mengenkripsi saat disimpan (APP_KEY) dan mendekripsi saat dibaca.
            'password_terenkripsi' => 'encrypted',
        ];
    }
}