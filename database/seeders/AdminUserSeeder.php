<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException(
                'AdminUserSeeder hanya boleh dijalankan di environment local.'
            );
        }

        $email = Str::lower(trim(
            (string) $this->command->ask('Email Admin')
        ));

        $password = $this->command->secret('Password Admin');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                'Format email Admin tidak valid.'
            );
        }

        if (! is_string($password) || strlen($password) < 8) {
            throw new InvalidArgumentException(
                'Password minimal 8 karakter.'
            );
        }

        $admin = User::firstOrNew([
            'email' => $email,
        ]);

        $admin->nama = 'Administrator';
        $admin->email = $email;
        $admin->password = $password;
        $admin->role = 'admin';
        $admin->is_active = true;

        $admin->save();

        $this->command->info('Akun Admin berhasil disimpan.');
    }
}
