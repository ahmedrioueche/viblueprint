<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Onboarding\Actions\CompleteOnboardingAction;
use App\Domain\Onboarding\Actions\DeleteOnboardingDraftAction;
use App\Domain\Onboarding\Actions\GetOnboardingStateAction;
use App\Domain\Onboarding\Actions\SaveOnboardingStepAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\SaveOnboardingStepRequest;
use App\Http\Resources\MessageResource;
use App\Http\Resources\OnboardingCompleteResource;
use App\Http\Resources\OnboardingStateResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class OnboardingController extends Controller
{
    public function show(Request $request, GetOnboardingStateAction $getOnboardingState): JsonResponse
    {
        $state = $getOnboardingState($request->user());

        return (new OnboardingStateResource($state))->response();
    }

    public function update(
        SaveOnboardingStepRequest $request,
        SaveOnboardingStepAction $saveOnboardingStep,
        GetOnboardingStateAction $getOnboardingState,
    ): JsonResponse {
        $saveOnboardingStep(
            $request->user(),
            $request->step(),
            $request->stepPayload(),
        );

        $state = $getOnboardingState($request->user());

        return (new OnboardingStateResource($state))->response();
    }

    public function complete(
        Request $request,
        CompleteOnboardingAction $completeOnboarding,
    ): JsonResponse {
        $result = $completeOnboarding($request->user());

        return (new OnboardingCompleteResource($result))
            ->response()
            ->setStatusCode(202);
    }

    public function destroy(Request $request, DeleteOnboardingDraftAction $deleteOnboardingDraft): Response
    {
        $deleteOnboardingDraft($request->user());

        return response()->noContent();
    }
}
