<?php

declare(strict_types=1);

namespace App\Domain\Repository\Enums;

enum RepoSystemStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case LikelyDone = 'likely_done';
}
