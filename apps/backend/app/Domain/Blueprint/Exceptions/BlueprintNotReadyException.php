<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Exceptions;

use App\Support\Exceptions\DomainException;

final class BlueprintNotReadyException extends DomainException
{
    public function errorCode(): string
    {
        return 'BLUEPRINT_NOT_READY';
    }

    public function statusCode(): int
    {
        return 409;
    }
}
