<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Actions;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Jobs\GenerateBlueprintJob;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Project\Models\Project;
use App\Models\User;

/**
 * Creates a new blueprint version and queues generation.
 */
final class RequestBlueprintGenerationAction
{
    public function __invoke(User $user, Project $project): Blueprint
    {
        $version = (int) Blueprint::query()
            ->where('project_id', $project->id)
            ->max('version') + 1;

        $blueprint = Blueprint::query()->create([
            'project_id' => $project->id,
            'version' => $version,
            'status' => BlueprintStatus::Pending,
        ]);

        GenerateBlueprintJob::dispatch($blueprint->id);

        return $blueprint;
    }
}
