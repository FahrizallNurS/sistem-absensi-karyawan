<?php

namespace Tests\Feature\Admin\Presensi;

use App\Livewire\Admin\Presensi\Index;
use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Models\RekapPresensi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class AttendanceMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private JadwalKerja $schedule;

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

        $this->schedule = JadwalKerja::create([
            'induk_jadwal_id' => null,
            'nama_jadwal' => 'Jadwal Reguler',
            'jam_masuk' => '08:00',
            'jam_pulang' => '16:00',
            'toleransi_terlambat' => 10,
            'is_default' => true,
            'is_active' => true,
            'berlaku_mulai' => null,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_monitoring_shows_database_recap_for_selected_date(): void
    {
        $employee = $this->employee('Ajii Pratama');

        $this->recap($employee, '2026-11-04', '07:51', '16:06', 'Hadir');

        Livewire::test(Index::class)
            ->assertSet('date', '2026-11-04')
            ->assertSee('Ajii Pratama')
            ->assertSee('07:51')
            ->assertSee('16:06')
            ->assertSee('Lengkap');
    }

    public function test_daily_filter_shows_only_recap_for_selected_date(): void
    {
        $employee = $this->employee('Ajii Pratama');

        $this->recap($employee, '2026-11-03', '08:10', '16:20', 'Hadir');
        $this->recap($employee, '2026-11-04', '07:51', '16:06', 'Hadir');

        Livewire::test(Index::class)
            ->assertSee('07:51')
            ->assertDontSee('08:10')
            ->set('date', '2026-11-03')
            ->assertSee('08:10')
            ->assertSee('16:20')
            ->assertDontSee('07:51');
    }

    public function test_monitoring_shows_leave_status_from_recap(): void
    {
        $izinEmployee = $this->employee('Karyawan Izin');
        $cutiEmployee = $this->employee('Karyawan Cuti');

        $this->recap($izinEmployee, '2026-11-04', null, null, 'Izin');
        $this->recap($cutiEmployee, '2026-11-04', null, null, 'Cuti');

        Livewire::test(Index::class)
            ->assertSee('Karyawan Izin')
            ->assertSee('Izin')
            ->assertSee('Karyawan Cuti')
            ->assertSee('Cuti');
    }

    public function test_employee_without_recap_is_marked_as_unrecorded(): void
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

    public function test_history_link_carries_the_selected_monitoring_date(): void
    {
        $employee = $this->employee('Ajii Pratama');

        $this->recap($employee, '2026-11-04', '07:51', '16:06', 'Hadir');

        Livewire::withQueryParams(['date' => '2026-11-04'])
            ->test(Index::class)
            ->assertSet('date', '2026-11-04')
            ->assertSeeHtml('date=2026-11-04');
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

    private function recap(
        Karyawan $employee,
        string $date,
        ?string $checkIn,
        ?string $checkOut,
        string $status,
    ): void {
        RekapPresensi::create([
            'jadwal_kerja_id' => $this->schedule->id,
            'karyawan_id' => $employee->id,
            'tanggal_presensi' => $date,
            'waktu_masuk' => $checkIn === null ? null : $date.' '.$checkIn.':00',
            'waktu_keluar' => $checkOut === null ? null : $date.' '.$checkOut.':00',
            'status_kehadiran' => $status,
            'menit_terlambat' => null,
            'catatan' => null,
        ]);
    }
}
