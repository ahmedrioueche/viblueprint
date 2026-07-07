<?php

declare(strict_types=1);

namespace App\Domain\Project\Actions;

use App\Domain\Billing\Services\PlanService;
use App\Domain\Project\DataTransferObjects\ProjectData;
use App\Domain\Project\Enums\ProjectStatus;
use App\Domain\Project\Models\Project;
use App\Models\User;

/**
 * Creates a project owned by the authenticated user.
 */
final class CreateProjectAction
{
    public function __construct(
        private readonly PlanService $planService,
    ) {}

    public function __invoke(User $user, ProjectData $data): Project
    {
        $this->planService->assertCanCreateProject($user);

        return Project::query()->create([
            'user_id' => $user->id,
            'status' => ProjectStatus::Active,
            'template_slug' => $data->templateSlug,
            'name' => $data->name,
            'description' => $data->description,
            'frontend_stack' => $data->frontendStack,
            'backend_stack' => $data->backendStack,
            'database_stack' => $data->databaseStack,
            'optional_features' => $data->optionalFeatures,
        ]);
    }
}
