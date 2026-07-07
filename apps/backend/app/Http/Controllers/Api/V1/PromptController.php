<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Blueprint\Models\System;
use App\Domain\Prompt\Actions\RequestPromptGenerationAction;
use App\Domain\Prompt\Models\GeneratedPrompt;
use App\Domain\Progress\Actions\UpdateSystemProgressAction;
use App\Domain\Progress\Enums\SystemProgressStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Prompt\GeneratePromptRequest;
use App\Http\Requests\Prompt\ListPromptsRequest;
use App\Http\Resources\PromptResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PromptController extends Controller
{
    public function index(ListPromptsRequest $request, System $system): JsonResponse
    {
        $this->authorize('view', $system);

        $query = $system->prompts()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at');

        if ($path = $request->pathFilter()) {
            $query->where('implementation_path', $path->value);
        }

        return PromptResource::collection($query->get())->response();
    }

    public function store(
        GeneratePromptRequest $request,
        System $system,
        RequestPromptGenerationAction $generatePrompt,
    ): JsonResponse {
        $this->authorize('view', $system);
        $this->authorize('create', GeneratedPrompt::class);

        $prompt = $generatePrompt($request->user(), $system, $request->implementationPath());

        return (new PromptResource($prompt))
            ->response()
            ->setStatusCode(201);
    }

    public function defer(
        Request $request,
        System $system,
        UpdateSystemProgressAction $updateSystemProgress,
    ): JsonResponse {
        $this->authorize('view', $system);

        $updateSystemProgress(
            $request->user(),
            $system,
            SystemProgressStatus::Deferred,
            'Deferred to a later implementation phase.',
        );

        return response()->json([
            'data' => [
                'systemId' => $system->id,
                'status' => SystemProgressStatus::Deferred->value,
            ],
            'meta' => (object) [],
            'links' => (object) [],
        ]);
    }
}
