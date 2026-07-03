<?php

declare(strict_types=1);

namespace App\Domain\Project\Enums;

enum BackendStack: string
{
    case Node = 'node';
    case Nestjs = 'nestjs';
    case Laravel = 'laravel';
}
