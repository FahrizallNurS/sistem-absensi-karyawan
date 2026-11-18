<?php

namespace Database\Seeders;

use App\Models\User;

class AdminUserSeeder extends PanelUserSeeder
{
    protected function role(): string
    {
        return User::ROLE_ADMIN;
    }

    protected function defaultName(): string
    {
        return 'Administrator';
    }
}