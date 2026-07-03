<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Onboarding\DataTransferObjects\OnboardingStateData;
use Illuminate\Http\Request;

final class OnboardingStateResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var OnboardingStateData $state */
        $state = $this->resource;

        return [
            'status' => $state->status->value,
            'currentStep' => $state->currentStep->value,
            'completedSteps' => array_map(
                fn ($step) => $step->value,
                $state->completedSteps,
            ),
            'draftProject' => $state->draftProject !== null
                ? new ProjectResource($state->draftProject)
                : null,
        ];
    }
}
