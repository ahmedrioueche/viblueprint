<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Actions;

use App\Domain\Onboarding\DataTransferObjects\OnboardingStateData;
use App\Domain\Onboarding\Services\OnboardingProgressCalculator;
use App\Models\User;

/**
 * Resolves the current onboarding state for an authenticated user.
 */
final class GetOnboardingStateAction
{
    public function __construct(
        private readonly OnboardingProgressCalculator $progress,
    ) {}

    public function __invoke(User $user): OnboardingStateData
    {
        $status = $this->progress->resolveStatus($user);
        $draft = $this->progress->draftForUser($user);

        return new OnboardingStateData(
            status: $status,
            currentStep: $this->progress->currentStep($draft),
            completedSteps: $this->progress->completedSteps($draft),
            draftProject: $draft,
        );
    }
}
