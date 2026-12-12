<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleOAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.frontend_url' => 'http://localhost:3000',
            'services.google' => [
                'client_id' => 'test-google-client-id',
                'client_secret' => 'test-google-client-secret',
                'redirect' => 'http://localhost:8000/api/v1/auth/google/callback',
            ],
        ]);
    }

    public function test_google_redirect_returns_error_query_when_not_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $response = $this->get('/api/v1/auth/google/redirect?source=register');

        $response->assertRedirect('http://localhost:3000/register?google_error=not_configured');
    }

    public function test_google_redirect_builds_google_authorize_url_with_cached_state(): void
    {
        $response = $this->get('/api/v1/auth/google/redirect?source=login&remember=0');

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertNotEmpty($query['state'] ?? null);
        $this->assertSame('select_account', $query['prompt'] ?? null);

        $cachedState = Cache::get('google_oauth_state:'.$query['state']);
        $this->assertIsArray($cachedState);
        $this->assertSame('login', $cachedState['source']);
        $this->assertFalse($cachedState['remember']);
    }

    public function test_new_google_user_must_complete_profile_before_accessing_app_and_can_set_password(): void
    {
        Cache::put('google_oauth_state:valid-state-1', [
            'source' => 'register',
            'remember' => true,
        ], now()->addMinutes(10));

        $socialiteUser = SocialiteUser::fake([
            'id' => 'google-sub-9001',
            'name' => 'Alya Zahra',
            'email' => 'alya.zahra@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/example-avatar',
            'email_verified' => true,
        ]);

        Socialite::fake('google', $socialiteUser);

        $callbackResponse = $this->get('/api/v1/auth/google/callback?code=google-auth-code&state=valid-state-1');
        $callbackResponse->assertRedirect();

        $location = (string) $callbackResponse->headers->get('Location');
        $this->assertStringStartsWith('http://localhost:3000/auth/google/callback?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $exchangeCode = $query['code'] ?? '';
        $this->assertNotEmpty($exchangeCode);

        $exchangeResponse = $this->postJson('/api/v1/auth/google/exchange', [
            'code' => $exchangeCode,
            'device_name' => 'desktop-web',
        ]);

        $exchangeResponse->assertOk()
            ->assertJsonPath('data.is_new_user', true)
            ->assertJsonPath('data.user.email', 'alya.zahra@gmail.com')
            ->assertJsonPath('data.user.nim', null)
            ->assertJsonPath('data.user.study_program', null)
            ->assertJsonPath('data.user.has_google', true)
            ->assertJsonPath('data.user.has_password', false)
            ->assertJsonPath('data.user.profile_completed', false)
            ->assertJsonMissingPath('data.user.google_id');

        // One-time exchange code cannot be reused
        $this->postJson('/api/v1/auth/google/exchange', [
            'code' => $exchangeCode,
        ])->assertUnprocessable();

        $token = (string) $exchangeResponse->json('data.token');

        // Password login should fail cleanly for passwordless Google accounts without TypeError
        $this->postJson('/api/v1/auth/login', [
            'email' => 'alya.zahra@gmail.com',
            'password' => 'anything123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseHas('auth_logs', [
            'email' => 'alya.zahra@gmail.com',
            'event' => 'failed_login',
        ]);

        // Protected workspace/dashboard endpoints reject incomplete profile
        $this->withToken($token)
            ->getJson('/api/v1/dashboard/summary')
            ->assertForbidden()
            ->assertJsonPath('code', 'PROFILE_INCOMPLETE');

        // Completing profile unlocks app endpoints
        $this->withToken($token)
            ->postJson('/api/v1/auth/complete-profile', [
                'name' => 'Alya Zahra Putri',
                'nim' => '50424901',
                'study_program' => 'Sistem Informasi',
                'timezone' => 'Asia/Makassar',
            ])
            ->assertOk()
            ->assertJsonPath('data.nim', '50424901')
            ->assertJsonPath('data.study_program', 'Sistem Informasi')
            ->assertJsonPath('data.timezone', 'Asia/Makassar')
            ->assertJsonPath('data.profile_completed', true);

        $this->withToken($token)
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk();

        // Google user without password can create initial password without current_password
        $this->withToken($token)
            ->putJson('/api/v1/user/password', [
                'password' => 'mysecret123',
                'password_confirmation' => 'mysecret123',
            ])
            ->assertOk()
            ->assertJsonPath('data.has_password', true);

        // User can now sign in with email + newly created password
        $this->postJson('/api/v1/auth/login', [
            'email' => 'alya.zahra@gmail.com',
            'password' => 'mysecret123',
        ])->assertOk()
            ->assertJsonPath('data.user.has_password', true)
            ->assertJsonPath('data.user.has_google', true);

        // Once password exists, current_password is required for future changes
        $this->withToken($token)
            ->putJson('/api/v1/user/password', [
                'password' => 'anothersecret123',
                'password_confirmation' => 'anothersecret123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);
    }

    public function test_existing_password_user_auto_links_on_verified_google_login(): void
    {
        $existing = User::factory()->create([
            'email' => 'dimas@student.ac.id',
            'nim' => '50423111',
            'study_program' => 'Teknik Informatika',
            'email_verified_at' => null,
        ]);

        Cache::put('google_oauth_state:valid-state-link', [
            'source' => 'login',
            'remember' => false,
        ], now()->addMinutes(10));

        $socialiteUser = SocialiteUser::fake([
            'id' => 'google-sub-7777',
            'name' => 'Dimas Pratama',
            'email' => 'Dimas@Student.ac.id',
            'avatar' => 'https://lh3.googleusercontent.com/a/dimas-avatar',
            'email_verified' => true,
        ]);

        Socialite::fake('google', $socialiteUser);

        $callbackResponse = $this->get('/api/v1/auth/google/callback?code=auth-code&state=valid-state-link');
        $location = (string) $callbackResponse->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $exchangeResponse = $this->postJson('/api/v1/auth/google/exchange', [
            'code' => $query['code'] ?? '',
        ]);

        $exchangeResponse->assertOk()
            ->assertJsonPath('data.is_new_user', false)
            ->assertJsonPath('data.remember', false)
            ->assertJsonPath('data.user.id', $existing->id)
            ->assertJsonPath('data.user.has_google', true)
            ->assertJsonPath('data.user.has_password', true)
            ->assertJsonPath('data.user.profile_completed', true);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'id' => $existing->id,
            'google_id' => 'google-sub-7777',
        ]);
        $this->assertNotNull($existing->fresh()->email_verified_at);
    }

    public function test_incomplete_google_user_resumes_same_account_when_logging_in_again(): void
    {
        $incomplete = User::factory()->googleIncomplete()->create([
            'email' => 'pending@gmail.com',
            'google_id' => 'google-sub-5555',
        ]);

        Cache::put('google_oauth_state:resume-state', [
            'source' => 'login',
            'remember' => true,
        ], now()->addMinutes(10));

        $socialiteUser = SocialiteUser::fake([
            'id' => 'google-sub-5555',
            'name' => 'Pending User',
            'email' => 'pending@gmail.com',
            'email_verified' => true,
        ]);

        Socialite::fake('google', $socialiteUser);

        $callbackResponse = $this->get('/api/v1/auth/google/callback?code=auth-code&state=resume-state');
        parse_str((string) parse_url((string) $callbackResponse->headers->get('Location'), PHP_URL_QUERY), $query);

        $exchangeResponse = $this->postJson('/api/v1/auth/google/exchange', [
            'code' => $query['code'] ?? '',
        ]);

        $exchangeResponse->assertOk()
            ->assertJsonPath('data.is_new_user', false)
            ->assertJsonPath('data.user.id', $incomplete->id)
            ->assertJsonPath('data.user.profile_completed', false);
    }

    public function test_google_callback_handles_cancelled_invalid_state_and_unverified_email(): void
    {
        Cache::put('google_oauth_state:cancel-state', [
            'source' => 'register',
            'remember' => true,
        ], now()->addMinutes(10));

        $this->get('/api/v1/auth/google/callback?error=access_denied&state=cancel-state')
            ->assertRedirect('http://localhost:3000/register?google_error=cancelled');

        $this->get('/api/v1/auth/google/callback?code=abc&state=missing-state')
            ->assertRedirect('http://localhost:3000/login?google_error=invalid_state');

        Cache::put('google_oauth_state:unverified-state', [
            'source' => 'login',
            'remember' => true,
        ], now()->addMinutes(10));

        $unverifiedUser = SocialiteUser::fake([
            'id' => 'google-sub-unverified',
            'name' => 'Unverified User',
            'email' => 'unverified@gmail.com',
            'email_verified' => false,
        ]);

        Socialite::fake('google', $unverifiedUser);

        $this->get('/api/v1/auth/google/callback?code=abc&state=unverified-state')
            ->assertRedirect('http://localhost:3000/login?google_error=email_unverified');

        $this->assertDatabaseMissing('users', [
            'email' => 'unverified@gmail.com',
        ]);
    }

    public function test_google_config_endpoint_reflects_configured_credentials(): void
    {
        $this->getJson('/api/v1/auth/google/config')
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.client_id', 'test-google-client-id');

        config(['services.google.client_secret' => null]);

        $this->getJson('/api/v1/auth/google/config')
            ->assertOk()
            ->assertJsonPath('data.enabled', false)
            ->assertJsonPath('data.client_id', null);
    }

    public function test_google_popup_endpoint_exchanges_code_for_new_and_existing_users(): void
    {
        $newGoogleUser = SocialiteUser::fake([
            'id' => 'google-popup-101',
            'name' => 'Nadia Popup',
            'email' => 'nadia.popup@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/nadia-avatar',
            'email_verified' => true,
        ]);

        Socialite::fake('google', $newGoogleUser);

        $this->postJson('/api/v1/auth/google/popup', [
            'code' => 'gis-popup-auth-code',
            'remember' => false,
            'device_name' => 'desktop-web',
        ])
            ->assertOk()
            ->assertJsonPath('data.is_new_user', true)
            ->assertJsonPath('data.remember', false)
            ->assertJsonPath('data.user.email', 'nadia.popup@gmail.com')
            ->assertJsonPath('data.user.profile_completed', false)
            ->assertJsonPath('data.user.has_google', true)
            ->assertJsonPath('data.user.has_password', false);

        $this->assertDatabaseHas('auth_logs', [
            'email' => 'nadia.popup@gmail.com',
            'event' => 'login',
        ]);

        // Unverified Google email is rejected with 422
        $unverified = SocialiteUser::fake([
            'id' => 'google-popup-unverified',
            'name' => 'Unverified',
            'email' => 'bad@gmail.com',
            'email_verified' => false,
        ]);

        Socialite::fake('google', $unverified);

        $this->postJson('/api/v1/auth/google/popup', [
            'code' => 'gis-unverified-code',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['google']);
    }
}
