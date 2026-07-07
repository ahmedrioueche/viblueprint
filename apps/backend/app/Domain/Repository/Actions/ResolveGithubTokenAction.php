<?php

declare(strict_types=1);

namespace App\Domain\Repository\Actions;

use App\Domain\Repository\Exceptions\GithubNotConnectedException;
use App\Domain\Repository\Models\UserGithubToken;
use App\Models\User;

/**
 * Resolves the authenticated user's GitHub access token.
 */
final class ResolveGithubTokenAction
{
    public function __invoke(User $user): UserGithubToken
    {
        $token = UserGithubToken::query()->where('user_id', $user->id)->first();

        if ($token === null) {
            throw new GithubNotConnectedException(__('errors.github_not_connected'));
        }

        return $token;
    }
}
