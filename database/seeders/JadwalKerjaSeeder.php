<?php

namespace Database\Seeders;

use App\Models\JadwalKerja;
use Illuminate\Database\Seeder;

class JadwalKerjaSeeder extends Seeder
{
    public function run(): void
    {
        JadwalKerja::firstOrCreate(
            ['is_default' => true],
            [
                'nama_jadwal' => 'Jadwal Reguler',
                'jam_masuk' => '08:00:00',
                'jam_pulang' => '16:00:00',
                'toleransi_terlambat' => 10,
                'is_active' => true,
            ]
        );
    }
}
