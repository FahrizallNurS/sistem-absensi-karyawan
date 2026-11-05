<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Tidak membuat akun dummy pada database aplikasi.
        // Admin dibuat secara eksplisit melalui AdminUserSeeder.
        $this->call(JadwalKerjaSeeder::class);
    }
}
