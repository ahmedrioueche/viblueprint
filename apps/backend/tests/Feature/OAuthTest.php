<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

final class OAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_github_redirect_sends_user_to_provider(): void
    {
        Socialite::shouldReceive('driver')
            ->once()
            ->with('github')
            ->andReturn($provider = Mockery::mock('Laravel\Socialite\Contracts\Provider'));

        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://github.com/login/oauth/authorize'));

        $this->get('/auth/github/redirect')
            ->assertRedirect('https://github.com/login/oauth/authorize');
    }

    public function test_google_redirect_sends_user_to_provider(): void
    {
        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider = Mockery::mock('Laravel\Socialite\Contracts\Provider'));

        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

        $this->get('/auth/google/redirect')
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_github_callback_creates_user_and_redirects_with_token(): void
    {
        $this->mockSocialiteCallback('github', [
            'id' => '123456',
            'email' => 'github-user@example.com',
            'name' => 'GitHub User',
            'nickname' => 'github-user',
        ]);

        $response = $this->get('/auth/github/callback');

        $response->assertRedirect();
        $this->assertStringStartsWith(
            config('app.frontend_url').'/auth/callback?token=',
            (string) $response->headers->get('Location'),
        );

        $this->assertDatabaseHas('users', [
            'email' => 'github-user@example.com',
            'github_id' => '123456',
        ]);
    }

    public function test_google_callback_creates_user_and_redirects_with_token(): void
    {
        $this->mockSocialiteCallback('google', [
            'id' => 'google-123',
            'email' => 'google-user@example.com',
            'name' => 'Google User',
            'nickname' => 'google-user',
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect();
        $this->assertStringStartsWith(
            config('app.frontend_url').'/auth/callback?token=',
            (string) $response->headers->get('Location'),
        );

        $this->assertDatabaseHas('users', [
            'email' => 'google-user@example.com',
            'google_id' => 'google-123',
        ]);
    }

    public function test_github_callback_links_existing_email_account(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@example.com',
            'github_id' => null,
        ]);

        $this->mockSocialiteCallback('github', [
            'id' => '654321',
            'email' => 'existing@example.com',
            'name' => 'Existing User',
            'nickname' => 'existing',
        ]);

        $this->get('/auth/github/callback')
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'github_id' => '654321',
        ]);
    }

    public function test_google_callback_links_existing_email_account(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@example.com',
            'google_id' => null,
        ]);

        $this->mockSocialiteCallback('google', [
            'id' => 'google-654321',
            'email' => 'existing@example.com',
            'name' => 'Existing User',
            'nickname' => 'existing',
        ]);

        $this->get('/auth/google/callback')
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'google_id' => 'google-654321',
        ]);
    }

    public function test_unsupported_provider_returns_not_found(): void
    {
        $this->get('/auth/twitter/redirect')->assertNotFound();
    }

    /**
     * @param  array{id: string, email: string, name: string, nickname: string}  $profile
     */
    private function mockSocialiteCallback(string $provider, array $profile): void
    {
        $socialUser = Mockery::mock(SocialiteUserContract::class);
        $socialUser->shouldReceive('getId')->andReturn($profile['id']);
        $socialUser->shouldReceive('getEmail')->andReturn($profile['email']);
        $socialUser->shouldReceive('getName')->andReturn($profile['name']);
        $socialUser->shouldReceive('getNickname')->andReturn($profile['nickname']);

        Socialite::shouldReceive('driver')
            ->once()
            ->with($provider)
            ->andReturn($providerMock = Mockery::mock('Laravel\Socialite\Contracts\Provider'));

        $providerMock->shouldReceive('user')
            ->once()
            ->andReturn($socialUser);
    }
}
