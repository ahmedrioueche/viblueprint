<?php

declare(strict_types=1);

namespace App\Domain\User\Exceptions;

use App\Support\Exceptions\DomainException;

final class OAuthAuthenticationFailedException extends DomainException
{
    public function errorCode(): string
    {
        return 'OAUTH_AUTHENTICATION_FAILED';
    }

    public function statusCode(): int
    {
        return 422;
    }
}
