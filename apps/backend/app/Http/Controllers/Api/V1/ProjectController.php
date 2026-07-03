<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Blueprint\Actions\ResolveProjectGraphAction;
use App\Domain\Project\Actions\CreateProjectAction;
use App\Domain\Project\Actions\DeleteProjectAction;
use App\Domain\Project\Actions\UpdateProjectAction;
use App\Domain\Project\DataTransferObjects\ProjectData;
use App\Domain\Project\Enums\BackendStack;
use App\Domain\Project\Enums\DatabaseStack;
use App\Domain\Project\Enums\FrontendStack;
use App\Domain\Project\Models\Project;
use App\Domain\Project\Queries\ProjectQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Blueprint\GetBlueprintGraphRequest;
use App\Http\Requests\Project\ListProjectsRequest;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ArchitectureGraphResource;
use App\Http\Resources\ProjectCollection;
use App\Http\Resources\ProjectResource;
use App\Support\StackFeatureNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;

final class ProjectController extends Controller
{
    public function index(ListProjectsRequest $request, ProjectQuery $projectQuery): ProjectCollection
    {
        $projects = $projectQuery->paginateForUser(
            user: $request->user(),
            filters: $request->filters(),
            sort: $request->sort(),
            perPage: $request->perPage(),
        );

        return new ProjectCollection($projects);
    }

    public function store(StoreProjectRequest $request, CreateProjectAction $createProject): JsonResponse
    {
        $project = $createProject(
            $request->user(),
            $this->projectDataFromRequest($request),
        );

        return (new ProjectResource($project))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        return (new ProjectResource($project))->response();
    }

    public function update(UpdateProjectRequest $request, Project $project, UpdateProjectAction $updateProject): JsonResponse
    {
        $project = $updateProject($project, $this->projectDataFromRequest($request));

        return (new ProjectResource($project))->response();
    }

    public function destroy(Project $project, DeleteProjectAction $deleteProject): Response
    {
        $this->authorize('delete', $project);

        $deleteProject($project);

        return response()->noContent();
    }

    public function graph(
        GetBlueprintGraphRequest $request,
        Project $project,
        ResolveProjectGraphAction $resolveProjectGraph,
    ): JsonResponse {
        $this->authorize('view', $project);

        $graph = $resolveProjectGraph(
            $request->user(),
            $project,
            $request->categoryFilter(),
            $request->progressFilter(),
        );

        return (new ArchitectureGraphResource($graph))->response();
    }

    private function projectDataFromRequest(StoreProjectRequest|UpdateProjectRequest $request): ProjectData
    {
        return new ProjectData(
            name: $request->string('name')->toString(),
            description: $request->string('description')->toString(),
            frontendStack: FrontendStack::from($request->string('frontend_stack')->toString()),
            backendStack: BackendStack::from($request->string('backend_stack')->toString()),
            databaseStack: DatabaseStack::from($request->string('database_stack')->toString()),
            optionalFeatures: StackFeatureNormalizer::normalize(
                $request->input('optional_features', []),
            ),
        );
    }
}
