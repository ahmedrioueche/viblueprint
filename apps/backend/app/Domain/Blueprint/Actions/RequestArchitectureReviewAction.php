<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Actions;

use App\Domain\Blueprint\Services\ArchitectureReviewService;
use App\Domain\Billing\Services\PlanService;
use App\Domain\Project\Models\Project;
use App\Models\User;

final class RequestArchitectureReviewAction
{
    public function __construct(
        private readonly PlanService $planService,
        private readonly ArchitectureReviewService $architectureReviewService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(User $user, Project $project): array
    {
        $this->planService->assertFeature($user, 'architecture_review');

        return $this->architectureReviewService->review($project, $user->id);
    }
}
