<?php

namespace App\Enums;

enum ChartPeriod: string
{
    case Today = 'today';
    case Week = 'week';
    case Month = 'month';

    public static function fromValue(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Today;
    }

    public function label(): string
    {
        return match ($this) {
            self::Today => 'Hari Ini',
            self::Week => '7 Hari Terakhir',
            self::Month => '30 Hari',
        };
    }

    /** Frasa periode untuk kalimat deskripsi, mis. "selama 7 hari terakhir". */
    public function phrase(): string
    {
        return match ($this) {
            self::Today => 'hari ini',
            self::Week => '7 hari terakhir',
            self::Month => '30 hari terakhir',
        };
    }

    /** Jumlah hari yang dicakup periode (termasuk hari ini). */
    public function days(): int
    {
        return match ($this) {
            self::Today => 1,
            self::Week => 7,
            self::Month => 30,
        };
    }

    /** Grafik "Hari Ini" menampilkan akumulasi per jam masuk, bukan rekap harian. */
    public function isCumulative(): bool
    {
        return $this === self::Today;
    }

    public function emptyMessage(): string
    {
        return $this === self::Today
            ? 'Belum ada data presensi untuk hari ini.'
            : 'Belum ada data presensi dalam '.$this->phrase().'.';
    }
}