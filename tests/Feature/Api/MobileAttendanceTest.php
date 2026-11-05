<?php

namespace Tests\Feature\Api;

use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Models\LokasiKantor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class MobileAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private const OFFICE_LATITUDE = -7.7956;

    private const OFFICE_LONGITUDE = 110.3695;

    private User $user;

    private string $token;

    private LokasiKantor $office;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-04 07:55:00', 'Asia/Jakarta')
        );

        $this->user = User::factory()->create([
            'nama' => 'Budi Santoso',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        Karyawan::create([
            'users_id' => $this->user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Staff',
            'pas_foto_path' => 'photos/pas-foto.jpg',
            'ktp_path' => 'photos/ktp.jpg',
            'kk_path' => 'photos/kk.jpg',
        ]);

        $this->token = $this->user->createToken('Android Test', ['mobile:access'])
            ->plainTextToken;

        JadwalKerja::create([
            'induk_jadwal_id' => null,
            'nama_jadwal' => 'Jadwal Reguler',
            'jam_masuk' => '08:00',
            'jam_pulang' => '16:00',
            'toleransi_terlambat' => 10,
            'is_default' => true,
            'is_active' => true,
            'berlaku_mulai' => null,
        ]);

        $this->office = LokasiKantor::create([
            'nama_kantor' => 'Kantor Pusat',
            'alamat' => 'Jl. Uji No. 1',
            'latitude' => self::OFFICE_LATITUDE,
            'longitude' => self::OFFICE_LONGITUDE,
            'radius_meter' => 100,
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_employee_can_check_in_inside_office_radius(): void
    {
        $payload = $this->payload();

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $payload)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jenis_presensi', 'Masuk')
            ->assertJsonPath('data.duplikat', false)
            ->assertJsonPath('data.menit_terlambat', 0)
            ->assertJsonPath('data.lokasi.nama', 'Kantor Pusat');

        $this->assertDatabaseHas('log_presensi', [
            'uuid_presensi' => $payload['uuid_presensi'],
            'karyawan_id' => $this->user->karyawan->id,
            'lokasi_kantor_id' => $this->office->id,
            'jenis_presensi' => 'Masuk',
            'sumber_presensi' => 'Mobile-Gps',
            'kantor_nama' => 'Kantor Pusat',
        ]);

        $this->assertDatabaseHas('rekap_presensi', [
            'karyawan_id' => $this->user->karyawan->id,
            'tanggal_presensi' => '2026-11-04',
            'waktu_masuk' => '2026-11-04 07:55:00',
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);
    }

    public function test_check_in_is_idempotent_by_uuid(): void
    {
        $payload = $this->payload();

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $payload)
            ->assertCreated();

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $payload)
            ->assertOk()
            ->assertJsonPath('data.duplikat', true)
            ->assertJsonPath('data.uuid_presensi', $payload['uuid_presensi']);

        $this->assertDatabaseCount('log_presensi', 1);
    }

    public function test_employee_cannot_check_in_twice_with_different_uuid(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload())
            ->assertCreated();

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('code', 'ALREADY_CHECKED_IN');

        $this->assertDatabaseCount('log_presensi', 1);
    }

    public function test_employee_can_check_out_after_check_in(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload())
            ->assertCreated();

        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-04 16:05:00', 'Asia/Jakarta')
        );

        $payload = $this->payload(['jenis_presensi' => 'Keluar']);

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $payload)
            ->assertCreated()
            ->assertJsonPath('data.jenis_presensi', 'Keluar');

        $this->assertDatabaseHas('rekap_presensi', [
            'karyawan_id' => $this->user->karyawan->id,
            'tanggal_presensi' => '2026-11-04',
            'waktu_masuk' => '2026-11-04 07:55:00',
            'waktu_keluar' => '2026-11-04 16:05:00',
        ]);
    }

    public function test_employee_cannot_check_out_before_check_in(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload([
                'jenis_presensi' => 'Keluar',
            ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'NOT_CHECKED_IN');

        $this->assertDatabaseCount('log_presensi', 0);
    }

    public function test_employee_cannot_check_out_twice(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload())
            ->assertCreated();

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload([
                'jenis_presensi' => 'Keluar',
            ]))
            ->assertCreated();

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload([
                'jenis_presensi' => 'Keluar',
            ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'ALREADY_CHECKED_OUT');

        $this->assertDatabaseCount('log_presensi', 2);
    }

    public function test_employee_outside_office_radius_is_rejected(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload([
                'latitude' => -7.9000,
                'longitude' => 110.3695,
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'OUTSIDE_OFFICE_RADIUS')
            ->assertJsonPath('data.radius_meter', 100);

        $this->assertDatabaseCount('log_presensi', 0);
    }

    public function test_low_gps_accuracy_is_rejected(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload([
                'accuracy_m' => 150,
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'GPS_ACCURACY_TOO_LOW');

        $this->assertDatabaseCount('log_presensi', 0);
    }

    public function test_attendance_requires_active_office_location(): void
    {
        $this->office->delete();

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload())
            ->assertStatus(503)
            ->assertJsonPath('code', 'OFFICE_NOT_CONFIGURED');

        $this->assertDatabaseCount('log_presensi', 0);
    }

    public function test_today_endpoint_shows_next_action_before_and_after_check_in(): void
    {
        $this->withToken($this->token)
            ->getJson('/api/v1/mobile/attendance/today')
            ->assertOk()
            ->assertJsonPath('data.tanggal', '2026-11-04')
            ->assertJsonPath('data.jadwal.jam_masuk', '08:00')
            ->assertJsonPath('data.kantor.nama', 'Kantor Pusat')
            ->assertJsonPath('data.presensi.sudah_masuk', false)
            ->assertJsonPath('data.aksi_berikutnya', 'Masuk');

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload())
            ->assertCreated();

        $this->withToken($this->token)
            ->getJson('/api/v1/mobile/attendance/today')
            ->assertOk()
            ->assertJsonPath('data.presensi.sudah_masuk', true)
            ->assertJsonPath('data.presensi.waktu_masuk', '2026-11-04 07:55:00')
            ->assertJsonPath('data.aksi_berikutnya', 'Keluar')
            ->assertJsonPath('data.presensi_selesai', false);
    }

    public function test_late_check_in_updates_recap_and_response(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-04 08:15:00', 'Asia/Jakarta')
        );

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.menit_terlambat', 15)
            ->assertJsonPath('message', 'Presensi masuk berhasil pukul 08:15. Terlambat 15 menit.');

        $this->assertDatabaseHas('rekap_presensi', [
            'karyawan_id' => $this->user->karyawan->id,
            'tanggal_presensi' => '2026-11-04',
            'menit_terlambat' => 15,
        ]);
    }

    public function test_admin_without_employee_profile_cannot_use_attendance(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $token = $admin->createToken('Android Admin', ['mobile:access'])->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/mobile/attendance/today')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'EMPLOYEE_NOT_FOUND');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'uuid_presensi' => Str::uuid()->toString(),
            'jenis_presensi' => 'Masuk',
            'latitude' => self::OFFICE_LATITUDE + 0.0001,
            'longitude' => self::OFFICE_LONGITUDE,
            'accuracy_m' => 20,
        ], $overrides);
    }
}
