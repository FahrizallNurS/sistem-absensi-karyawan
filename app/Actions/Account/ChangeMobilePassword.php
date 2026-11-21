<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ChangeMobilePassword
{
    public function handle(User $user, string $newPassword, int|string $keepTokenId): void
    {
        DB::transaction(function () use ($user, $newPassword, $keepTokenId): void {
            $user->password = $newPassword;

            $user->setRememberToken(Str::random(60));

            $user->save();

            $user->tokens()->whereKeyNot($keepTokenId)->delete();
        });
    }
}