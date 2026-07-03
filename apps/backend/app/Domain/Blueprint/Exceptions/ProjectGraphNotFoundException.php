<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Exceptions;

use App\Support\Exceptions\DomainException;

final class ProjectGraphNotFoundException extends DomainException
{
    public function errorCode(): string
    {
        return 'PROJECT_GRAPH_NOT_FOUND';
    }

    public function statusCode(): int
    {
        return 404;
    }
}
