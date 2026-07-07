<?php

declare(strict_types=1);

namespace App\Domain\Template\Exceptions;

use RuntimeException;

final class UnknownTemplateException extends RuntimeException
{
    public static function forSlug(string $slug): self
    {
        return new self(__('errors.unknown_template', ['slug' => $slug]));
    }
}
