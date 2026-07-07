<?php

declare(strict_types=1);

namespace App\Domain\Prompt\Enums;

enum ImplementationPath: string
{
    case Mvp = 'mvp';
    case Production = 'production';
}
