<?php

declare(strict_types=1);

namespace App\Domain\Project\Actions;

use App\Domain\Project\Models\Project;

/**
 * Soft-deletes a project.
 */
final class DeleteProjectAction
{
    public function __invoke(Project $project): void
    {
        $project->delete();
    }
}
