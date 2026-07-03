<?php

declare(strict_types=1);

namespace App\Domain\User\DataTransferObjects;

final readonly class RegisterUserData
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
    ) {}
}
