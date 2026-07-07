<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Actions;

use App\Domain\Blueprint\Queries\ResolveLatestCompletedBlueprintQuery;
use App\Domain\Blueprint\Services\ArchitectureHealthService;
use App\Domain\Project\Models\Project;
use App\Models\User;

/**
 * Returns rule-based architecture health for a project.
 */
final class GetProjectHealthAction
{
    public function __construct(
        private readonly ResolveLatestCompletedBlueprintQuery $resolveLatestCompletedBlueprint,
        private readonly ArchitectureHealthService $architectureHealthService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(User $user, Project $project): array
    {
        $blueprint = ($this->resolveLatestCompletedBlueprint)($project);
        $assessment = $this->architectureHealthService->assess($project, $blueprint, $user->id);

        return [
            'projectId' => $project->id,
            'blueprintId' => $blueprint->id,
            'version' => $blueprint->version,
            ...$assessment,
        ];
    }
}
