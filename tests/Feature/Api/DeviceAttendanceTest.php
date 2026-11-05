<?php

namespace Tests\Feature\Api;

use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Models\RegistrasiBiometrik;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class DeviceAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private const DEVICE_KEY = 'test-device-key';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.device.key' => self::DEVICE_KEY]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_device_scan_at_wib_midnight_is_stored_on_the_same_wib_date(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-04 00:05:30', 'Asia/Jakarta')
        );

        $employee = $this->employeeWithFingerprintSlot(119);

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

        $uuid = Str::uuid()->toString();

        $this->postJson(
            '/api/v1/device/attendances',
            [
                'uuid' => $uuid,
                'slot' => 119,
                'scanned_at' => '2026-11-04 00:05:00',
            ],
            ['X-Device-Key' => self::DEVICE_KEY],
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jenis', 'Masuk')
            ->assertJsonPath('data.waktu', '2026-11-04 00:05:00')
            ->assertJsonPath('data.menit_terlambat', 0);

        $this->assertDatabaseHas('log_presensi', [
            'uuid_presensi' => $uuid,
            'karyawan_id' => $employee->id,
            'waktu_presensi' => '2026-11-04 00:05:00',
            'sumber_presensi' => 'Iot-Fingerprint',
        ]);

        $this->assertDatabaseHas('rekap_presensi', [
            'karyawan_id' => $employee->id,
            'tanggal_presensi' => '2026-11-04',
            'waktu_masuk' => '2026-11-04 00:05:00',
            'status_kehadiran' => 'Hadir',
        ]);
    }

    public function test_device_scan_at_is_not_checked_against_utc_clock(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-04 07:55:30', 'Asia/Jakarta')
        );

        $this->employeeWithFingerprintSlot(120);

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

        $this->postJson(
            '/api/v1/device/attendances',
            [
                'uuid' => Str::uuid()->toString(),
                'slot' => 120,
                'scanned_at' => '2026-11-04 07:55:00',
            ],
            ['X-Device-Key' => self::DEVICE_KEY],
        )
            ->assertOk()
            ->assertJsonPath('data.jenis', 'Masuk')
            ->assertJsonPath('data.waktu', '2026-11-04 07:55:00');
    }

    public function test_device_scan_at_with_utc_offset_is_normalized_to_wib(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-04 00:05:30', 'Asia/Jakarta')
        );

        $employee = $this->employeeWithFingerprintSlot(121);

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

        $this->postJson(
            '/api/v1/device/attendances',
            [
                'uuid' => Str::uuid()->toString(),
                'slot' => 121,
                'scanned_at' => '2026-11-03T17:05:00Z',
            ],
            ['X-Device-Key' => self::DEVICE_KEY],
        )
            ->assertOk()
            ->assertJsonPath('data.waktu', '2026-11-04 00:05:00');

        $this->assertDatabaseHas('log_presensi', [
            'karyawan_id' => $employee->id,
            'waktu_presensi' => '2026-11-04 00:05:00',
        ]);
    }

    private function employeeWithFingerprintSlot(int $slot): Karyawan
    {
        $user = User::factory()->create([
            'nama' => 'Budi Santoso',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $employee = Karyawan::create([
            'users_id' => $user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Staff',
            'pas_foto_path' => 'photos/pas-foto.jpg',
            'ktp_path' => 'photos/ktp.jpg',
            'kk_path' => 'photos/kk.jpg',
        ]);

        RegistrasiBiometrik::create([
            'karyawan_id' => $employee->id,
            'slot_fingerprint' => $slot,
            'status' => RegistrasiBiometrik::STATUS_TERDAFTAR,
            'didaftarkan_pada' => now(),
        ]);

        return $employee;
    }
}
