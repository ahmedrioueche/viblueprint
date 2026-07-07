<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Services;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Blueprint\Models\SystemDependency;
use Illuminate\Support\Collection;

/**
 * Builds a canvas-optimized architecture graph view from a blueprint.
 */
final class GraphViewBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(
        Blueprint $blueprint,
        ?int $userId = null,
        ?string $categoryFilter = null,
        ?string $progressFilter = null,
        array $repoStatusBySystemId = [],
    ): array {
        $blueprint->loadMissing('project');

        if ($blueprint->status === BlueprintStatus::Failed) {
            return $this->emptyGraphPayload($blueprint, BlueprintStatus::Failed->value, $blueprint->status_message);
        }

        $blueprint->load([
            'systems' => fn ($query) => $query->with([
                'progress' => fn ($progress) => $progress->when(
                    $userId !== null,
                    fn ($progressQuery) => $progressQuery->where('user_id', $userId),
                ),
            ]),
            'dependencies',
        ]);

        $systems = $this->filterSystems($blueprint->systems, $categoryFilter, $progressFilter);
        $visibleIds = $systems->pluck('id')->all();

        $incomingCounts = $this->countByTarget($blueprint->dependencies, $visibleIds);
        $outgoingCounts = $this->countBySource($blueprint->dependencies, $visibleIds);

        $nodes = $systems
            ->map(fn (System $system): array => $this->mapNode(
                $system,
                $outgoingCounts[$system->id] ?? 0,
                $incomingCounts[$system->id] ?? 0,
                $repoStatusBySystemId[$system->id] ?? null,
            ))
            ->values()
            ->all();

        $edges = $blueprint->dependencies
            ->filter(fn (SystemDependency $dependency): bool => in_array($dependency->source_system_id, $visibleIds, true)
                && in_array($dependency->target_system_id, $visibleIds, true))
            ->map(fn (SystemDependency $dependency): array => [
                'id' => $dependency->id,
                'sourceSystemId' => $dependency->source_system_id,
                'targetSystemId' => $dependency->target_system_id,
                'relationshipType' => $dependency->relationship_type->value,
            ])
            ->values()
            ->all();

        return [
            'blueprintId' => $blueprint->id,
            'projectId' => $blueprint->project_id,
            'version' => $blueprint->version,
            'status' => $blueprint->status->value,
            'statusMessage' => $blueprint->status_message,
            'nodes' => $nodes,
            'edges' => $edges,
            'meta' => [
                'nodeCount' => count($nodes),
                'edgeCount' => count($edges),
                'bounds' => $this->computeBounds($nodes),
                'categories' => $this->categoryMeta(),
                'repositoryLinked' => $repoStatusBySystemId !== [],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function generatingPayload(Blueprint $blueprint): array
    {
        $blueprint->loadMissing('project');

        return [
            'blueprintId' => $blueprint->id,
            'projectId' => $blueprint->project_id,
            'version' => $blueprint->version,
            'status' => 'generating',
            'statusMessage' => null,
            'pollUrl' => '/api/v1/blueprints/'.$blueprint->id.'/status',
            'nodes' => [],
            'edges' => [],
            'meta' => [
                'nodeCount' => 0,
                'edgeCount' => 0,
                'bounds' => null,
                'categories' => $this->categoryMeta(),
            ],
        ];
    }

    /**
     * @param  Collection<int, System>  $systems
     * @return Collection<int, System>
     */
    private function filterSystems(Collection $systems, ?string $categoryFilter, ?string $progressFilter): Collection
    {
        return $systems
            ->when($categoryFilter !== null && $categoryFilter !== '', function (Collection $collection) use ($categoryFilter): Collection {
                return $collection->filter(
                    fn (System $system): bool => $system->category->value === $categoryFilter,
                );
            })
            ->when($progressFilter !== null && $progressFilter !== '', function (Collection $collection) use ($progressFilter): Collection {
                return $collection->filter(function (System $system) use ($progressFilter): bool {
                    $status = $system->progress?->status?->value ?? 'not_started';

                    return $status === $progressFilter;
                });
            })
            ->values();
    }

    /**
     * @param  list<int>  $visibleIds
     * @return array<int, int>
     */
    private function countBySource(Collection $dependencies, array $visibleIds): array
    {
        $counts = [];

        foreach ($dependencies as $dependency) {
            if (! in_array($dependency->source_system_id, $visibleIds, true)
                || ! in_array($dependency->target_system_id, $visibleIds, true)) {
                continue;
            }

            $counts[$dependency->source_system_id] = ($counts[$dependency->source_system_id] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @param  list<int>  $visibleIds
     * @return array<int, int>
     */
    private function countByTarget(Collection $dependencies, array $visibleIds): array
    {
        $counts = [];

        foreach ($dependencies as $dependency) {
            if (! in_array($dependency->source_system_id, $visibleIds, true)
                || ! in_array($dependency->target_system_id, $visibleIds, true)) {
                continue;
            }

            $counts[$dependency->target_system_id] = ($counts[$dependency->target_system_id] ?? 0) + 1;
        }

        return $counts;
    }

    private function mapNode(
        System $system,
        int $outgoingCount,
        int $incomingCount,
        ?string $repoStatus = null,
    ): array {
        return [
            'id' => $system->id,
            'slug' => $system->slug,
            'name' => $system->name,
            'category' => $system->category->value,
            'position' => [
                'x' => $system->position_x,
                'y' => $system->position_y,
            ],
            'progress' => [
                'status' => $system->progress?->status?->value ?? 'not_started',
                'notes' => $system->progress?->notes,
            ],
            'repoStatus' => $repoStatus,
            'outgoingCount' => $outgoingCount,
            'incomingCount' => $incomingCount,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return array{minX: float, minY: float, maxX: float, maxY: float}|null
     */
    private function computeBounds(array $nodes): ?array
    {
        if ($nodes === []) {
            return null;
        }

        $xs = array_map(fn (array $node): float => (float) $node['position']['x'], $nodes);
        $ys = array_map(fn (array $node): float => (float) $node['position']['y'], $nodes);

        return [
            'minX' => min($xs),
            'minY' => min($ys),
            'maxX' => max($xs),
            'maxY' => max($ys),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function categoryMeta(): array
    {
        $labels = __('graph.categories');
        $order = config('graph.category_order', []);

        return array_map(
            fn (string $value): array => [
                'value' => $value,
                'label' => $labels[$value]['label'] ?? $value,
            ],
            $order,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyGraphPayload(Blueprint $blueprint, string $status, ?string $statusMessage): array
    {
        return [
            'blueprintId' => $blueprint->id,
            'projectId' => $blueprint->project_id,
            'version' => $blueprint->version,
            'status' => $status,
            'statusMessage' => $statusMessage,
            'nodes' => [],
            'edges' => [],
            'meta' => [
                'nodeCount' => 0,
                'edgeCount' => 0,
                'bounds' => null,
                'categories' => $this->categoryMeta(),
            ],
        ];
    }
}
