<?php

declare(strict_types=1);

namespace App\Domain\Repository\Actions;

use App\Models\User;
use App\Support\GitHub\GitHubClient;

/**
 * Lists repositories accessible to the user's GitHub token.
 */
final class ListGithubRepositoriesAction
{
    public function __construct(
        private readonly ResolveGithubTokenAction $resolveGithubToken,
        private readonly GitHubClient $gitHubClient,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function __invoke(User $user): array
    {
        $token = ($this->resolveGithubToken)($user);
        $repositories = $this->gitHubClient->listRepositories($token->access_token);

        return collect($repositories)
            ->map(fn (array $repository): array => [
                'id' => (int) $repository['id'],
                'owner' => (string) data_get($repository, 'owner.login'),
                'name' => (string) $repository['name'],
                'fullName' => (string) $repository['full_name'],
                'description' => (string) ($repository['description'] ?? ''),
                'defaultBranch' => (string) ($repository['default_branch'] ?? 'main'),
                'htmlUrl' => (string) $repository['html_url'],
                'private' => (bool) ($repository['private'] ?? false),
                'updatedAt' => (string) ($repository['updated_at'] ?? ''),
            ])
            ->values()
            ->all();
    }
}
