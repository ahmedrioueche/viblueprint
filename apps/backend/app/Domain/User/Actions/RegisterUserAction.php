<?php

declare(strict_types=1);

namespace App\Domain\User\Actions;

use App\Domain\User\DataTransferObjects\RegisterUserData;
use App\Models\User;

/**
 * Creates a new user account and optionally queues a verification email.
 */
final class RegisterUserAction
{
    public function __invoke(RegisterUserData $data): User
    {
        $user = User::query()->create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
        ]);

        if (config('features.email_enabled')) {
            $user->sendEmailVerificationNotification();
        }

        return $user;
    }
}
