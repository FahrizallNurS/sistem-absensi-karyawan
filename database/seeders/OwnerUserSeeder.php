<?php

namespace Database\Seeders;

use App\Models\User;

class OwnerUserSeeder extends PanelUserSeeder
{
    protected function role(): string
    {
        return User::ROLE_OWNER;
    }

    protected function defaultName(): string
    {
        return 'Owner';
    }

    protected function accountLimit(): ?int
    {
        return User::MAX_OWNERS;
    }
}