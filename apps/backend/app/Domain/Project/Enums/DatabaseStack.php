<?php

declare(strict_types=1);

namespace App\Domain\Project\Enums;

enum DatabaseStack: string
{
    case Postgresql = 'postgresql';
    case Mysql = 'mysql';
}
