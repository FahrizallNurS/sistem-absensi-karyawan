<?php

namespace App\Enums;

/**
 * Kelompok akun yang dituju sebuah jam kerja kustom.
 * Nilainya sengaja sama dengan users.role supaya bisa dipakai langsung sebagai filter peran.
 */
enum Peruntukan: string
{
    case Admin = 'admin';
    case Karyawan = 'karyawan';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Karyawan => 'Karyawan',
        };
    }
}