<?php

declare(strict_types=1);

namespace App\Domain\Repository\Actions;

use App\Domain\Repository\Models\UserGithubToken;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Creates a signed OAuth state and authorization URL for GitHub repository access.
 */
final class CreateGithubAuthorizationUrlAction
{
    public function __invoke(User $user, ?int $projectId = null): array
    {
        $state = Str::random(40);

        Cache::put(
            $this->cacheKey($state),
            [
                'user_id' => $user->id,
                'project_id' => $projectId,
            ],
            now()->addMinutes(10),
        );

        $query = http_build_query([
            'state' => $state,
        ]);

        return [
            'authorizationUrl' => url('/auth/github/repos/redirect?'.$query),
            'state' => $state,
        ];
    }

    /**
     * @return array{user_id: int, project_id: ?int}|null
     */
    public function pullState(string $state): ?array
    {
        /** @var array{user_id: int, project_id: ?int}|null $payload */
        $payload = Cache::pull($this->cacheKey($state));

        return $payload;
    }

    private function cacheKey(string $state): string
    {
        return 'github_repo_oauth:'.$state;
    }
}
