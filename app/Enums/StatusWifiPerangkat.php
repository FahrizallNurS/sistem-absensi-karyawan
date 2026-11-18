<?php

namespace App\Enums;

enum StatusWifiPerangkat: string
{
    case Online = 'online';
    case Offline = 'offline';
    case Kosong = 'kosong';

    // Nama ikon di <x-ui.icon>. Beda bentuk, bukan hanya beda warna.
    public function icon(): string
    {
        return match ($this) {
            self::Online => 'wifi',
            self::Offline, self::Kosong => 'wifi-off',
        };
    }
}