<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Enums;

enum OnboardingStatus: string
{
    case Required = 'required';
    case InProgress = 'in_progress';
    case Completed = 'completed';
}
