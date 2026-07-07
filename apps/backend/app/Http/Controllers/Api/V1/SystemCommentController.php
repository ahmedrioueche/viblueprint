<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Blueprint\Models\System;
use App\Domain\Share\Actions\CreateSystemCommentAction;
use App\Domain\Share\Models\SystemComment;
use App\Http\Controllers\Controller;
use App\Http\Resources\SystemCommentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SystemCommentController extends Controller
{
    public function index(System $system): JsonResponse
    {
        $this->authorize('view', $system);

        $comments = SystemComment::query()
            ->with('user:id,name')
            ->where('system_id', $system->id)
            ->latest()
            ->get();

        return SystemCommentResource::collection($comments)->response();
    }

    public function store(
        Request $request,
        System $system,
        CreateSystemCommentAction $createSystemComment,
    ): JsonResponse {
        $this->authorize('view', $system);

        $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $comment = $createSystemComment(
            $request->user(),
            $system,
            $request->string('body')->toString(),
        );

        $comment->load('user:id,name');

        return (new SystemCommentResource($comment))
            ->response()
            ->setStatusCode(201);
    }
}
