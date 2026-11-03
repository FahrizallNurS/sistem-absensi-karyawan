<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ChangeMobilePassword
{
    /**
     * Ganti password, lalu hapus token semua perangkat lain.
     * Keduanya satu paket: kalau salah satu gagal, dua-duanya dibatalkan.
     *
     * @param  int|string  $keepTokenId  ID token perangkat ini (tetap hidup).
     */
    public function handle(User $user, string $newPassword, int|string $keepTokenId): void
    {
        DB::transaction(function () use ($user, $newPassword, $keepTokenId): void {
            // Di-hash otomatis oleh casts() pada model User.
            $user->password = $newPassword;

            // Ikut membatalkan sesi "ingat saya" di panel web (bila ada).
            $user->setRememberToken(Str::random(60));

            $user->save();

            $user->tokens()->whereKeyNot($keepTokenId)->delete();
        });
    }
}