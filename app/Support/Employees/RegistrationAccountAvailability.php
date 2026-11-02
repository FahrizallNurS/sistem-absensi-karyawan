<?php

namespace App\Support\Employees;

use App\Models\User;

final class RegistrationAccountAvailability
{
    public function emailTaken(string $email): bool
    {
        return User::query()->where('email', $email)->exists();
    }
}
