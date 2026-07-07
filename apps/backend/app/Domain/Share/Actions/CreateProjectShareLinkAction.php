<?php

declare(strict_types=1);

namespace App\Domain\Share\Actions;

use App\Domain\Billing\Services\PlanService;
use App\Domain\Project\Models\Project;
use App\Domain\Share\Models\ProjectShareLink;
use App\Models\User;
use Illuminate\Support\Str;

final class CreateProjectShareLinkAction
{
    public function __construct(
        private readonly PlanService $planService,
    ) {}

    public function __invoke(User $user, Project $project, ?int $expiresInDays = null): ProjectShareLink
    {
        $this->planService->assertFeature($user, 'share_links');

        return ProjectShareLink::query()->create([
            'project_id' => $project->id,
            'created_by' => $user->id,
            'token' => Str::random(48),
            'expires_at' => $expiresInDays !== null ? now()->addDays($expiresInDays) : null,
        ]);
    }
}
