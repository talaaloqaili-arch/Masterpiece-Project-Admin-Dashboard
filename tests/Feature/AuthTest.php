<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use App\Services\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function mockGoogleProviderUser(array $attributes): void
    {
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn(GoogleUser::fake($attributes));
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }

    public function test_student_can_register_with_hashed_password_and_initial_skills(): void
    {
        [$teach, $learn] = Skill::factory()->count(2)->create();

        $this->post('/register', [
            'name' => 'Test Student',
            'email' => 'New@Example.com',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'teach_skill_id' => $teach->id,
            'learn_skill_id' => $learn->id,
            'teach_day_of_week' => 1,
            'teach_start_time' => '18:00',
            'teach_end_time' => '20:00',
            'teach_timezone' => 'Asia/Amman',
            'learn_day_of_week' => 2,
            'learn_start_time' => '17:00',
            'learn_end_time' => '19:00',
            'learn_timezone' => 'Asia/Amman',
            'role' => 'admin', // must be ignored
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('student', $user->role);
        $this->assertNotSame('Secret1234', $user->password);
        $this->assertTrue(Hash::check('Secret1234', $user->password));
        $this->assertSame([$teach->id], $user->knownSkills()->pluck('skills.id')->all());
        $this->assertSame([$learn->id], $user->wantedSkills()->pluck('skills.id')->all());
        $this->assertDatabaseHas('credit_system', [
            'user_id' => $user->id,
            'entry_kind' => 'transaction',
            'amount' => 1,
            'type' => 'signup_bonus',
        ]);
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from('/register')->post('/register', [
            'name' => '',
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertRedirect('/register')->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_registration_can_be_closed_by_admin_setting(): void
    {
        app(PlatformSettings::class)->update(['allow_registration' => false]);

        $this->post('/register', [
            'name' => 'Blocked', 'email' => 'blocked@example.com',
            'password' => 'Secret1234', 'password_confirmation' => 'Secret1234',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'blocked@example.com']);
    }

    public function test_google_redirect_reports_missing_credentials(): void
    {
        config(['services.google.client_id' => '', 'services.google.client_secret' => '']);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_google_sign_in_creates_a_verified_student_and_signup_credit(): void
    {
        $this->mockGoogleProviderUser([
            'id' => 'google-student-1',
            'name' => 'Google Student',
            'email' => 'GoogleStudent@example.com',
            'verified_email' => true,
        ]);

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $user = User::where('email', 'googlestudent@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(User::ROLE_STUDENT, $user->role);
        $this->assertSame('google-student-1', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('credit_system', [
            'user_id' => $user->id,
            'entry_kind' => 'transaction',
            'amount' => 1,
            'type' => 'signup_bonus',
        ]);
    }

    public function test_google_sign_in_links_an_existing_account_by_verified_email(): void
    {
        $user = User::factory()->create(['email' => 'existing@example.com', 'google_id' => null]);
        $this->mockGoogleProviderUser([
            'id' => 'google-existing-1',
            'name' => $user->name,
            'email' => 'EXISTING@example.com',
            'verified_email' => true,
        ]);

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-existing-1', $user->fresh()->google_id);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_google_sign_in_rejects_unverified_emails(): void
    {
        $this->mockGoogleProviderUser([
            'id' => 'google-unverified-1',
            'email' => 'unverified@example.com',
            'verified_email' => false,
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    public function test_google_sign_in_rejects_conflicting_account_links(): void
    {
        $existing = User::factory()->create([
            'email' => 'linked@example.com',
            'google_id' => 'google-original-id',
        ]);
        $this->mockGoogleProviderUser([
            'id' => 'google-other-id',
            'email' => 'linked@example.com',
            'verified_email' => true,
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertSame('google-original-id', $existing->fresh()->google_id);
    }

    public function test_google_sign_up_obeys_the_registration_setting(): void
    {
        app(PlatformSettings::class)->update(['allow_registration' => false]);
        $this->mockGoogleProviderUser([
            'id' => 'google-closed-1',
            'name' => 'Closed Registration',
            'email' => 'closed-google@example.com',
            'verified_email' => true,
        ]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertDatabaseMissing('users', ['email' => 'closed-google@example.com']);
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'maya@example.com']);

        $this->post('/login', ['email' => 'maya@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'maya@example.com', 'password' => 'Password123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_admin_is_redirected_to_admin_dashboard_after_login(): void
    {
        User::factory()->admin()->create(['email' => 'admin@example.com']);

        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'Password123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_suspended_user_cannot_log_in_and_is_signed_out_when_suspended(): void
    {
        $user = User::factory()->suspended()->create(['email' => 'sus@example.com']);

        $this->post('/login', ['email' => 'sus@example.com', 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Already signed in, then suspended: the "active" middleware signs them out.
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'rate@example.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'rate@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'rate@example.com', 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_protected_pages(): void
    {
        foreach (['/dashboard', '/my-skills', '/messages', '/admin', '/notifications'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_user_can_change_password_and_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'wrong', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'Password123', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));

        $this->actingAs($user)->put('/settings/email', ['email' => 'changed@example.com', 'current_password' => 'NewPass123'])
            ->assertSessionHasNoErrors();
        $this->assertSame('changed@example.com', $user->fresh()->email);
    }

    public function test_student_can_delete_own_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/settings', ['delete_password' => 'Password123'])->assertRedirect(route('home'));
        $this->assertModelMissing($user);
        $this->assertGuest();
    }
}
