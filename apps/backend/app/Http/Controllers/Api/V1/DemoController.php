<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Demo\Services\DemoBlueprintService;
use App\Http\Controllers\Controller;
use App\Http\Resources\DemoBlueprintResource;
use Illuminate\Http\JsonResponse;

final class DemoController extends Controller
{
    public function show(DemoBlueprintService $demoBlueprintService): JsonResponse
    {
        return (new DemoBlueprintResource([
            'project' => $demoBlueprintService->project(),
            'graph' => $demoBlueprintService->graph(),
            'systems' => $demoBlueprintService->systems(),
        ]))->response();
    }
}
