<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Blueprint\Actions\AutoLayoutGraphAction;
use App\Domain\Blueprint\Actions\GetProjectBuildPlanAction;
use App\Domain\Blueprint\Actions\GetProjectHealthAction;
use App\Domain\Blueprint\Actions\RequestArchitectureReviewAction;
use App\Domain\Blueprint\Actions\ResolveProjectGraphAction;
use App\Domain\Blueprint\Actions\UpdateGraphPositionsAction;
use App\Domain\Project\Actions\CreateProjectAction;
use App\Domain\Project\Actions\DeleteProjectAction;
use App\Domain\Project\Actions\ExportProjectAction;
use App\Domain\Project\Actions\UpdateProjectAction;
use App\Domain\Template\Actions\CreateProjectFromTemplateAction;
use App\Domain\Project\DataTransferObjects\ProjectData;
use App\Domain\Project\Enums\BackendStack;
use App\Domain\Project\Enums\DatabaseStack;
use App\Domain\Project\Enums\FrontendStack;
use App\Domain\Project\Models\Project;
use App\Domain\Project\Queries\ProjectQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Blueprint\GetBlueprintGraphRequest;
use App\Http\Requests\Graph\UpdateGraphPositionsRequest;
use App\Http\Requests\Project\CreateProjectFromTemplateRequest;
use App\Http\Requests\Project\ExportProjectRequest;
use App\Http\Requests\Project\ListProjectsRequest;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ArchitectureGraphResource;
use App\Http\Resources\ArchitectureReviewResource;
use App\Http\Resources\BuildPlanResource;
use App\Http\Resources\MessageResource;
use App\Http\Resources\ProjectCollection;
use App\Http\Resources\ProjectFromTemplateResource;
use App\Http\Resources\ProjectHealthResource;
use App\Http\Resources\ProjectResource;
use App\Support\StackFeatureNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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

    public function fromTemplate(
        CreateProjectFromTemplateRequest $request,
        CreateProjectFromTemplateAction $createProjectFromTemplate,
    ): JsonResponse {
        $result = $createProjectFromTemplate(
            $request->user(),
            $request->templateSlug(),
            $request->overrides(),
        );

        return (new ProjectFromTemplateResource($result))
            ->response()
            ->setStatusCode(202);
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

    public function updateGraphPositions(
        UpdateGraphPositionsRequest $request,
        Project $project,
        UpdateGraphPositionsAction $updateGraphPositions,
    ): JsonResponse {
        $this->authorize('update', $project);

        $updateGraphPositions($request->user(), $project, $request->positions());

        return (new MessageResource([
            'message' => __('graph.positions_saved'),
        ]))->response();
    }

    public function autoLayoutGraph(
        Request $request,
        Project $project,
        AutoLayoutGraphAction $autoLayoutGraph,
        ResolveProjectGraphAction $resolveProjectGraph,
    ): JsonResponse {
        $this->authorize('update', $project);

        $autoLayoutGraph($project);

        $graph = $resolveProjectGraph(
            $request->user(),
            $project,
            null,
            null,
        );

        return (new ArchitectureGraphResource($graph))->response();
    }

    public function buildPlan(
        Request $request,
        Project $project,
        GetProjectBuildPlanAction $getProjectBuildPlan,
    ): JsonResponse {
        $this->authorize('view', $project);

        $plan = $getProjectBuildPlan($request->user(), $project);

        return (new BuildPlanResource($plan))->response();
    }

    public function health(
        Request $request,
        Project $project,
        GetProjectHealthAction $getProjectHealth,
    ): JsonResponse {
        $this->authorize('view', $project);

        $health = $getProjectHealth($request->user(), $project);

        return (new ProjectHealthResource($health))->response();
    }

    public function export(
        ExportProjectRequest $request,
        Project $project,
        ExportProjectAction $exportProject,
    ): Response {
        return $exportProject($request->user(), $project, $request->exportFormat());
    }

    public function architectureReview(
        Request $request,
        Project $project,
        RequestArchitectureReviewAction $requestArchitectureReview,
    ): JsonResponse {
        $this->authorize('view', $project);

        $report = $requestArchitectureReview($request->user(), $project);

        return (new ArchitectureReviewResource($report))->response();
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
