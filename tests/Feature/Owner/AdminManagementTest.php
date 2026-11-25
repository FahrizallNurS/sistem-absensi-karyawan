<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Admin\Detail;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

final class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->user('owner'));
    }

    public function test_owner_can_update_admin_status(): void
    {
        $admin = $this->admin();

        $this->patch(route('owner.admin.status', $admin->id), ['is_active' => false])
            ->assertRedirect(route('owner.admin.detail', ['adminId' => $admin->id]))
            ->assertSessionHas('admin_status_success');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
            'is_active' => 0,
        ]);
    }

    public function test_owner_can_reset_admin_password_after_confirmation_matches(): void
    {
        $admin = $this->admin();
        $newPassword = 'OwnerReset2026';

        Livewire::test(Detail::class, ['adminId' => $admin->id])
            ->set('resetPasswordValue', $newPassword)
            ->set('resetPasswordConfirmation', $newPassword)
            ->call('resetAdminPassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check($newPassword, $admin->fresh()->password));
    }

    public function test_admin_password_reset_rejects_mismatched_confirmation(): void
    {
        $admin = $this->admin();
        $oldPasswordHash = $admin->password;

        Livewire::test(Detail::class, ['adminId' => $admin->id])
            ->set('resetPasswordValue', 'OwnerReset2026')
            ->set('resetPasswordConfirmation', 'Different2026')
            ->call('resetAdminPassword')
            ->assertHasErrors(['resetPasswordConfirmation' => 'same']);

        $this->assertSame($oldPasswordHash, $admin->fresh()->password);
    }

    public function test_owner_can_edit_admin_personal_data_without_changing_role(): void
    {
        $admin = $this->admin();

        Livewire::test(Detail::class, ['adminId' => $admin->id])
            ->call('startEditing')
            ->set('form.name', 'Nama Admin Baru')
            ->set('form.gender', 'Perempuan')
            ->set('form.phone', '81234567890')
            ->set('form.address', 'Bandung')
            ->set('form.email', 'admin-baru@example.test')
            ->call('saveChanges')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'nama' => 'Nama Admin Baru',
            'email' => 'admin-baru@example.test',
            'no_hp' => '+6281234567890',
            'alamat' => 'Bandung',
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('karyawan', [
            'users_id' => $admin->id,
            'jk_karyawan' => 'P',
        ]);
    }

    public function test_owner_can_delete_admin_account_and_preserve_detached_employee_history(): void
    {
        $admin = $this->admin();
        $employeeId = $admin->karyawan->id;

        $this->delete(route('owner.admin.destroy', $admin->id))
            ->assertRedirect(route('owner.admin'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('karyawan', [
            'id' => $employeeId,
            'users_id' => null,
        ]);
        $this->assertSoftDeleted('karyawan', ['id' => $employeeId]);
    }

    public function test_non_owner_cannot_access_owner_admin_management(): void
    {
        $admin = $this->admin();
        $this->actingAs($this->user('admin'));

        $this->get(route('owner.admin'))->assertForbidden();
        $this->patch(route('owner.admin.status', $admin->id), ['is_active' => false])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
    }

    private function admin(): User
    {
        $admin = $this->user('admin');

        Karyawan::create([
            'users_id' => $admin->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Administrator',
            'pas_foto_path' => 'admins/'.$admin->id.'/pasfoto.jpg',
            'ktp_path' => 'admins/'.$admin->id.'/ktp.jpg',
            'kk_path' => 'admins/'.$admin->id.'/kk.jpg',
        ]);

        return $admin->load('karyawan');
    }

    private function user(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
