<?php

namespace App\Actions\Wifi;

use App\Exceptions\Device\DeviceException;
use App\Models\KonfigurasiWifi;

final class GetWifiConfig
{
    public function handle(): KonfigurasiWifi
    {
        $config = KonfigurasiWifi::query()->find(KonfigurasiWifi::SINGLETON_ID);

        if ($config === null) {
            throw DeviceException::wifiNotConfigured();
        }

        return $config;
    }
}