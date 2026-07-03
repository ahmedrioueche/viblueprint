<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Blueprint\Models\System;
use App\Domain\Blueprint\Services\SystemDetailBuilder;
use App\Domain\Progress\Actions\UpdateSystemProgressAction;
use App\Domain\Progress\Enums\SystemProgressStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\System\UpdateSystemProgressRequest;
use App\Http\Resources\SystemDetailResource;
use Illuminate\Http\JsonResponse;

final class SystemController extends Controller
{
    public function show(System $system, SystemDetailBuilder $detailBuilder): JsonResponse
    {
        $this->authorize('view', $system);

        return (new SystemDetailResource($detailBuilder->enrich($system)))->response();
    }

    public function updateProgress(
        UpdateSystemProgressRequest $request,
        System $system,
        UpdateSystemProgressAction $updateProgress,
        SystemDetailBuilder $detailBuilder,
    ): JsonResponse {
        $updateProgress(
            $request->user(),
            $system,
            SystemProgressStatus::from($request->string('status')->toString()),
            $request->input('notes'),
        );

        $system->refresh();

        return (new SystemDetailResource($detailBuilder->enrich($system)))->response();
    }
}
