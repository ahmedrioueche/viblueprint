<?php

declare(strict_types=1);

namespace App\Domain\Share\Exceptions;

use App\Support\Exceptions\DomainException;

final class ShareLinkInvalidException extends DomainException
{
    public function errorCode(): string
    {
        return 'SHARE_LINK_INVALID';
    }

    public function statusCode(): int
    {
        return 404;
    }
}
