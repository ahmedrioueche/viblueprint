<?php

declare(strict_types=1);

namespace App\Support\Ai\Exceptions;

use App\Support\Exceptions\DomainException;

final class AiProviderException extends DomainException
{
    public function __construct(
        string $message,
        private readonly string $errorCode = 'AI_PROVIDER_ERROR',
        private readonly int $statusCode = 502,
        ?\Throwable $previous = null,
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
