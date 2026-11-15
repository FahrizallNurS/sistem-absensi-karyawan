<?php

namespace App\Actions\Notifications;

use App\Models\TokenPerangkat;
use App\Models\User;

final class RegisterDeviceToken
{
    /**
     * Token dipindahkan ke user yang sedang login. Bila HP dipakai bergantian,
     * akun sebelumnya tidak lagi menerima notifikasi di perangkat itu.
     */
    public function handle(User $user, string $token, string $platform, ?string $deviceName): void
    {
        TokenPerangkat::query()->updateOrCreate(
            ['token' => $token],
            [
                'users_id' => $user->id,
                'platform' => $platform,
                'nama_perangkat' => $deviceName,
                'terakhir_dipakai' => now(),
            ],
        );
    }
}