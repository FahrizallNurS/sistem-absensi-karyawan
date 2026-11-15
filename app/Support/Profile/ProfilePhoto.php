<?php

namespace App\Support\Profile;

final class ProfilePhoto
{
    /**
     * URL publik foto profil akun (disk "public").
     *
     * Hanya membaca users.profil_foto_path. Pasfoto adalah dokumen resmi
     * dan tidak pernah dipakai sebagai foto profil.
     */
    public static function url(?string $path): ?string
    {
        return filled($path)
            ? asset('storage/'.ltrim($path, '/'))
            : null;
    }
}