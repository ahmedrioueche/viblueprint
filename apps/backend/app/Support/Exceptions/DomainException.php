<?php

declare(strict_types=1);

namespace App\Support\Exceptions;

use Exception;

abstract class DomainException extends Exception
{
    abstract public function errorCode(): string;

    public function statusCode(): int
    {
        return 400;
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return [];
    }
}
