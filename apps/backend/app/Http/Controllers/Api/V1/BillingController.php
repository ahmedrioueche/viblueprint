<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Actions\ActivateSandboxPlanAction;
use App\Domain\Billing\Actions\CreateCheckoutSessionAction;
use App\Domain\Billing\Services\PlanService;
use App\Http\Controllers\Controller;
use App\Http\Resources\BillingPlanResource;
use App\Http\Resources\CheckoutSessionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BillingController extends Controller
{
    public function show(Request $request, PlanService $planService): JsonResponse
    {
        return (new BillingPlanResource($planService->summary($request->user())))->response();
    }

    public function checkout(Request $request, CreateCheckoutSessionAction $createCheckoutSession): JsonResponse
    {
        $plan = $request->string('plan')->toString();

        return (new CheckoutSessionResource($createCheckoutSession($request->user(), $plan)))->response();
    }

    public function sandboxUpgrade(Request $request, ActivateSandboxPlanAction $activateSandboxPlan): JsonResponse
    {
        $plan = $request->string('plan')->toString();

        $activateSandboxPlan($request->user(), $plan);

        return response()->json(['message' => __('billing.sandbox_upgraded')]);
    }
}
