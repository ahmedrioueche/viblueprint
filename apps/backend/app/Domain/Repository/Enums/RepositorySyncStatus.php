<?php

declare(strict_types=1);

namespace App\Domain\Repository\Enums;

enum RepositorySyncStatus: string
{
    case Pending = 'pending';
    case Syncing = 'syncing';
    case Completed = 'completed';
    case Failed = 'failed';
}
