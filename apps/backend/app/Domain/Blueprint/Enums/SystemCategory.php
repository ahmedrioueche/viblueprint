<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Enums;

enum SystemCategory: string
{
    case Frontend = 'frontend';
    case Backend = 'backend';
    case Database = 'database';
    case Infrastructure = 'infrastructure';
}
