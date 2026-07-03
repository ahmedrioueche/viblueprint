<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Onboarding\Actions\GetOnboardingStateAction;
use Illuminate\Http\Request;

final class UserResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $onboardingState = app(GetOnboardingStateAction::class)($this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'emailVerifiedAt' => $this->email_verified_at?->toIso8601String(),
            'onboardingStatus' => $onboardingState->status->value,
        ];
    }
}
