<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Onboarding\Actions\GetStackOptionsAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\StackOptionsResource;
use Illuminate\Http\JsonResponse;

final class StackController extends Controller
{
    public function __invoke(GetStackOptionsAction $getStackOptions): JsonResponse
    {
        return (new StackOptionsResource($getStackOptions()))->response();
    }
}
