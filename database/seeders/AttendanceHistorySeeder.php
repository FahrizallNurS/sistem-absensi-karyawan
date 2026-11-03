<?php

namespace Database\Seeders;

use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\RekapPresensi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AttendanceHistorySeeder extends Seeder
{
    public function run(): void
    {
        $karyawan = Karyawan::first();

        if (!$karyawan) {
            $user = User::factory()->create([
                'nama' => 'Karyawan Uji',
                'email' => 'karyawan@example.com',
                'role' => 'karyawan',
                'is_active' => true,
            ]);

            $karyawan = Karyawan::create([
                'users_id' => $user->id,
                'jk_karyawan' => 'L',
                'jabatan' => 'Staff IT',
            ]);
        }

        // Ambil jadwal kerja yang ada di database, atau buat dummy otomatis jika belum ada
        $jadwalKerja = JadwalKerja::first();
        if (!$jadwalKerja) {
            $jadwalKerjaId = DB::table('jadwal_kerja')->insertGetId([
                'nama_jadwal' => 'Jadwal Reguler',
                'jam_masuk' => '08:00:00',
                'jam_keluar' => '17:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $jadwalKerjaId = $jadwalKerja->id;
        }

        // 1. Presensi Hadir (Senin, 28 Sep 2026) - Belum pulang
        RekapPresensi::updateOrCreate([
            'karyawan_id' => $karyawan->id,
            'tanggal_presensi' => '2026-09-28',
        ], [
            'jadwal_kerja_id' => $jadwalKerjaId,
            'waktu_masuk' => '2026-09-28 08:00:00',
            'waktu_keluar' => null,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        // 2. Presensi Hadir + Lembur (Jumat, 25 Sep 2026)
        RekapPresensi::updateOrCreate([
            'karyawan_id' => $karyawan->id,
            'tanggal_presensi' => '2026-09-25',
        ], [
            'jadwal_kerja_id' => $jadwalKerjaId,
            'waktu_masuk' => '2026-09-25 07:52:00',
            'waktu_keluar' => '2026-09-25 17:05:00',
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        PengajuanLembur::updateOrCreate([
            'karyawan_id' => $karyawan->id,
            'tanggal_lembur' => '2026-09-25',
        ], [
            'jam_mulai' => '17:00:00',
            'jam_selesai' => '19:00:00',
            'alasan_lembur' => 'Project Mobile API',
            'status' => 'Disetujui',
        ]);

        // 3. Pengajuan Izin (Kamis, 24 Sep 2026)
        PengajuanIzin::updateOrCreate([
            'karyawan_id' => $karyawan->id,
            'tanggal_mulai' => '2026-09-24',
            'tanggal_selesai' => '2026-09-24',
        ], [
            'jenis_izin' => 'Sakit',
            'keterangan' => 'Demam ringan',
            'status' => 'Disetujui',
        ]);

        // 4. Pengajuan Cuti (Rabu, 23 Sep 2026)
        PengajuanCuti::updateOrCreate([
            'karyawan_id' => $karyawan->id,
            'tanggal_mulai' => '2026-09-23',
            'tanggal_selesai' => '2026-09-23',
        ], [
            'jenis_cuti' => 'Cuti Tahunan',
            'keterangan' => 'Urusan keluarga',
            'status' => 'Disetujui',
        ]);
    }
}