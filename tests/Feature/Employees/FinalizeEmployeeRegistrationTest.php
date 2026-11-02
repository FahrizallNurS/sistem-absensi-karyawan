<?php

namespace Tests\Feature\Employees;

use App\Actions\Employees\FinalizeEmployeeRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalizeEmployeeRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_is_created_from_only_supported_fields(): void
    {
        Storage::fake('local');

        $user = app(FinalizeEmployeeRegistration::class)->handle(
            '00000000-0000-4000-8000-000000000001',
            [
                'biodata' => [
                    'name' => 'Nadia', 'gender' => 'Perempuan',
                    'phone' => '81234567890', 'position' => 'Staff',
                    'address' => 'Yogyakarta',
                ],
                'documents' => [],
                'account' => [
                    'accountEmail' => 'nadia@example.test',
                    'password' => 'SecurePass123',
                    'fingerprintSlot' => '7',
                ],
            ],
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
