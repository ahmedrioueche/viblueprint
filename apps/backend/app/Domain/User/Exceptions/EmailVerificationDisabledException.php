<?php

declare(strict_types=1);

namespace App\Domain\User\Exceptions;

use App\Support\Exceptions\DomainException;

final class EmailVerificationDisabledException extends DomainException
{
    public function errorCode(): string
    {
        return 'EMAIL_VERIFICATION_DISABLED';
    }

    public function statusCode(): int
    {
        return 404;
    }
}
