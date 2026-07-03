<?php

declare(strict_types=1);

namespace App\Domain\User\Actions;

use App\Domain\User\Exceptions\EmailVerificationDisabledException;
use App\Models\User;

/**
 * Re-sends the email verification notification for an authenticated user.
 */
final class ResendVerificationEmailAction
{
    public function __invoke(User $user): void
    {
        if (! config('features.email_enabled')) {
            throw new EmailVerificationDisabledException(__('errors.email_verification_disabled'));
        }

        if ($user->hasVerifiedEmail()) {
            return;
        }

        $user->sendEmailVerificationNotification();
    }
}
