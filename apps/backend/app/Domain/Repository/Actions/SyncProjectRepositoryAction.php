<?php

declare(strict_types=1);

namespace App\Domain\Repository\Actions;

use App\Domain\Blueprint\Queries\ResolveLatestCompletedBlueprintQuery;
use App\Domain\Repository\Enums\RepositorySyncStatus;
use App\Domain\Repository\Models\ProjectRepository;
use App\Domain\Repository\Services\RepositoryAnalysisService;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Scans a linked repository and stores heuristic system overlays.
 */
final class SyncProjectRepositoryAction
{
    public function __construct(
        private readonly ResolveLatestCompletedBlueprintQuery $resolveLatestCompletedBlueprint,
        private readonly ResolveGithubTokenAction $resolveGithubToken,
        private readonly RepositoryAnalysisService $repositoryAnalysisService,
    ) {}

    public function __invoke(ProjectRepository $repository): ProjectRepository
    {
        $repository->loadMissing('project.user');
        $repository->update([
            'sync_status' => RepositorySyncStatus::Syncing,
            'sync_message' => null,
        ]);

        try {
            $token = ($this->resolveGithubToken)($repository->project->user);
            $blueprint = ($this->resolveLatestCompletedBlueprint)($repository->project);
            $analysis = $this->repositoryAnalysisService->analyze(
                $repository,
                $blueprint,
                $token->access_token,
            );

            $repository->update([
                'sync_status' => RepositorySyncStatus::Completed,
                'sync_message' => null,
                'last_synced_at' => now(),
                'analysis' => $analysis,
            ]);
        } catch (Throwable $exception) {
            Log::warning('repository.sync_failed', [
                'project_repository_id' => $repository->id,
                'message' => $exception->getMessage(),
            ]);

            $repository->update([
                'sync_status' => RepositorySyncStatus::Failed,
                'sync_message' => $exception->getMessage(),
            ]);
        }

        return $repository->fresh();
    }
}
