<?php

declare(strict_types=1);

namespace App\Domain\Project\Services;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Blueprint\Models\SystemDependency;
use App\Domain\Blueprint\Queries\ResolveLatestCompletedBlueprintQuery;
use App\Domain\Blueprint\Services\BuildPlanService;
use App\Domain\Project\DataTransferObjects\ProjectExportData;
use App\Domain\Project\Models\Project;
use App\Domain\Prompt\Models\GeneratedPrompt;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Loads export-ready project data from the latest completed blueprint.
 */
final class ProjectExportDataBuilder
{
    public function __construct(
        private readonly ResolveLatestCompletedBlueprintQuery $resolveLatestCompletedBlueprint,
        private readonly BuildPlanService $buildPlanService,
    ) {}

    public function build(User $user, Project $project): ProjectExportData
    {
        $blueprint = ($this->resolveLatestCompletedBlueprint)($project);

        $buildPlan = $this->buildPlanService->build($blueprint, $user->id);

        $blueprint->load([
            'systems' => fn ($query) => $query->orderBy('sort_order'),
            'dependencies',
            'project',
        ]);

        $orderedIds = collect($buildPlan['orderedSystems'])->pluck('id')->all();

        /** @var Collection<int, System> $orderedSystems */
        $orderedSystems = $blueprint->systems
            ->sortBy(fn (System $system): int => array_search($system->id, $orderedIds, true) ?: PHP_INT_MAX)
            ->values();

        $promptsBySystemId = GeneratedPrompt::query()
            ->where('user_id', $user->id)
            ->whereIn('system_id', $orderedSystems->pluck('id'))
            ->orderByDesc('created_at')
            ->get()
            ->unique('system_id')
            ->mapWithKeys(fn (GeneratedPrompt $prompt): array => [$prompt->system_id => $prompt->content])
            ->all();

        $dependencies = $blueprint->dependencies
            ->map(fn (SystemDependency $dependency): array => [
                'id' => $dependency->id,
                'sourceSystemId' => $dependency->source_system_id,
                'targetSystemId' => $dependency->target_system_id,
                'relationshipType' => $dependency->relationship_type->value,
            ])
            ->values()
            ->all();

        return new ProjectExportData(
            project: $project,
            blueprint: $blueprint,
            orderedSystems: $orderedSystems,
            dependencies: $dependencies,
            promptsBySystemId: $promptsBySystemId,
        );
    }
}
