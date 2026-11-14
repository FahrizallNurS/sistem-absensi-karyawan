<?php

namespace App\Actions\Wifi;

use App\Models\KonfigurasiWifi;

final class SaveWifiConfig
{
    /**
     * Simpan (atau timpa) konfigurasi WiFi satu-satunya milik mesin.
     * Idempoten: mengirim data yang sama berulang kali menghasilkan keadaan yang sama.
     */
    public function handle(string $ssid, ?string $password): KonfigurasiWifi
    {
        // 'id' tidak ada di #[Fillable]; unguarded hanya dipakai untuk kunci baris tunggal ini.
        return KonfigurasiWifi::unguarded(
            fn (): KonfigurasiWifi => KonfigurasiWifi::updateOrCreate(
                ['id' => KonfigurasiWifi::SINGLETON_ID],
                [
                    'ssid' => $ssid,
                    // Jaringan terbuka disimpan sebagai null, bukan string kosong terenkripsi.
                    'password_terenkripsi' => $password === '' ? null : $password,
                ],
            )
        );
    }
}