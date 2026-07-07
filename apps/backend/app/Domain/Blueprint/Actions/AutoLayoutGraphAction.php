<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Actions;

use App\Domain\Blueprint\Queries\ResolveLatestCompletedBlueprintQuery;
use App\Domain\Blueprint\Services\SystemGraphBuilder;
use App\Domain\Project\Models\Project;
use Illuminate\Support\Facades\DB;

/**
 * Recomputes and persists dependency-aware node positions for a project graph.
 */
final class AutoLayoutGraphAction
{
    public function __construct(
        private readonly ResolveLatestCompletedBlueprintQuery $resolveLatestCompletedBlueprint,
        private readonly SystemGraphBuilder $graphBuilder,
    ) {}

    public function __invoke(Project $project): void
    {
        $blueprint = ($this->resolveLatestCompletedBlueprint)($project);
        $positions = $this->graphBuilder->assignPositionsFromBlueprint($blueprint);

        DB::transaction(function () use ($blueprint, $positions): void {
            foreach ($blueprint->systems as $system) {
                $position = $positions[$system->slug] ?? ['x' => 0.0, 'y' => 0.0];

                $system->update([
                    'position_x' => $position['x'],
                    'position_y' => $position['y'],
                ]);
            }
        });
    }
}
