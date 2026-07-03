<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\DataTransferObjects;

use App\Domain\Onboarding\Enums\OnboardingStatus;
use App\Domain\Onboarding\Enums\OnboardingStep;
use App\Domain\Project\Models\Project;

final readonly class OnboardingStateData
{
    /**
     * @param  list<OnboardingStep>  $completedSteps
     */
    public function __construct(
        public OnboardingStatus $status,
        public OnboardingStep $currentStep,
        public array $completedSteps,
        public ?Project $draftProject,
    ) {}
}
