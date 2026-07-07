<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Share\Actions\CreateProjectInvitationAction;
use App\Domain\Share\Actions\CreateProjectShareLinkAction;
use App\Domain\Project\Models\Project;
use App\Domain\Share\Models\ProjectInvitation;
use App\Domain\Share\Models\ProjectShareLink;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectInvitationResource;
use App\Http\Resources\ProjectShareLinkResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class ProjectShareController extends Controller
{
    public function indexShareLinks(Request $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);

        $links = ProjectShareLink::query()
            ->where('project_id', $project->id)
            ->latest()
            ->get();

        return ProjectShareLinkResource::collection($links)->response();
    }

    public function storeShareLink(
        Request $request,
        Project $project,
        CreateProjectShareLinkAction $createProjectShareLink,
    ): JsonResponse {
        $this->authorize('update', $project);

        $link = $createProjectShareLink(
            $request->user(),
            $project,
            $request->integer('expiresInDays') ?: null,
        );

        return (new ProjectShareLinkResource($link))
            ->response()
            ->setStatusCode(201);
    }

    public function destroyShareLink(Project $project, ProjectShareLink $shareLink): Response
    {
        $this->authorize('update', $project);

        if ($shareLink->project_id !== $project->id) {
            abort(404);
        }

        $shareLink->update(['revoked_at' => now()]);

        return response()->noContent();
    }

    public function indexInvitations(Request $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);

        $invitations = ProjectInvitation::query()
            ->where('project_id', $project->id)
            ->latest()
            ->get();

        return ProjectInvitationResource::collection($invitations)->response();
    }

    public function storeInvitation(
        Request $request,
        Project $project,
        CreateProjectInvitationAction $createProjectInvitation,
    ): JsonResponse {
        $this->authorize('update', $project);

        $request->validate([
            'email' => ['required', 'email'],
            'role' => ['sometimes', 'in:viewer,editor'],
        ]);

        $invitation = $createProjectInvitation(
            $request->user(),
            $project,
            $request->string('email')->toString(),
            $request->string('role', 'viewer')->toString(),
        );

        return (new ProjectInvitationResource($invitation))
            ->response()
            ->setStatusCode(201);
    }
}
