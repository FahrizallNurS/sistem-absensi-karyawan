<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MobileAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_employee_can_login_use_me_and_logout(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $login = $this->postJson('/api/v1/mobile/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'Android Test',
        ])->assertOk()->assertJsonStructure([
            'token_type', 'access_token', 'user' => ['id', 'nama', 'email', 'role', 'is_active'],
        ]);

        $headers = ['Authorization' => 'Bearer '.$login->json('access_token')];

        $this->withHeaders($headers)->getJson('/api/v1/mobile/me')
            ->assertOk()->assertJsonPath('data.id', $user->id);

        $this->withHeaders($headers)->postJson('/api/v1/mobile/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withHeaders($headers)->getJson('/api/v1/mobile/me')
            ->assertUnauthorized();
    }

    public function test_inactive_employee_cannot_login(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->postJson('/api/v1/mobile/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'Android Test',
        ])->assertUnprocessable();
    }

    public function test_bad_password_cannot_login(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->postJson('/api/v1/mobile/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'device_name' => 'Android Test',
        ])->assertUnprocessable();
    }

    public function test_active_admin_can_login_to_mobile_app(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/mobile/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
            'device_name' => 'Android Admin',
        ])->assertOk()->assertJsonPath('user.role', 'admin');
    }

    public function test_owner_cannot_login_to_employee_mobile_app(): void
    {
        $user = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/mobile/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'Android Test',
        ])->assertUnprocessable();
    }

    public function test_missing_token_cannot_access_me(): void
    {
        $this->getJson('/api/v1/mobile/me')->assertUnauthorized();
    }

    public function test_disabled_account_cannot_reuse_existing_token(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $token = $user->createToken('Android Test', ['mobile:access'])->plainTextToken;
        $user->forceFill(['is_active' => false])->save();

        $this->withToken($token)->getJson('/api/v1/mobile/me')
            ->assertForbidden();
    }
}
