<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Actions;

use App\Domain\Onboarding\Enums\OnboardingStatus;
use App\Domain\Onboarding\Enums\OnboardingStep;
use App\Domain\Onboarding\Exceptions\OnboardingAlreadyCompletedException;
use App\Domain\Onboarding\Services\OnboardingProgressCalculator;
use App\Domain\Project\Enums\BackendStack;
use App\Domain\Project\Enums\DatabaseStack;
use App\Domain\Project\Enums\FrontendStack;
use App\Domain\Project\Enums\ProjectStatus;
use App\Domain\Project\Models\Project;
use App\Models\User;
use App\Support\StackFeatureNormalizer;

/**
 * Saves a single onboarding wizard step to the user's draft project.
 */
final class SaveOnboardingStepAction
{
    public function __construct(
        private readonly OnboardingProgressCalculator $progress,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __invoke(User $user, OnboardingStep $step, array $payload): Project
    {
        if ($this->progress->resolveStatus($user) === OnboardingStatus::Completed) {
            throw new OnboardingAlreadyCompletedException(__('errors.onboarding_already_completed'));
        }

        $draft = $this->progress->draftForUser($user);

        if ($draft === null) {
            $draft = Project::query()->create([
                'user_id' => $user->id,
                'status' => ProjectStatus::Draft,
                'name' => '',
                'description' => null,
                'optional_features' => null,
            ]);
        }

        $attributes = match ($step) {
            OnboardingStep::Basics => [
                'name' => (string) $payload['name'],
                'description' => isset($payload['description']) ? (string) $payload['description'] : $draft->description,
            ],
            OnboardingStep::Stacks => [
                'frontend_stack' => FrontendStack::from((string) $payload['frontend_stack']),
                'backend_stack' => BackendStack::from((string) $payload['backend_stack']),
                'database_stack' => DatabaseStack::from((string) $payload['database_stack']),
            ],
            OnboardingStep::Features => [
                'optional_features' => StackFeatureNormalizer::normalize(
                    is_array($payload['optional_features'] ?? null) ? $payload['optional_features'] : [],
                ),
            ],
            OnboardingStep::Review => [],
        };

        if ($attributes !== []) {
            $draft->update($attributes);
        }

        return $draft->fresh();
    }
}
