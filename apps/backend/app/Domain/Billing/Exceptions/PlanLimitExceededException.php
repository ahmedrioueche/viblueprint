<?php

declare(strict_types=1);

namespace App\Domain\Billing\Exceptions;

use App\Support\Exceptions\DomainException;

final class PlanLimitExceededException extends DomainException
{
    public function __construct(
        string $message,
        private readonly string $errorCodeValue,
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCodeValue;
    }

    public function statusCode(): int
    {
        return 402;
    }
}
