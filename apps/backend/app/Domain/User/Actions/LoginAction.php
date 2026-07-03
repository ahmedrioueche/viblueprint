<?php

declare(strict_types=1);

namespace App\Domain\User\Actions;

use App\Domain\User\DataTransferObjects\LoginData;
use App\Domain\User\Exceptions\InvalidCredentialsException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Authenticates a user and issues a Sanctum API token.
 */
final class LoginAction
{
    /**
     * @return array{user: User, token: string}
     */
    public function __invoke(LoginData $data): array
    {
        $user = User::query()->where('email', $data->email)->first();

        if ($user === null || ! Hash::check($data->password, $user->password)) {
            throw new InvalidCredentialsException(__('errors.auth_invalid_credentials'));
        }

        $token = $user->createToken('api')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
