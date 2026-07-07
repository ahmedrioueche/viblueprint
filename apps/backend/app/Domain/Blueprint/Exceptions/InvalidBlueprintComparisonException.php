<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Exceptions;

use App\Support\Exceptions\DomainException;

final class InvalidBlueprintComparisonException extends DomainException
{
    public function errorCode(): string
    {
        return 'BLUEPRINT_COMPARISON_INVALID';
    }

    public function statusCode(): int
    {
        return 422;
    }
}
