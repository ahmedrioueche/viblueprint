<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Enums;

enum DependencyType: string
{
    case DependsOn = 'depends_on';
    case CommunicatesWith = 'communicates_with';
    case Extends = 'extends';
}
