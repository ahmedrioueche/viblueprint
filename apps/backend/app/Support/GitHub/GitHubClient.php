<?php

declare(strict_types=1);

namespace App\Support\GitHub;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal GitHub REST client for repository metadata and tree scans.
 */
final class GitHubClient
{
    private const API_BASE = 'https://api.github.com';

    /**
     * @return list<array<string, mixed>>
     */
    public function listRepositories(string $accessToken, int $page = 1, int $perPage = 100): array
    {
        $response = $this->request($accessToken)
            ->get('/user/repos', [
                'sort' => 'updated',
                'direction' => 'desc',
                'per_page' => $perPage,
                'page' => $page,
            ]);

        $this->ensureSuccess($response, 'Failed to list GitHub repositories.');

        /** @var list<array<string, mixed>> $data */
        $data = $response->json();

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRepository(string $accessToken, string $owner, string $name): array
    {
        $response = $this->request($accessToken)
            ->get("/repos/{$owner}/{$name}");

        $this->ensureSuccess($response, 'Failed to fetch GitHub repository.');

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return $data;
    }

    /**
     * @return list<string>
     */
    public function listTreePaths(string $accessToken, string $owner, string $name, string $branch): array
    {
        $repository = $this->getRepository($accessToken, $owner, $name);
        $treeSha = $repository['default_branch'] === $branch
            ? ($repository['default_branch'] ?? $branch)
            : $branch;

        $refResponse = $this->request($accessToken)
            ->get("/repos/{$owner}/{$name}/git/ref/heads/{$branch}");

        $this->ensureSuccess($refResponse, 'Failed to resolve repository branch.');

        /** @var array<string, mixed> $refData */
        $refData = $refResponse->json();
        $commitSha = (string) data_get($refData, 'object.sha', '');

        if ($commitSha === '') {
            throw new RuntimeException('Repository branch SHA could not be resolved.');
        }

        $treeResponse = $this->request($accessToken)
            ->get("/repos/{$owner}/{$name}/git/trees/{$commitSha}", [
                'recursive' => '1',
            ]);

        $this->ensureSuccess($treeResponse, 'Failed to fetch repository tree.');

        /** @var list<array<string, mixed>> $tree */
        $tree = $treeResponse->json('tree') ?? [];

        return collect($tree)
            ->pluck('path')
            ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
            ->values()
            ->all();
    }

    private function request(string $accessToken): PendingRequest
    {
        return Http::baseUrl(self::API_BASE)
            ->accept('application/vnd.github+json')
            ->withToken($accessToken)
            ->withHeaders([
                'X-GitHub-Api-Version' => '2022-11-28',
            ]);
    }

    private function ensureSuccess(Response $response, string $message): void
    {
        if ($response->successful()) {
            return;
        }

        $detail = (string) ($response->json('message') ?? $response->body());

        throw new RuntimeException(trim($message.' '.$detail));
    }
}
