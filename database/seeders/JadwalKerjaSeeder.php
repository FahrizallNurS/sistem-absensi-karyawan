<?php

namespace Database\Seeders;

use App\Models\JadwalKerja;
use Illuminate\Database\Seeder;

class JadwalKerjaSeeder extends Seeder
{
    public function run(): void
    {
        JadwalKerja::updateOrCreate(
            ['nama_jadwal' => 'Jadwal Reguler'],
            [
                'jam_masuk' => '08:00:00',
                'jam_pulang' => '16:00:00',
                'toleransi_terlambat' => 10,
                'is_default' => true,
                'is_active' => true,
            ]
        );
    }
}