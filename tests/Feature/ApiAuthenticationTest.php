<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_get_a_sanctum_token_and_create_a_user_from_postman(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'Password123',
        ]);

        $login = $this->post('/api/login', [
            'email' => 'ADMIN@example.com',
            'password' => 'Password123',
        ])->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $admin->id);

        $token = $login->json('token');
        $this->assertNotEmpty($token);

        $this->withToken($token)->post('/api/users', [
            'name' => 'Postman User',
            'email' => 'postman-user@example.com',
            'password' => 'SecurePassword123',
            'role' => 'student',
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.email', 'postman-user@example.com');

        $this->assertDatabaseHas('users', ['email' => 'postman-user@example.com']);
    }

    public function test_api_auth_failures_return_json_without_redirecting_to_login(): void
    {
        $this->post('/api/users')->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');

        $this->post('/api/login', [
            'email' => 'missing@example.com',
            'password' => 'WrongPassword123',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'The provided credentials are invalid.');
    }

    public function test_only_active_admins_can_create_admin_api_tokens(): void
    {
        $student = User::factory()->create(['email' => 'student@example.com']);
        $this->postJson('/api/login', [
            'email' => $student->email,
            'password' => 'Password123',
        ])->assertForbidden();

        $suspendedAdmin = User::factory()->admin()->suspended()->create(['email' => 'suspended@example.com']);
        $this->postJson('/api/login', [
            'email' => $suspendedAdmin->email,
            'password' => 'Password123',
        ])->assertForbidden();
    }

    public function test_api_logout_revokes_the_current_bearer_token(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('test-token')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/users')->assertUnauthorized();
    }
}
