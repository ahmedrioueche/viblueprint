<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Services;

use App\Domain\Onboarding\Enums\OnboardingStatus;
use App\Domain\Onboarding\Enums\OnboardingStep;
use App\Domain\Project\Enums\ProjectStatus;
use App\Domain\Project\Models\Project;
use App\Models\User;

final class OnboardingProgressCalculator
{
    /**
     * @return list<OnboardingStep>
     */
    public function completedSteps(?Project $draft): array
    {
        if ($draft === null) {
            return [];
        }

        $completed = [];

        if ($this->hasBasics($draft)) {
            $completed[] = OnboardingStep::Basics;
        }

        if ($this->hasStacks($draft)) {
            $completed[] = OnboardingStep::Stacks;
        }

        if ($this->hasFeatures($draft)) {
            $completed[] = OnboardingStep::Features;
        }

        return $completed;
    }

    public function currentStep(?Project $draft): OnboardingStep
    {
        if ($draft === null || ! $this->hasBasics($draft)) {
            return OnboardingStep::Basics;
        }

        if (! $this->hasStacks($draft)) {
            return OnboardingStep::Stacks;
        }

        if (! $this->hasFeatures($draft)) {
            return OnboardingStep::Features;
        }

        return OnboardingStep::Review;
    }

    public function resolveStatus(User $user): OnboardingStatus
    {
        if (Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Active)
            ->exists()) {
            return OnboardingStatus::Completed;
        }

        if (Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Draft)
            ->exists()) {
            return OnboardingStatus::InProgress;
        }

        return OnboardingStatus::Required;
    }

    public function draftForUser(User $user): ?Project
    {
        return Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Draft)
            ->first();
    }

    public function hasBasics(Project $draft): bool
    {
        return trim($draft->name) !== '';
    }

    public function hasStacks(Project $draft): bool
    {
        return $draft->frontend_stack !== null
            && $draft->backend_stack !== null
            && $draft->database_stack !== null;
    }

    public function hasFeatures(Project $draft): bool
    {
        return $draft->optional_features !== null;
    }

    public function isReadyToComplete(Project $draft): bool
    {
        return $this->hasBasics($draft)
            && filled($draft->description)
            && $this->hasStacks($draft);
    }
}
