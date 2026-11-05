<?php

namespace Tests\Feature\Seeders;

use App\Models\Karyawan;
use App\Models\LogPresensi;
use App\Models\LokasiKantor;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\RekapPresensi;
use App\Models\User;
use Database\Seeders\AttendanceHistoryEmp007SeptemberSeeder;
use Database\Seeders\JadwalKerjaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AttendanceHistoryEmp007SeptemberSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_september_history_for_emp_007_idempotently(): void
    {
        $user = User::factory()->create([
            'nama' => 'KakangKu',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        Karyawan::forceCreate([
            'id' => 7,
            'users_id' => $user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Staff',
            'pas_foto_path' => 'photos/pas-foto.jpg',
            'ktp_path' => 'photos/ktp.jpg',
            'kk_path' => 'photos/kk.jpg',
        ]);

        LokasiKantor::create([
            'nama_kantor' => 'Kantor Pusat',
            'alamat' => 'Jl. Uji No. 1',
            'latitude' => -7.7401705,
            'longitude' => 110.3678017,
            'radius_meter' => 100,
            'is_active' => true,
        ]);

        $this->seed(JadwalKerjaSeeder::class);
        $this->seed(AttendanceHistoryEmp007SeptemberSeeder::class);

        $this->assertSame(
            22,
            RekapPresensi::query()
                ->where('karyawan_id', 7)
                ->whereBetween('tanggal_presensi', ['2026-09-01', '2026-09-30'])
                ->count(),
        );
        $this->assertSame(39, LogPresensi::query()->count());
        $this->assertSame(1, PengajuanIzin::query()->count());
        $this->assertSame(1, PengajuanCuti::query()->count());

        $this->assertDatabaseHas('rekap_presensi', [
            'karyawan_id' => 7,
            'tanggal_presensi' => '2026-09-01',
            'status_kehadiran' => 'Hadir',
        ]);
        $this->assertDatabaseHas('rekap_presensi', [
            'karyawan_id' => 7,
            'tanggal_presensi' => '2026-09-28',
            'status_kehadiran' => 'Cuti',
        ]);
        $this->assertDatabaseHas('rekap_presensi', [
            'karyawan_id' => 7,
            'tanggal_presensi' => '2026-09-29',
            'status_kehadiran' => 'Izin',
        ]);
        $this->assertDatabaseMissing('rekap_presensi', [
            'karyawan_id' => 7,
            'tanggal_presensi' => '2026-09-05',
        ]);

        $missingCheckout = RekapPresensi::query()
            ->where('karyawan_id', 7)
            ->whereDate('tanggal_presensi', '2026-09-30')
            ->firstOrFail();

        $this->assertSame('Hadir', $missingCheckout->status_kehadiran);
        $this->assertNotNull($missingCheckout->waktu_masuk);
        $this->assertNull($missingCheckout->waktu_keluar);

        $this->seed(AttendanceHistoryEmp007SeptemberSeeder::class);

        $this->assertSame(39, LogPresensi::query()->count());
        $this->assertSame(22, RekapPresensi::query()->where('karyawan_id', 7)->count());
        $this->assertSame(1, PengajuanIzin::query()->count());
        $this->assertSame(1, PengajuanCuti::query()->count());
    }
}
