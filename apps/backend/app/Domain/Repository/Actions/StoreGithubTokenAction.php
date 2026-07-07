<?php

declare(strict_types=1);

namespace App\Domain\Repository\Actions;

use App\Domain\Repository\Models\UserGithubToken;
use App\Models\User;

/**
 * Stores or refreshes a user's GitHub token for repository access.
 */
final class StoreGithubTokenAction
{
    /**
     * @param  list<string>  $scopes
     */
    public function __invoke(User $user, string $accessToken, array $scopes = ['repo']): UserGithubToken
    {
        return UserGithubToken::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'access_token' => $accessToken,
                'scopes' => $scopes,
                'expires_at' => null,
            ],
        );
    }
}
