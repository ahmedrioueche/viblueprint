<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Actions;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Enums\SystemCategory;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Services\SystemGraphBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Persists AI-generated systems and dependency graph for a blueprint.
 */
final class PersistBlueprintSystemsAction
{
    public function __construct(
        private readonly SystemGraphBuilder $graphBuilder,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $systemDefinitions
     */
    public function __invoke(Blueprint $blueprint, array $systemDefinitions): void
    {
        DB::transaction(function () use ($blueprint, $systemDefinitions): void {
            $blueprint->systems()->delete();
            $blueprint->dependencies()->delete();

            $positions = $this->graphBuilder->assignPositions($systemDefinitions);
            $systemsBySlug = [];

            foreach ($systemDefinitions as $index => $definition) {
                $slug = (string) $definition['slug'];
                $position = $positions[$slug] ?? ['x' => 0.0, 'y' => 0.0];

                $systemsBySlug[$slug] = $blueprint->systems()->create([
                    'slug' => $slug,
                    'name' => (string) $definition['name'],
                    'category' => SystemCategory::from((string) $definition['category']),
                    'position_x' => $position['x'],
                    'position_y' => $position['y'],
                    'what' => (string) ($definition['what'] ?? ''),
                    'why' => (string) ($definition['why'] ?? ''),
                    'when' => (string) ($definition['when'] ?? ''),
                    'connections' => (string) ($definition['connections'] ?? ''),
                    'implementation' => (string) ($definition['implementation'] ?? ''),
                    'sort_order' => $index + 1,
                ]);
            }

            $dependencyDefinitions = $this->graphBuilder->buildDependencies($systemDefinitions);
            $this->graphBuilder->persistDependencies($blueprint, $systemsBySlug, $dependencyDefinitions);
        });
    }
}
