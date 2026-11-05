<?php

namespace Tests\Feature\Api;

use App\Models\DataBiometrik;
use App\Models\Karyawan;
use App\Models\RegistrasiBiometrik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class DeviceEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private const DEVICE_KEY = 'test-device-key';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.device.key' => self::DEVICE_KEY]);
    }

    public function test_pending_slot_can_be_read_by_device(): void
    {
        [, , $registration] = $this->employeeWithRegistration(119);

        $this->getJson(
            "/api/v1/device/enrollments/{$registration->slot_fingerprint}",
            $this->deviceHeaders(),
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('code', 'OK')
            ->assertJsonPath('message', 'Slot siap didaftarkan.')
            ->assertJsonPath('data.slot', 119)
            ->assertJsonPath('data.nama', 'Budi Santoso');
    }

    public function test_registered_slot_cannot_be_used_again(): void
    {
        [, , $registration] = $this->employeeWithRegistration(
            2,
            RegistrasiBiometrik::STATUS_TERDAFTAR,
        );

        $this->getJson(
            "/api/v1/device/enrollments/{$registration->slot_fingerprint}",
            $this->deviceHeaders(),
        )
            ->assertStatus(409)
            ->assertJsonPath('code', 'SLOT_ALREADY_ENROLLED');
    }

    public function test_unknown_slot_returns_not_found(): void
    {
        $this->getJson('/api/v1/device/enrollments/999', $this->deviceHeaders())
            ->assertNotFound()
            ->assertJsonPath('code', 'SLOT_NOT_FOUND');
    }

    public function test_device_key_is_required(): void
    {
        [, , $registration] = $this->employeeWithRegistration(21);

        $this->getJson("/api/v1/device/enrollments/{$registration->slot_fingerprint}")
            ->assertUnauthorized()
            ->assertJsonPath('code', 'DEVICE_UNAUTHORIZED');
    }

    public function test_device_can_complete_enrollment_and_store_encrypted_template(): void
    {
        [, , $registration] = $this->employeeWithRegistration(42);
        $template = base64_encode(str_repeat('F', 512));

        $this->postJson(
            "/api/v1/device/enrollments/{$registration->slot_fingerprint}/complete",
            [
                'template' => $template,
                'format_template' => 'ISO19794-2',
                'model_sensor' => 'R307',
                'versi_firmware' => '1.0.0',
            ],
            $this->deviceHeaders(),
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Sidik jari berhasil didaftarkan.')
            ->assertJsonPath('data.slot', 42)
            ->assertJsonPath('data.nama', 'Budi Santoso');

        $registration->refresh();

        $this->assertSame(RegistrasiBiometrik::STATUS_TERDAFTAR, $registration->status);
        $this->assertNotNull($registration->didaftarkan_pada);

        $data = DataBiometrik::where('registrasi_biometrik_id', $registration->id)->firstOrFail();

        $this->assertSame($template, $data->template_terenkripsi);
        $this->assertSame('ISO19794-2', $data->format_template);
        $this->assertSame('R307', $data->model_sensor);
        $this->assertSame('1.0.0', $data->versi_firmware);
        $this->assertNotNull($data->dicadangkan_pada);

        $rawTemplate = DB::table('data_biometrik')
            ->where('registrasi_biometrik_id', $registration->id)
            ->value('template_terenkripsi');

        $this->assertNotSame($template, $rawTemplate);
        $this->assertStringNotContainsString($template, $rawTemplate);
    }

    public function test_invalid_template_is_rejected(): void
    {
        [, , $registration] = $this->employeeWithRegistration(43);

        $this->postJson(
            "/api/v1/device/enrollments/{$registration->slot_fingerprint}/complete",
            ['template' => '***'],
            $this->deviceHeaders(),
        )
            ->assertStatus(422)
            ->assertJsonPath('code', 'TEMPLATE_INVALID');

        $this->assertSame(
            RegistrasiBiometrik::STATUS_PENDING,
            $registration->fresh()->status,
        );
        $this->assertDatabaseMissing('data_biometrik', [
            'registrasi_biometrik_id' => $registration->id,
        ]);
    }

    public function test_registered_slot_cannot_be_completed_again(): void
    {
        [, , $registration] = $this->employeeWithRegistration(
            44,
            RegistrasiBiometrik::STATUS_TERDAFTAR,
        );

        $this->postJson(
            "/api/v1/device/enrollments/{$registration->slot_fingerprint}/complete",
            ['template' => base64_encode(str_repeat('F', 512))],
            $this->deviceHeaders(),
        )
            ->assertStatus(409)
            ->assertJsonPath('code', 'SLOT_ALREADY_ENROLLED');

        $this->assertDatabaseCount('data_biometrik', 0);
    }

    public function test_soft_deleted_employee_slot_returns_not_found_not_server_error(): void
    {
        [, $employee, $registration] = $this->employeeWithRegistration(1);

        $employee->delete();

        $this->getJson(
            "/api/v1/device/enrollments/{$registration->slot_fingerprint}",
            $this->deviceHeaders(),
        )
            ->assertNotFound()
            ->assertJsonPath('code', 'SLOT_NOT_FOUND');
    }

    public function test_inactive_employee_slot_is_rejected(): void
    {
        [$user, , $registration] = $this->employeeWithRegistration(3);

        $user->forceFill(['is_active' => false])->save();

        $this->getJson(
            "/api/v1/device/enrollments/{$registration->slot_fingerprint}",
            $this->deviceHeaders(),
        )
            ->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_INACTIVE');
    }

    private function employeeWithRegistration(
        int $slot,
        string $status = RegistrasiBiometrik::STATUS_PENDING,
    ): array {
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

        $registration = RegistrasiBiometrik::create([
            'karyawan_id' => $employee->id,
            'slot_fingerprint' => $slot,
            'status' => $status,
            'didaftarkan_pada' => $status === RegistrasiBiometrik::STATUS_TERDAFTAR
                ? now()
                : null,
        ]);

        return [$user, $employee, $registration];
    }

    private function deviceHeaders(): array
    {
        return ['X-Device-Key' => self::DEVICE_KEY];
    }
}
