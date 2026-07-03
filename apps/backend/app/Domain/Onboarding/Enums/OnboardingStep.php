<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Enums;

enum OnboardingStep: string
{
    case Basics = 'basics';
    case Stacks = 'stacks';
    case Features = 'features';
    case Review = 'review';
}
