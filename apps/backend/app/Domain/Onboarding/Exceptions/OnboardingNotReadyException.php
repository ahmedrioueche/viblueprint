<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Exceptions;

use App\Support\Exceptions\DomainException;

final class OnboardingNotReadyException extends DomainException
{
    public function errorCode(): string
    {
        return 'ONBOARDING_NOT_READY';
    }

    public function statusCode(): int
    {
        return 422;
    }
}
