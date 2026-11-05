<?php

namespace Tests\Feature\Admin\Presensi;

use App\Enums\JenisPresensi;
use App\Enums\SumberPresensi;
use App\Livewire\Admin\Presensi\Index;
use App\Models\Karyawan;
use App\Models\LogPresensi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

final class AttendanceMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-04 12:00:00', 'Asia/Jakarta')
        );

        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_monitoring_shows_database_attendance_for_selected_date(): void
    {
        $employee = $this->employee('Ajii Pratama');

        $this->log($employee, '2026-11-04 07:51:00', JenisPresensi::Masuk);
        $this->log($employee, '2026-11-04 16:06:00', JenisPresensi::Keluar);

        Livewire::test(Index::class)
            ->assertSet('date', '2026-11-04')
            ->assertSee('Ajii Pratama')
            ->assertSee('07:51')
            ->assertSee('16:06')
            ->assertSee('Lengkap');
    }

    public function test_daily_filter_shows_only_logs_for_selected_date(): void
    {
        $employee = $this->employee('Ajii Pratama');

        $this->log($employee, '2026-11-03 08:10:00', JenisPresensi::Masuk);
        $this->log($employee, '2026-11-03 16:20:00', JenisPresensi::Keluar);
        $this->log($employee, '2026-11-04 07:51:00', JenisPresensi::Masuk);

        Livewire::test(Index::class)
            ->assertSee('07:51')
            ->assertDontSee('08:10')
            ->set('date', '2026-11-03')
            ->assertSee('08:10')
            ->assertSee('16:20')
            ->assertDontSee('07:51');
    }

    public function test_employee_without_log_is_marked_as_unrecorded(): void
    {
        $this->employee('Belum Presensi');

        Livewire::test(Index::class)
            ->assertSee('Belum Presensi')
            ->assertSee('Belum Tercatat');
    }

    public function test_inactive_employee_is_not_shown(): void
    {
        $this->employee('Karyawan Aktif');
        $this->employee('Karyawan Nonaktif', active: false);

        Livewire::test(Index::class)
            ->assertSee('Karyawan Aktif')
            ->assertDontSee('Karyawan Nonaktif');
    }

    private function employee(string $name, bool $active = true): Karyawan
    {
        $user = User::factory()->create([
            'nama' => $name,
            'role' => 'karyawan',
            'is_active' => $active,
        ]);

        return Karyawan::create([
            'users_id' => $user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Staff',
            'pas_foto_path' => 'photos/pas-foto.jpg',
            'ktp_path' => 'photos/ktp.jpg',
            'kk_path' => 'photos/kk.jpg',
        ]);
    }

    private function log(Karyawan $employee, string $at, JenisPresensi $jenis): void
    {
        LogPresensi::create([
            'uuid_presensi' => Str::uuid()->toString(),
            'karyawan_id' => $employee->id,
            'jenis_presensi' => $jenis,
            'sumber_presensi' => SumberPresensi::MobileGps,
            'waktu_presensi' => CarbonImmutable::parse($at, 'Asia/Jakarta'),
        ]);
    }
}
