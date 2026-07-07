<?php

declare(strict_types=1);

namespace App\Domain\User\Exceptions;

use App\Support\Exceptions\DomainException;

final class EmailFeatureDisabledException extends DomainException
{
    public function errorCode(): string
    {
        return 'EMAIL_FEATURE_DISABLED';
    }

    public function statusCode(): int
    {
        return 404;
    }
}
