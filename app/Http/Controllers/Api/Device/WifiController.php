<?php

namespace App\Http\Controllers\Api\Device;

use App\Actions\Wifi\GetWifiConfig;
use App\Actions\Wifi\SaveWifiConfig;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Device\SaveWifiConfigRequest;
use App\Support\Device\DeviceResponse;
use Illuminate\Http\JsonResponse;

final class WifiController extends Controller
{
    /**
     * GET /api/v1/device/wifi
     * Mesin mengambil SSID dan password yang tersimpan.
     */
    public function show(GetWifiConfig $getWifiConfig): JsonResponse
    {
        $config = $getWifiConfig->handle();

        return DeviceResponse::success('Konfigurasi WiFi ditemukan.', [
            'ssid' => $config->ssid,
            // Jaringan terbuka dikirim sebagai string kosong supaya mudah di-parse ESP32.
            'password' => (string) $config->password_terenkripsi,
        ])
            // Respons berisi password: jangan pernah di-cache proxy atau klien.
            ->header('Cache-Control', 'no-store');
    }

    /**
     * PUT /api/v1/device/wifi
     * Mesin menyimpan SSID dan password setelah berhasil terhubung.
     * Password tidak pernah dikirim balik.
     */
    public function update(SaveWifiConfigRequest $request, SaveWifiConfig $saveWifiConfig): JsonResponse
    {
        $config = $saveWifiConfig->handle(
            ssid: $request->validated('ssid'),
            password: $request->validated('password'),
        );

        return DeviceResponse::success('Konfigurasi WiFi berhasil disimpan.', [
            'ssid' => $config->ssid,
        ]);
    }
}