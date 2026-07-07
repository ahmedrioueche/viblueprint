<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Actions;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Exceptions\ProjectGraphNotFoundException;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Services\GraphViewBuilder;
use App\Domain\Repository\Services\RepositoryGraphOverlayService;
use App\Domain\Project\Models\Project;
use App\Models\User;

/**
 * Resolves the architecture graph entry point for a project.
 */
final class ResolveProjectGraphAction
{
    public function __construct(
        private readonly GraphViewBuilder $graphViewBuilder,
        private readonly RepositoryGraphOverlayService $repositoryGraphOverlayService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(
        User $user,
        Project $project,
        ?string $categoryFilter = null,
        ?string $progressFilter = null,
    ): array {
        $project->loadMissing('repository');
        $repoOverlay = $this->repositoryGraphOverlayService->overlayForRepository($project->repository);

        $latestCompleted = Blueprint::query()
            ->where('project_id', $project->id)
            ->where('status', BlueprintStatus::Completed)
            ->orderByDesc('version')
            ->first();

        if ($latestCompleted !== null) {
            return $this->graphViewBuilder->build(
                $latestCompleted,
                $user->id,
                $categoryFilter,
                $progressFilter,
                $repoOverlay,
            );
        }

        $latestBlueprint = Blueprint::query()
            ->where('project_id', $project->id)
            ->orderByDesc('version')
            ->first();

        if ($latestBlueprint === null) {
            throw new ProjectGraphNotFoundException(__('errors.project_graph_not_found'));
        }

        if (in_array($latestBlueprint->status, [BlueprintStatus::Pending, BlueprintStatus::Processing], true)) {
            return $this->graphViewBuilder->generatingPayload($latestBlueprint);
        }

        if ($latestBlueprint->status === BlueprintStatus::Failed) {
            return $this->graphViewBuilder->build($latestBlueprint, $user->id, $categoryFilter, $progressFilter, $repoOverlay);
        }

        return $this->graphViewBuilder->build($latestBlueprint, $user->id, $categoryFilter, $progressFilter, $repoOverlay);
    }
}
