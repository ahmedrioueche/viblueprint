<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Exceptions;

use App\Support\Exceptions\DomainException;
use Throwable;

final class BlueprintGenerationException extends DomainException
{
    public function __construct(
        string $message,
        private readonly string $errorCode = 'BLUEPRINT_GENERATION_FAILED',
        private readonly int $statusCode = 500,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }
}
