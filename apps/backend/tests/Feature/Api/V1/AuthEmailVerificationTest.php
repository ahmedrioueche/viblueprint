<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Notifications\VerifyEmail;
use Tests\TestCase;

final class AuthEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_does_not_send_email_when_email_disabled(): void
    {
        Config::set('features.email_enabled', false);
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Jane Developer',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'passwordConfirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.emailVerifiedAt', null);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
            'email_verified_at' => null,
        ]);

        Notification::assertNothingSent();
    }

    public function test_unverified_user_can_access_protected_routes_when_email_disabled(): void
    {
        Config::set('features.email_enabled', false);

        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.status', 'ok');
    }

    public function test_register_sends_verification_email_when_email_enabled(): void
    {
        Config::set('features.email_enabled', true);
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Jane Developer',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'passwordConfirmation' => 'password123',
        ])->assertCreated();

        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_unverified_user_is_blocked_from_protected_routes_when_email_enabled(): void
    {
        Config::set('features.email_enabled', true);

        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/dashboard');

        $response->assertForbidden()
            ->assertJsonPath('code', 'EMAIL_NOT_VERIFIED');
    }

    public function test_login_succeeds_for_unverified_user_when_email_enabled(): void
    {
        Config::set('features.email_enabled', true);

        User::factory()->unverified()->create([
            'email' => 'jane@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token', fn ($value) => is_string($value) && $value !== '')
            ->assertJsonPath('data.user.emailVerifiedAt', null);
    }

    public function test_user_can_verify_email_when_email_enabled(): void
    {
        Config::set('features.email_enabled', true);

        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'auth.email.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );

        $this->getJson($verificationUrl)
            ->assertOk()
            ->assertJsonPath('data.emailVerifiedAt', fn ($value) => $value !== null);

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verified_user_can_access_protected_routes_when_email_enabled(): void
    {
        Config::set('features.email_enabled', true);

        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/dashboard')
            ->assertOk();
    }

    public function test_verify_endpoint_returns_not_found_when_email_disabled(): void
    {
        Config::set('features.email_enabled', false);

        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'auth.email.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );

        $this->getJson($verificationUrl)
            ->assertNotFound()
            ->assertJsonPath('code', 'EMAIL_VERIFICATION_DISABLED');
    }

    public function test_resend_endpoint_returns_not_found_when_email_disabled(): void
    {
        Config::set('features.email_enabled', false);

        $user = User::factory()->unverified()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/resend')
            ->assertNotFound()
            ->assertJsonPath('code', 'EMAIL_VERIFICATION_DISABLED');
    }

    public function test_authenticated_user_can_resend_verification_when_email_enabled(): void
    {
        Config::set('features.email_enabled', true);
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/resend')
            ->assertOk();

        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
