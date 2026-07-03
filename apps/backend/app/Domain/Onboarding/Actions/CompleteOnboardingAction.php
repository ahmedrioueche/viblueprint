<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Actions;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Actions\RequestBlueprintGenerationAction;
use App\Domain\Onboarding\Enums\OnboardingStatus;
use App\Domain\Onboarding\Exceptions\OnboardingAlreadyCompletedException;
use App\Domain\Onboarding\Exceptions\OnboardingNotReadyException;
use App\Domain\Onboarding\Services\OnboardingProgressCalculator;
use App\Domain\Project\Enums\ProjectStatus;
use App\Models\User;

/**
 * Finalizes onboarding, activates the draft project, and queues blueprint generation.
 */
final class CompleteOnboardingAction
{
    public function __construct(
        private readonly OnboardingProgressCalculator $progress,
        private readonly RequestBlueprintGenerationAction $requestBlueprintGeneration,
    ) {}

    /**
     * @return array{project: \App\Domain\Project\Models\Project, blueprint: Blueprint}
     */
    public function __invoke(User $user): array
    {
        if ($this->progress->resolveStatus($user) === OnboardingStatus::Completed) {
            throw new OnboardingAlreadyCompletedException(__('errors.onboarding_already_completed'));
        }

        $draft = $this->progress->draftForUser($user);

        if ($draft === null || ! $this->progress->isReadyToComplete($draft)) {
            throw new OnboardingNotReadyException(__('errors.onboarding_not_ready'));
        }

        $draft->update([
            'status' => ProjectStatus::Active,
        ]);

        $blueprint = ($this->requestBlueprintGeneration)($user, $draft->fresh());

        return [
            'project' => $draft->fresh(),
            'blueprint' => $blueprint,
        ];
    }
}
