<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Project\Models\Project;
use App\Domain\Repository\Actions\LinkProjectRepositoryAction;
use App\Domain\Repository\Actions\RequestRepositorySyncAction;
use App\Domain\Repository\Actions\UnlinkProjectRepositoryAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Repository\LinkProjectRepositoryRequest;
use App\Http\Resources\ProjectRepositoryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class ProjectRepositoryController extends Controller
{
    public function show(Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        $repository = $project->repository;

        if ($repository === null) {
            return response()->json([
                'data' => null,
                'meta' => (object) [],
                'links' => (object) [],
            ]);
        }

        return (new ProjectRepositoryResource($repository))->response();
    }

    public function store(
        LinkProjectRepositoryRequest $request,
        Project $project,
        LinkProjectRepositoryAction $linkProjectRepository,
    ): JsonResponse {
        $this->authorize('update', $project);

        $repository = $linkProjectRepository(
            $request->user(),
            $project,
            $request->owner(),
            $request->repositoryName(),
        );

        return (new ProjectRepositoryResource($repository))
            ->response()
            ->setStatusCode(202);
    }

    public function sync(
        Project $project,
        RequestRepositorySyncAction $requestRepositorySync,
    ): JsonResponse {
        $this->authorize('update', $project);

        $repository = $project->repository;

        abort_if($repository === null, 404);

        $repository = $requestRepositorySync($repository);

        return (new ProjectRepositoryResource($repository))
            ->response()
            ->setStatusCode(202);
    }

    public function destroy(
        Project $project,
        UnlinkProjectRepositoryAction $unlinkProjectRepository,
    ): Response {
        $this->authorize('update', $project);

        $unlinkProjectRepository($project);

        return response()->noContent();
    }
}
