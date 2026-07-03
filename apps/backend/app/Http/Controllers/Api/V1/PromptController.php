<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Blueprint\Models\System;
use App\Domain\Prompt\Actions\RequestPromptGenerationAction;
use App\Domain\Prompt\Models\GeneratedPrompt;
use App\Http\Controllers\Controller;
use App\Http\Resources\PromptResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PromptController extends Controller
{
    public function index(Request $request, System $system): JsonResponse
    {
        $this->authorize('view', $system);

        $prompts = $system->prompts()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return PromptResource::collection($prompts)->response();
    }

    public function store(
        Request $request,
        System $system,
        RequestPromptGenerationAction $generatePrompt,
    ): JsonResponse {
        $this->authorize('view', $system);
        $this->authorize('create', GeneratedPrompt::class);

        $prompt = $generatePrompt($request->user(), $system);

        return (new PromptResource($prompt))
            ->response()
            ->setStatusCode(201);
    }
}
