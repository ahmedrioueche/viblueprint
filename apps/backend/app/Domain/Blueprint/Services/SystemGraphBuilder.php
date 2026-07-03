<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Services;

use App\Domain\Blueprint\Enums\SystemCategory;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;

/**
 * Assigns graph node positions and validates dependency references.
 */
final class SystemGraphBuilder
{
    /**
     * @param  list<array{slug: string, dependsOn?: list<string>}>  $systemDefinitions
     * @return list<array{source_slug: string, target_slug: string, relationship_type: string}>
     */
    public function buildDependencies(array $systemDefinitions): array
    {
        $dependencies = [];
        $slugs = array_column($systemDefinitions, 'slug');

        foreach ($systemDefinitions as $definition) {
            foreach ($definition['dependsOn'] ?? [] as $targetSlug) {
                if (! in_array($targetSlug, $slugs, true)) {
                    continue;
                }

                if ($definition['slug'] === $targetSlug) {
                    continue;
                }

                $dependencies[] = [
                    'source_slug' => $definition['slug'],
                    'target_slug' => $targetSlug,
                    'relationship_type' => 'depends_on',
                ];
            }
        }

        return $dependencies;
    }

    /**
     * @param  list<array{slug: string, category: string}>  $systemDefinitions
     * @return array<string, array{x: float, y: float}>
     */
    public function assignPositions(array $systemDefinitions): array
    {
        $categoryColumns = [
            SystemCategory::Frontend->value => 80,
            SystemCategory::Backend->value => 320,
            SystemCategory::Database->value => 560,
            SystemCategory::Infrastructure->value => 440,
        ];

        $categoryCounts = [];

        $positions = [];

        foreach ($systemDefinitions as $index => $definition) {
            $category = $definition['category'];
            $row = $categoryCounts[$category] ?? 0;
            $categoryCounts[$category] = $row + 1;

            $positions[$definition['slug']] = [
                'x' => (float) ($categoryColumns[$category] ?? 320),
                'y' => (float) (80 + ($row * 120)),
            ];
        }

        return $positions;
    }

    /**
     * @param  array<string, System>  $systemsBySlug
     * @param  list<array{source_slug: string, target_slug: string, relationship_type: string}>  $dependencyDefinitions
     */
    public function persistDependencies(Blueprint $blueprint, array $systemsBySlug, array $dependencyDefinitions): void
    {
        foreach ($dependencyDefinitions as $dependency) {
            $source = $systemsBySlug[$dependency['source_slug']] ?? null;
            $target = $systemsBySlug[$dependency['target_slug']] ?? null;

            if ($source === null || $target === null) {
                continue;
            }

            $blueprint->dependencies()->create([
                'source_system_id' => $source->id,
                'target_system_id' => $target->id,
                'relationship_type' => $dependency['relationship_type'],
            ]);
        }
    }
}
