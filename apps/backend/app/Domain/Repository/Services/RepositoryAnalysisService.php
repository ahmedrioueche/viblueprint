<?php

declare(strict_types=1);

namespace App\Domain\Repository\Services;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Repository\Enums\RepoSystemStatus;
use App\Domain\Repository\Models\ProjectRepository;
use App\Support\GitHub\GitHubClient;
use Illuminate\Support\Collection;

/**
 * Heuristic matcher between blueprint systems and repository paths.
 */
final class RepositoryAnalysisService
{
    public function __construct(
        private readonly GitHubClient $gitHubClient,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function analyze(ProjectRepository $repository, Blueprint $blueprint, string $accessToken): array
    {
        $paths = $this->gitHubClient->listTreePaths(
            $accessToken,
            $repository->owner,
            $repository->name,
            $repository->default_branch,
        );

        if (! $blueprint->relationLoaded('systems')) {
            $blueprint->loadMissing('systems');
        }

        /** @var Collection<int, System> $systems */
        $systems = $blueprint->systems->values();
        $analysisSystems = [];

        foreach ($systems as $system) {
            $terms = $this->searchTerms($system);
            $matchedPaths = $this->matchPaths($paths, $terms);
            $matchCount = count($matchedPaths);

            $analysisSystems[(string) $system->id] = [
                'status' => $this->resolveStatus($matchCount, $matchedPaths)->value,
                'matchedPaths' => array_slice($matchedPaths, 0, 8),
                'matchCount' => $matchCount,
            ];
        }

        return [
            'systems' => $analysisSystems,
            'scannedPaths' => count($paths),
            'scannedAt' => now()->toIso8601String(),
        ];
    }

    /**
     * @return list<string>
     */
    private function searchTerms(System $system): array
    {
        $terms = [
            $system->slug,
            ...explode('-', $system->slug),
            ...preg_split('/\s+/', strtolower($system->name)) ?: [],
        ];

        $aliases = [
            'authentication' => ['auth', 'login', 'sanctum', 'oauth'],
            'authorization' => ['policy', 'policies', 'permission', 'role'],
            'api-layer' => ['api', 'routes', 'controller', 'controllers'],
            'database-schema' => ['migration', 'migrations', 'schema', 'database'],
            'data-models' => ['model', 'models', 'eloquent'],
            'stripe-billing' => ['stripe', 'billing', 'subscription', 'cashier'],
            'email-notifications' => ['mail', 'notification', 'mailable'],
            'frontend-app' => ['components', 'pages', 'views', 'src'],
        ];

        if (isset($aliases[$system->slug])) {
            $terms = [...$terms, ...$aliases[$system->slug]];
        }

        return collect($terms)
            ->map(fn (string $term): string => strtolower(trim($term)))
            ->filter(fn (string $term): bool => strlen($term) >= 3)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $paths
     * @param  list<string>  $terms
     * @return list<string>
     */
    private function matchPaths(array $paths, array $terms): array
    {
        $matches = [];

        foreach ($paths as $path) {
            $normalized = strtolower(str_replace(['\\', '_'], ['/', '-'], $path));

            foreach ($terms as $term) {
                if (str_contains($normalized, $term)) {
                    $matches[] = $path;
                    break;
                }
            }
        }

        return array_values(array_unique($matches));
    }

    /**
     * @param  list<string>  $matchedPaths
     */
    private function resolveStatus(int $matchCount, array $matchedPaths): RepoSystemStatus
    {
        if ($matchCount === 0) {
            return RepoSystemStatus::NotStarted;
        }

        $strongMatches = collect($matchedPaths)->filter(function (string $path): bool {
            $normalized = strtolower($path);

            return str_contains($normalized, 'controller')
                || str_contains($normalized, 'routes/')
                || str_contains($normalized, 'migration')
                || str_contains($normalized, 'models/')
                || str_contains($normalized, 'components/');
        })->count();

        if ($matchCount >= 4 || $strongMatches >= 2) {
            return RepoSystemStatus::LikelyDone;
        }

        if ($matchCount >= 1) {
            return RepoSystemStatus::InProgress;
        }

        return RepoSystemStatus::NotStarted;
    }
}
