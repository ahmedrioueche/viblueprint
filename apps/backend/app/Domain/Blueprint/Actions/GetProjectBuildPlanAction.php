<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Actions;

use App\Domain\Blueprint\Queries\ResolveLatestCompletedBlueprintQuery;
use App\Domain\Blueprint\Services\BuildPlanService;
use App\Domain\Project\Models\Project;
use App\Models\User;

/**
 * Returns dependency-aware build order and next system for a project.
 */
final class GetProjectBuildPlanAction
{
    public function __construct(
        private readonly ResolveLatestCompletedBlueprintQuery $resolveLatestCompletedBlueprint,
        private readonly BuildPlanService $buildPlanService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(User $user, Project $project): array
    {
        $blueprint = ($this->resolveLatestCompletedBlueprint)($project);

        return $this->buildPlanService->build($blueprint, $user->id);
    }
}
