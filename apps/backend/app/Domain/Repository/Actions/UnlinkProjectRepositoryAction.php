<?php

declare(strict_types=1);

namespace App\Domain\Repository\Actions;

use App\Domain\Project\Models\Project;
use App\Domain\Repository\Models\ProjectRepository;

/**
 * Removes a linked repository from a project.
 */
final class UnlinkProjectRepositoryAction
{
    public function __invoke(Project $project): void
    {
        ProjectRepository::query()->where('project_id', $project->id)->delete();
    }
}
