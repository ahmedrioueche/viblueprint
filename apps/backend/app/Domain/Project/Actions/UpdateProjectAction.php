<?php

declare(strict_types=1);

namespace App\Domain\Project\Actions;

use App\Domain\Project\DataTransferObjects\ProjectData;
use App\Domain\Project\Models\Project;

/**
 * Updates an existing project.
 */
final class UpdateProjectAction
{
    public function __invoke(Project $project, ProjectData $data): Project
    {
        $project->update([
            'name' => $data->name,
            'description' => $data->description,
            'frontend_stack' => $data->frontendStack,
            'backend_stack' => $data->backendStack,
            'database_stack' => $data->databaseStack,
            'optional_features' => $data->optionalFeatures,
        ]);

        return $project->fresh();
    }
}
