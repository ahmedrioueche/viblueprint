<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Blueprint\Actions\CompareBlueprintVersionsAction;
use App\Domain\Blueprint\Actions\RequestBlueprintGenerationAction;
use App\Domain\Blueprint\Actions\SetBlueprintReferenceAction;
use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Exceptions\BlueprintNotReadyException;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Services\GraphViewBuilder;
use App\Domain\Project\Models\Project;
use App\Http\Controllers\Controller;
use App\Http\Requests\Blueprint\CompareBlueprintVersionsRequest;
use App\Http\Requests\Blueprint\GetBlueprintGraphRequest;
use App\Http\Resources\ArchitectureGraphResource;
use App\Http\Resources\BlueprintComparisonResource;
use App\Http\Resources\BlueprintDetailResource;
use App\Http\Resources\BlueprintStatusResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BlueprintController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        $blueprints = $project->blueprints()->orderByDesc('version')->get();

        return BlueprintStatusResource::collection($blueprints)->response();
    }

    public function compare(
        CompareBlueprintVersionsRequest $request,
        Project $project,
        CompareBlueprintVersionsAction $compareBlueprintVersions,
    ): JsonResponse {
        $comparison = $compareBlueprintVersions(
            $project,
            $request->fromBlueprint(),
            $request->toBlueprint(),
        );

        return (new BlueprintComparisonResource($comparison))->response();
    }

    public function store(
        Request $request,
        Project $project,
        RequestBlueprintGenerationAction $requestGeneration,
    ): JsonResponse {
        $this->authorize('view', $project);
        $this->authorize('create', Blueprint::class);

        $blueprint = $requestGeneration($request->user(), $project);

        return (new BlueprintStatusResource($blueprint))
            ->response()
            ->setStatusCode(202);
    }

    public function show(Blueprint $blueprint): JsonResponse
    {
        $this->authorize('view', $blueprint);

        $blueprint->load([
            'systems' => fn ($query) => $query->with(['progress' => fn ($progress) => $progress->where('user_id', auth()->id())]),
            'dependencies',
        ]);

        return (new BlueprintDetailResource($blueprint))->response();
    }

    public function status(Blueprint $blueprint): JsonResponse
    {
        $this->authorize('view', $blueprint);

        return (new BlueprintStatusResource($blueprint))->response();
    }

    public function graph(
        GetBlueprintGraphRequest $request,
        Blueprint $blueprint,
        GraphViewBuilder $graphViewBuilder,
    ): JsonResponse {
        $this->authorize('view', $blueprint);

        if (in_array($blueprint->status, [BlueprintStatus::Pending, BlueprintStatus::Processing], true)) {
            throw new BlueprintNotReadyException(__('errors.blueprint_not_ready'));
        }

        $graph = $graphViewBuilder->build(
            $blueprint,
            $request->user()->id,
            $request->categoryFilter(),
            $request->progressFilter(),
        );

        return (new ArchitectureGraphResource($graph))->response();
    }

    public function setReference(
        Request $request,
        Blueprint $blueprint,
        SetBlueprintReferenceAction $setBlueprintReference,
    ): JsonResponse {
        $this->authorize('view', $blueprint);

        $blueprint = $setBlueprintReference($blueprint->project, $blueprint);

        return (new BlueprintStatusResource($blueprint))->response();
    }
}
