<?php

namespace App\Actions\Wifi;

use App\Models\KonfigurasiWifi;

final class SaveWifiConfig
{
    /**
     * Simpan (atau timpa) konfigurasi WiFi satu-satunya milik mesin.
     * Idempoten: mengirim data yang sama berulang kali menghasilkan keadaan yang sama.
     *
     * Endpoint ini juga dipanggil mesin secara berkala sebagai tanda "masih terhubung",
     * jadi updated_at selalu diperbarui meskipun datanya tidak berubah.
     */
    public function handle(string $ssid, ?string $password): KonfigurasiWifi
    {
        // 'id' tidak ada di #[Fillable]; unguarded hanya dipakai untuk kunci baris tunggal ini.
        $config = KonfigurasiWifi::unguarded(
            fn (): KonfigurasiWifi => KonfigurasiWifi::updateOrCreate(
                ['id' => KonfigurasiWifi::SINGLETON_ID],
                [
                    'ssid' => $ssid,
                    // Jaringan terbuka disimpan sebagai null, bukan string kosong terenkripsi.
                    'password_terenkripsi' => $password === '' ? null : $password,
                ],
            )
        );

        // Eloquent tidak menyentuh updated_at jika tidak ada atribut yang berubah.
        if (! $config->wasRecentlyCreated && ! $config->wasChanged()) {
            $config->touch();
        }

        return $config;
    }
}