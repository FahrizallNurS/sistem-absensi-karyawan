<?php

namespace App\Enums;

enum StatusPengajuan: string
{
    case Pending = 'Pending';
    case Disetujui = 'Disetujui';
    case Ditolak = 'Ditolak';

    public function key(): string
    {
        return match ($this) {
            self::Pending => 'menunggu',
            self::Disetujui => 'disetujui',
            self::Ditolak => 'ditolak',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
        };
    }

    public static function fromKey(?string $key): ?self
    {
        return match (mb_strtolower(trim((string) $key))) {
            'menunggu' => self::Pending,
            'disetujui' => self::Disetujui,
            'ditolak' => self::Ditolak,
            default => null,
        };
    }

    public static function fromDatabase(?string $status): ?self
    {
        return self::tryFrom(trim((string) $status));
    }
}
