<?php

namespace App\Support\Profile;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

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

    /** URL privat yang bisa dipakai panel Owner untuk menayangkan foto akun lain. */
    public static function ownerUrl(User $user): ?string
    {
        $path = $user->profil_foto_path;

        if (! is_string($path) || $path === '') {
            return null;
        }

        $disk = match (true) {
            str_starts_with($path, 'user-profile-photos/'),
            str_starts_with($path, 'profile-photos/') => 'public',
            $user->role === 'owner' && str_starts_with($path, 'owner-profiles/'.$user->id.'/'),
            $user->role === 'admin' && str_starts_with($path, 'admins/'.$user->id.'/') => 'owner_documents',
            default => null,
        };

        if ($disk === null || ! Storage::disk($disk)->exists($path)) {
            return null;
        }

        return route('owner.user.photo', [
            'userId' => $user->getKey(),
            'v' => $user->updated_at?->timestamp,
        ]);
    }
}
