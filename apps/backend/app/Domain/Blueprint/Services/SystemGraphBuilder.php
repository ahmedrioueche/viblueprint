<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Services;

use App\Domain\Blueprint\Enums\DependencyType;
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
     * Dependency-aware layered layout: prerequisites left, dependents right, vertical spread per column.
     *
     * @param  list<array{slug: string, category: string, dependsOn?: list<string>}>  $systemDefinitions
     * @return array<string, array{x: float, y: float}>
     */
    public function assignPositions(array $systemDefinitions): array
    {
        if ($systemDefinitions === []) {
            return [];
        }

        $layout = config('graph.layout', []);
        $nodeWidth = (int) ($layout['node_width'] ?? 220);
        $nodeHeight = (int) ($layout['node_height'] ?? 110);
        $columnGap = (int) ($layout['column_gap'] ?? 100);
        $rowGap = (int) ($layout['row_gap'] ?? 48);
        $startX = (int) ($layout['start_x'] ?? 80);
        $startY = (int) ($layout['start_y'] ?? 80);

        $slugs = array_column($systemDefinitions, 'slug');
        $dependsOn = $this->buildDependsOnMap($systemDefinitions, $slugs);
        $layers = $this->resolveLayers($systemDefinitions, $dependsOn, $slugs);
        $byLayer = $this->groupByLayer($systemDefinitions, $layers);

        $verticalStride = $nodeHeight + $rowGap;
        $horizontalStride = $nodeWidth + $columnGap;
        $maxLayerSize = max(array_map('count', $byLayer) ?: [1]);
        $totalHeight = max(0, ($maxLayerSize - 1) * $verticalStride);

        $positions = [];

        foreach ($byLayer as $layer => $layerSlugs) {
            $layerCount = count($layerSlugs);
            $layerHeight = max(0, ($layerCount - 1) * $verticalStride);
            $yOffset = $startY + (($totalHeight - $layerHeight) / 2);

            foreach ($layerSlugs as $index => $slug) {
                $positions[$slug] = [
                    'x' => (float) ($startX + ($layer * $horizontalStride)),
                    'y' => (float) ($yOffset + ($index * $verticalStride)),
                ];
            }
        }

        return $positions;
    }

    /**
     * Recomputes layout positions for an existing blueprint's systems.
     *
     * @return array<string, array{x: float, y: float}>
     */
    public function assignPositionsFromBlueprint(Blueprint $blueprint): array
    {
        $blueprint->load(['systems', 'dependencies']);

        $dependsOnBySlug = [];

        foreach ($blueprint->systems as $system) {
            $dependsOnBySlug[$system->slug] = [];
        }

        foreach ($blueprint->dependencies as $dependency) {
            if ($dependency->relationship_type !== DependencyType::DependsOn) {
                continue;
            }

            $source = $blueprint->systems->firstWhere('id', $dependency->source_system_id);
            $target = $blueprint->systems->firstWhere('id', $dependency->target_system_id);

            if ($source === null || $target === null) {
                continue;
            }

            $dependsOnBySlug[$source->slug][] = $target->slug;
        }

        $definitions = $blueprint->systems
            ->sortBy('sort_order')
            ->map(fn (System $system): array => [
                'slug' => $system->slug,
                'category' => $system->category->value,
                'dependsOn' => array_values(array_unique($dependsOnBySlug[$system->slug] ?? [])),
            ])
            ->values()
            ->all();

        return $this->assignPositions($definitions);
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

    /**
     * @param  list<array{slug: string, category: string, dependsOn?: list<string>}>  $systemDefinitions
     * @param  list<string>  $slugs
     * @return array<string, list<string>>
     */
    private function buildDependsOnMap(array $systemDefinitions, array $slugs): array
    {
        $dependsOn = [];

        foreach ($systemDefinitions as $definition) {
            $dependsOn[$definition['slug']] = array_values(array_filter(
                $definition['dependsOn'] ?? [],
                fn (string $targetSlug): bool => in_array($targetSlug, $slugs, true)
                    && $targetSlug !== $definition['slug'],
            ));
        }

        return $dependsOn;
    }

    /**
     * @param  list<array{slug: string, category: string}>  $systemDefinitions
     * @param  array<string, list<string>>  $dependsOn
     * @param  list<string>  $slugs
     * @return array<string, int>
     */
    private function resolveLayers(array $systemDefinitions, array $dependsOn, array $slugs): array
    {
        $layers = [];
        $changed = true;

        while ($changed) {
            $changed = false;

            foreach ($slugs as $slug) {
                $deps = $dependsOn[$slug] ?? [];

                if ($deps === []) {
                    if (! array_key_exists($slug, $layers)) {
                        $layers[$slug] = 0;
                        $changed = true;
                    }

                    continue;
                }

                $maxDependencyLayer = -1;

                foreach ($deps as $dependencySlug) {
                    if (array_key_exists($dependencySlug, $layers)) {
                        $maxDependencyLayer = max($maxDependencyLayer, $layers[$dependencySlug]);
                    }
                }

                if ($maxDependencyLayer < 0) {
                    continue;
                }

                $nextLayer = $maxDependencyLayer + 1;

                if (($layers[$slug] ?? -1) < $nextLayer) {
                    $layers[$slug] = $nextLayer;
                    $changed = true;
                }
            }
        }

        $categoryOrder = config('graph.category_order', []);
        $categoryRank = array_flip($categoryOrder);

        foreach ($systemDefinitions as $definition) {
            if (array_key_exists($definition['slug'], $layers)) {
                continue;
            }

            $layers[$definition['slug']] = $categoryRank[$definition['category']] ?? count($categoryOrder);
        }

        return $layers;
    }

    /**
     * @param  list<array{slug: string, category: string}>  $systemDefinitions
     * @param  array<string, int>  $layers
     * @return array<int, list<string>>
     */
    private function groupByLayer(array $systemDefinitions, array $layers): array
    {
        $categoryOrder = config('graph.category_order', []);
        $categoryRank = array_flip($categoryOrder);
        $byLayer = [];

        foreach ($systemDefinitions as $definition) {
            $layer = $layers[$definition['slug']] ?? 0;
            $byLayer[$layer][] = $definition['slug'];
        }

        ksort($byLayer);

        foreach ($byLayer as &$layerSlugs) {
            usort($layerSlugs, function (string $leftSlug, string $rightSlug) use ($categoryRank, $systemDefinitions): int {
                $left = collect($systemDefinitions)->firstWhere('slug', $leftSlug);
                $right = collect($systemDefinitions)->firstWhere('slug', $rightSlug);
                $leftRank = $categoryRank[$left['category'] ?? ''] ?? 99;
                $rightRank = $categoryRank[$right['category'] ?? ''] ?? 99;

                if ($leftRank !== $rightRank) {
                    return $leftRank <=> $rightRank;
                }

                return strcmp($leftSlug, $rightSlug);
            });
        }

        return $byLayer;
    }
}
