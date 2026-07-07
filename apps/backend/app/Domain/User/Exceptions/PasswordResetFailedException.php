<?php

declare(strict_types=1);

namespace App\Domain\User\Exceptions;

use App\Support\Exceptions\DomainException;

final class PasswordResetFailedException extends DomainException
{
    public function errorCode(): string
    {
        return 'PASSWORD_RESET_FAILED';
    }

    public function statusCode(): int
    {
        return 422;
    }
}
