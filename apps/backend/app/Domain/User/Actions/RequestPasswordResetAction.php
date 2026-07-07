<?php

declare(strict_types=1);

namespace App\Domain\User\Actions;

use App\Domain\User\Exceptions\EmailFeatureDisabledException;
use App\Models\User;
use Illuminate\Support\Facades\Password;

final class RequestPasswordResetAction
{
    public function __invoke(string $email): void
    {
        if (! config('features.email_enabled')) {
            throw new EmailFeatureDisabledException(__('errors.password_reset_disabled'));
        }

        Password::sendResetLink(['email' => $email]);
    }
}
