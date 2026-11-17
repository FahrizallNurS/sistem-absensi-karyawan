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

    /**
     * Batas mesin dianggap offline: 2,5 kali interval laporan ESP32 (60 detik).
     * Jika interval di mesin diubah, sesuaikan angka ini.
     */
    public const OFFLINE_AFTER_SECONDS = 150;

    protected $table = 'konfigurasi_wifi';

    protected function casts(): array
    {
        return [
            // Laravel mengenkripsi saat disimpan (APP_KEY) dan mendekripsi saat dibaca.
            'password_terenkripsi' => 'encrypted',
        ];
    }

    /**
     * Mesin dianggap online selama laporan terakhirnya (updated_at)
     * belum melewati batas OFFLINE_AFTER_SECONDS.
     */
    public function isOnline(): bool
    {
        return $this->updated_at !== null
            && $this->updated_at->gt(now()->subSeconds(self::OFFLINE_AFTER_SECONDS));
    }
}