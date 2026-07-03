<?php

declare(strict_types=1);

namespace App\Domain\Project\Enums;

enum ProjectStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
}
