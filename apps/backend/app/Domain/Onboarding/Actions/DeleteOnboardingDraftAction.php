<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Actions;

use App\Domain\Onboarding\Enums\OnboardingStatus;
use App\Domain\Onboarding\Exceptions\OnboardingAlreadyCompletedException;
use App\Domain\Onboarding\Services\OnboardingProgressCalculator;
use App\Domain\Project\Enums\ProjectStatus;
use App\Models\User;

/**
 * Deletes the user's onboarding draft so they can start over.
 */
final class DeleteOnboardingDraftAction
{
    public function __construct(
        private readonly OnboardingProgressCalculator $progress,
    ) {}

    public function __invoke(User $user): void
    {
        if ($this->progress->resolveStatus($user) === OnboardingStatus::Completed) {
            throw new OnboardingAlreadyCompletedException(__('errors.onboarding_already_completed'));
        }

        $draft = $this->progress->draftForUser($user);

        $draft?->delete();
    }
}
