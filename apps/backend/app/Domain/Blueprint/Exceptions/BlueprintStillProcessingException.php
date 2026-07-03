<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Exceptions;

use App\Support\Exceptions\DomainException;

final class BlueprintStillProcessingException extends DomainException
{
    public function errorCode(): string
    {
        return 'BLUEPRINT_STILL_PROCESSING';
    }

    public function statusCode(): int
    {
        return 409;
    }
}
