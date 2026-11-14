<?php

namespace Tests\Feature\Api;

use App\Models\Karyawan;
use App\Models\LokasiKantor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MobileAttendanceLocationTest extends TestCase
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

    public function test_location_inside_radius_can_be_used_for_attendance(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance/location-check', $this->payload())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Lokasi valid. Anda berada di dalam area kantor.')
            ->assertJsonPath('data.bisa_presensi', true)
            ->assertJsonPath('data.kode_status', 'OK')
            ->assertJsonPath('data.di_dalam_radius', true)
            ->assertJsonPath('data.akurasi_valid', true)
            ->assertJsonPath('data.radius_meter', 100)
            ->assertJsonPath('data.maksimal_akurasi_meter', 100)
            ->assertJsonPath('data.kantor.nama', 'Kantor Pusat')
            ->assertJsonPath('data.diperiksa_pada', '2026-11-04 07:55:00');

        $this->assertDatabaseCount('log_presensi', 0);
        $this->assertDatabaseCount('rekap_presensi', 0);
    }

    public function test_location_outside_radius_cannot_be_used_for_attendance(): void
    {
        $response = $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance/location-check', $this->payload([
                'latitude' => -7.9000,
            ]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Anda berada di luar radius kantor.')
            ->assertJsonPath('data.bisa_presensi', false)
            ->assertJsonPath('data.kode_status', 'OUTSIDE_OFFICE_RADIUS')
            ->assertJsonPath('data.di_dalam_radius', false)
            ->assertJsonPath('data.akurasi_valid', true)
            ->assertJsonPath('data.radius_meter', 100);

        $this->assertGreaterThan(100, $response->json('data.jarak_meter'));
        $this->assertDatabaseCount('log_presensi', 0);
    }

    public function test_low_gps_accuracy_cannot_be_used_for_attendance(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance/location-check', $this->payload([
                'accuracy_m' => 150,
            ]))
            ->assertOk()
            ->assertJsonPath('data.bisa_presensi', false)
            ->assertJsonPath('data.kode_status', 'GPS_ACCURACY_TOO_LOW')
            ->assertJsonPath('data.di_dalam_radius', true)
            ->assertJsonPath('data.akurasi_valid', false)
            ->assertJsonPath('data.maksimal_akurasi_meter', 100);

        $this->assertDatabaseCount('log_presensi', 0);
    }

    public function test_location_check_requires_active_office(): void
    {
        $this->office->delete();

        $this->withToken($this->token)
            ->postJson('/api/v1/mobile/attendance/location-check', $this->payload())
            ->assertStatus(503)
            ->assertJsonPath('code', 'OFFICE_NOT_CONFIGURED');
    }

    public function test_admin_without_employee_profile_cannot_check_location(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $token = $admin->createToken('Android Admin', ['mobile:access'])->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/mobile/attendance/location-check', $this->payload())
            ->assertUnprocessable()
            ->assertJsonPath('code', 'EMPLOYEE_NOT_FOUND');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'latitude' => self::OFFICE_LATITUDE + 0.0001,
            'longitude' => self::OFFICE_LONGITUDE,
            'accuracy_m' => 20,
        ], $overrides);
    }
}
