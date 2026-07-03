<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Exceptions;

use App\Support\Exceptions\DomainException;

final class OnboardingAlreadyCompletedException extends DomainException
{
    public function errorCode(): string
    {
        return 'ONBOARDING_ALREADY_COMPLETED';
    }

    public function statusCode(): int
    {
        return 409;
    }
}
