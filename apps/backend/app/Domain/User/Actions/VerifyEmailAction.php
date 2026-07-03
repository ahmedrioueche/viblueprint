<?php

declare(strict_types=1);

namespace App\Domain\User\Actions;

use App\Domain\User\Exceptions\EmailVerificationDisabledException;
use App\Domain\User\Exceptions\InvalidVerificationLinkException;
use App\Models\User;
use Illuminate\Auth\Events\Verified;

/**
 * Marks a user's email as verified using a signed verification link payload.
 */
final class VerifyEmailAction
{
    public function __invoke(int $id, string $hash): User
    {
        if (! config('features.email_enabled')) {
            throw new EmailVerificationDisabledException(__('errors.email_verification_disabled'));
        }

        $user = User::query()->findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            throw new InvalidVerificationLinkException(__('errors.email_verification_invalid'));
        }

        if ($user->hasVerifiedEmail()) {
            return $user;
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        return $user->fresh();
    }
}
