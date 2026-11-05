<?php

namespace Tests\Feature\Admin\Presensi;

use App\Livewire\Admin\Presensi\History;
use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Models\RekapPresensi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class AttendanceHistoryTest extends TestCase
{
    use RefreshDatabase;

    private Karyawan $employee;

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

        $user = User::factory()->create([
            'nama' => 'Ajii Pratama',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $this->employee = Karyawan::create([
            'users_id' => $user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Staff',
            'pas_foto_path' => 'photos/pas-foto.jpg',
            'ktp_path' => 'photos/ktp.jpg',
            'kk_path' => 'photos/kk.jpg',
        ]);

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

    public function test_history_shows_database_records_for_current_month(): void
    {
        $this->recap('2026-11-02', null, null, 'Cuti');
        $this->recap('2026-11-03', null, null, 'Izin');
        $this->recap('2026-11-04', '07:51', '16:06', 'Hadir');

        Livewire::test(History::class, ['employee' => $this->employee->id])
            ->assertSet('month', '2026-11')
            ->assertSee('Ajii Pratama')
            ->assertSee('EMP-'.str_pad((string) $this->employee->id, 4, '0', STR_PAD_LEFT))
            ->assertSee('04 Nov 2026')
            ->assertSee('07:51')
            ->assertSee('16:06')
            ->assertSee('Lengkap')
            ->assertSee('03 Nov 2026')
            ->assertSee('Izin')
            ->assertSee('02 Nov 2026')
            ->assertSee('Cuti');
    }

    public function test_history_month_filter_shows_only_selected_month(): void
    {
        $this->recap('2026-10-30', '08:15', null, 'Hadir');
        $this->recap('2026-11-04', '07:51', '16:06', 'Hadir');

        Livewire::test(History::class, ['employee' => $this->employee->id])
            ->assertSee('04 Nov 2026')
            ->assertDontSee('30 Okt 2026')
            ->set('month', '2026-10')
            ->assertSet('month', '2026-10')
            ->assertSee('30 Okt 2026')
            ->assertSee('Belum Keluar')
            ->assertDontSee('04 Nov 2026');
    }

    public function test_history_rejects_unknown_employee(): void
    {
        $this->get(route('admin.presensi.history', ['employee' => 99999]))
            ->assertNotFound();
    }

    private function recap(
        string $date,
        ?string $checkIn,
        ?string $checkOut,
        string $status,
    ): void {
        RekapPresensi::create([
            'jadwal_kerja_id' => $this->schedule->id,
            'karyawan_id' => $this->employee->id,
            'tanggal_presensi' => $date,
            'waktu_masuk' => $checkIn === null ? null : $date.' '.$checkIn.':00',
            'waktu_keluar' => $checkOut === null ? null : $date.' '.$checkOut.':00',
            'status_kehadiran' => $status,
            'menit_terlambat' => null,
            'catatan' => null,
        ]);
    }
}
