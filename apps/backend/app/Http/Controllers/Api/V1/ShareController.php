<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Share\Actions\ResolveSharedProjectAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\SharedProjectResource;
use Illuminate\Http\JsonResponse;

final class ShareController extends Controller
{
    public function show(string $token, ResolveSharedProjectAction $resolveSharedProject): JsonResponse
    {
        return (new SharedProjectResource($resolveSharedProject($token)))->response();
    }
}
