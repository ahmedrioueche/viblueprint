<?php

declare(strict_types=1);

namespace App\Domain\Repository\Actions;

use App\Domain\Project\Models\Project;
use App\Domain\Repository\Enums\RepositorySyncStatus;
use App\Domain\Repository\Jobs\SyncProjectRepositoryJob;
use App\Domain\Repository\Models\ProjectRepository;
use App\Models\User;
use App\Support\GitHub\GitHubClient;

/**
 * Links a GitHub repository to a project and queues analysis.
 */
final class LinkProjectRepositoryAction
{
    public function __construct(
        private readonly ResolveGithubTokenAction $resolveGithubToken,
        private readonly GitHubClient $gitHubClient,
    ) {}

    public function __invoke(User $user, Project $project, string $owner, string $name): ProjectRepository
    {
        $token = ($this->resolveGithubToken)($user);
        $repository = $this->gitHubClient->getRepository($token->access_token, $owner, $name);

        $linked = ProjectRepository::query()->updateOrCreate(
            ['project_id' => $project->id],
            [
                'user_id' => $user->id,
                'github_repo_id' => (int) $repository['id'],
                'owner' => (string) data_get($repository, 'owner.login', $owner),
                'name' => (string) $repository['name'],
                'full_name' => (string) $repository['full_name'],
                'default_branch' => (string) ($repository['default_branch'] ?? 'main'),
                'html_url' => (string) $repository['html_url'],
                'sync_status' => RepositorySyncStatus::Pending,
                'sync_message' => null,
                'analysis' => null,
            ],
        );

        SyncProjectRepositoryJob::dispatch($linked->id);

        return $linked->fresh();
    }
}
