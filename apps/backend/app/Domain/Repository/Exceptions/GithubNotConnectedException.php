<?php

declare(strict_types=1);

namespace App\Domain\Repository\Exceptions;

use App\Support\Exceptions\DomainException;

final class GithubNotConnectedException extends DomainException
{
    public function errorCode(): string
    {
        return 'GITHUB_NOT_CONNECTED';
    }

    public function statusCode(): int
    {
        return 422;
    }
}
