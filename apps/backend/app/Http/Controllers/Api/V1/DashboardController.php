<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Dashboard\Actions\GetDashboardSummaryAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\DashboardResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DashboardController extends Controller
{
    public function __invoke(Request $request, GetDashboardSummaryAction $getDashboardSummary): JsonResponse
    {
        return (new DashboardResource($getDashboardSummary($request->user())))->response();
    }
}
