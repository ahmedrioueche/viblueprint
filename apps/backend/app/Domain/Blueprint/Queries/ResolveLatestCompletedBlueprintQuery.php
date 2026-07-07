<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Queries;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Exceptions\BlueprintNotReadyException;
use App\Domain\Blueprint\Exceptions\ProjectGraphNotFoundException;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Project\Models\Project;

/**
 * Resolves the latest completed blueprint for export and build-plan flows.
 */
final class ResolveLatestCompletedBlueprintQuery
{
    public function __invoke(Project $project): Blueprint
    {
        $latestCompleted = Blueprint::query()
            ->where('project_id', $project->id)
            ->where('status', BlueprintStatus::Completed)
            ->orderByDesc('version')
            ->first();

        if ($latestCompleted !== null) {
            return $latestCompleted;
        }

        $latestBlueprint = Blueprint::query()
            ->where('project_id', $project->id)
            ->orderByDesc('version')
            ->first();

        if ($latestBlueprint === null) {
            throw new ProjectGraphNotFoundException(__('errors.project_graph_not_found'));
        }

        if (in_array($latestBlueprint->status, [BlueprintStatus::Pending, BlueprintStatus::Processing], true)) {
            throw new BlueprintNotReadyException(__('errors.blueprint_not_ready'));
        }

        throw new ProjectGraphNotFoundException(__('errors.project_graph_not_found'));
    }
}
