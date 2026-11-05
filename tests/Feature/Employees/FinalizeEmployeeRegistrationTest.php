<?php

namespace Tests\Feature\Employees;

use App\Actions\Employees\FinalizeEmployeeRegistration;
use App\Models\User;
use App\Services\Employees\EmployeeRegistrationDraft;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalizeEmployeeRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_is_created_from_only_supported_fields(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->create();
        $draft = EmployeeRegistrationDraft::start($admin->id);

        $user = app(FinalizeEmployeeRegistration::class)->handle(
            $draft,
            [
                'biodata' => [
                    'name' => 'Nadia', 'gender' => 'P',
                    'phone' => '81234567890', 'position' => 'Staff',
                    'address' => 'Yogyakarta',
                ],
                'documents' => [],
                'account' => [
                    'accountEmail' => 'nadia@example.test',
                    'password' => 'SecurePass123',
                    'passwordConfirmation' => 'SecurePass123',
                    'fingerprintSlot' => '007',
                ],
            ],
            UploadedFile::fake()->image('pasfoto.jpg'),
            UploadedFile::fake()->image('ktp.jpg'),
            UploadedFile::fake()->image('kk.jpg'),
        );

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'nama' => 'Nadia',
            'email' => 'nadia@example.test',
            'role' => 'karyawan',
            'is_active' => 1,
            'no_hp' => '+6281234567890',
            'alamat' => 'Yogyakarta',
        ]);

        $this->assertTrue(password_verify('SecurePass123', $user->password));
        $this->assertNotSame('SecurePass123', $user->password);
    }
}
