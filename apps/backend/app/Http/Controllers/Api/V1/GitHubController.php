<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Repository\Actions\CreateGithubAuthorizationUrlAction;
use App\Domain\Repository\Actions\ListGithubRepositoriesAction;
use App\Domain\Repository\Models\UserGithubToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Repository\CreateGithubAuthorizationRequest;
use App\Http\Resources\GithubAuthorizationResource;
use App\Http\Resources\GithubConnectionResource;
use App\Http\Resources\GithubRepositoryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GitHubController extends Controller
{
    public function connection(Request $request): JsonResponse
    {
        $token = UserGithubToken::query()->where('user_id', $request->user()->id)->first();

        return (new GithubConnectionResource([
            'connected' => $token !== null,
            'scopes' => $token?->scopes ?? [],
        ]))->response();
    }

    public function authorizationUrl(
        CreateGithubAuthorizationRequest $request,
        CreateGithubAuthorizationUrlAction $createGithubAuthorizationUrl,
    ): JsonResponse {
        if ($projectId = $request->projectId()) {
            $project = \App\Domain\Project\Models\Project::query()->findOrFail($projectId);
            $this->authorize('update', $project);
        }

        $payload = $createGithubAuthorizationUrl($request->user(), $request->projectId());

        return (new GithubAuthorizationResource($payload))->response();
    }

    public function repositories(Request $request, ListGithubRepositoriesAction $listGithubRepositories): JsonResponse
    {
        return GithubRepositoryResource::collection($listGithubRepositories($request->user()))->response();
    }
}
