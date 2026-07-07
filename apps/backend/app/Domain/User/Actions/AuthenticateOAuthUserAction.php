<?php

declare(strict_types=1);

namespace App\Domain\User\Actions;

use App\Domain\User\Exceptions\OAuthAuthenticationFailedException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;

/**
 * Finds or creates a local user from an OAuth provider profile and issues an API token.
 */
final class AuthenticateOAuthUserAction
{
    /** @var array<string, string> */
    private const PROVIDER_ID_COLUMNS = [
        'github' => 'github_id',
        'google' => 'google_id',
    ];

    /**
     * @return array{user: User, token: string}
     */
    public function __invoke(string $provider, SocialiteUser $socialUser): array
    {
        $providerColumn = self::PROVIDER_ID_COLUMNS[$provider] ?? null;

        if ($providerColumn === null) {
            throw new OAuthAuthenticationFailedException(__('errors.oauth_provider_unsupported'));
        }

        $providerId = (string) ($socialUser->getId() ?? '');
        $email = $socialUser->getEmail();
        $name = trim($socialUser->getName() ?? $socialUser->getNickname() ?? '');

        if ($providerId === '') {
            throw new OAuthAuthenticationFailedException(__('errors.oauth_profile_incomplete'));
        }

        if ($email === null || $email === '') {
            throw new OAuthAuthenticationFailedException(__('errors.oauth_email_required'));
        }

        if ($name === '') {
            $name = Str::before($email, '@');
        }

        $user = DB::transaction(function () use ($providerColumn, $providerId, $email, $name): User {
            $existingByProvider = User::query()
                ->where($providerColumn, $providerId)
                ->first();

            if ($existingByProvider !== null) {
                return $this->syncProfile($existingByProvider, $name, $email);
            }

            $existingByEmail = User::query()
                ->where('email', $email)
                ->first();

            if ($existingByEmail !== null) {
                $linkedProviderId = $existingByEmail->{$providerColumn};

                if ($linkedProviderId !== null && $linkedProviderId !== $providerId) {
                    throw new OAuthAuthenticationFailedException(__('errors.oauth_account_conflict'));
                }

                $existingByEmail->forceFill([
                    $providerColumn => $providerId,
                    'name' => $name,
                ]);

                if (config('features.email_enabled') && $existingByEmail->email_verified_at === null) {
                    $existingByEmail->email_verified_at = now();
                }

                $existingByEmail->save();

                return $existingByEmail;
            }

            return User::query()->create([
                'name' => $name,
                'email' => $email,
                $providerColumn => $providerId,
                'password' => Hash::make(Str::random(64)),
                'email_verified_at' => config('features.email_enabled') ? now() : null,
            ]);
        });

        $token = $user->createToken('api')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    private function syncProfile(User $user, string $name, string $email): User
    {
        $user->forceFill([
            'name' => $name !== '' ? $name : $user->name,
            'email' => $email,
        ])->save();

        return $user;
    }
}
