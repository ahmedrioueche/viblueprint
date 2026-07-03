<?php

declare(strict_types=1);

namespace App\Domain\User\Actions;

use App\Models\User;

/**
 * Revokes the current Sanctum access token for the authenticated user.
 */
final class RevokeTokensAction
{
    public function __invoke(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}
