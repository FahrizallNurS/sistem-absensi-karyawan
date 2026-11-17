<?php

namespace App\Livewire\Admin\Perangkat;

use App\Enums\StatusWifiPerangkat;
use App\Models\KonfigurasiWifi;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class WifiStatus extends Component
{
    // Hanya kolom yang dibutuhkan: password terenkripsi tidak ikut dimuat.
    #[Computed]
    public function config(): ?KonfigurasiWifi
    {
        return KonfigurasiWifi::query()
            ->select(['id', 'ssid', 'updated_at'])
            ->find(KonfigurasiWifi::SINGLETON_ID);
    }

    #[Computed]
    public function status(): StatusWifiPerangkat
    {
        $config = $this->config;

        if ($config === null) {
            return StatusWifiPerangkat::Kosong;
        }

        return $config->isOnline()
            ? StatusWifiPerangkat::Online
            : StatusWifiPerangkat::Offline;
    }

    #[Computed]
    public function judul(): string
    {
        return match ($this->status) {
            StatusWifiPerangkat::Online => $this->config->ssid,
            StatusWifiPerangkat::Offline => 'Perangkat terputus',
            StatusWifiPerangkat::Kosong => 'Menunggu data perangkat',
        };
    }

    #[Computed]
    public function keterangan(): string
    {
        return match ($this->status) {
            StatusWifiPerangkat::Online => 'Terhubung',
            StatusWifiPerangkat::Offline => 'Terakhir terlihat '
                . $this->config->updated_at->locale('id')->diffForHumans(),
            StatusWifiPerangkat::Kosong => 'WiFi belum dilaporkan',
        };
    }

    public function render(): View
    {
        return view('livewire.admin.perangkat.wifi-status');
    }
}