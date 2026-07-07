<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Services;

use App\Domain\Blueprint\Enums\DependencyType;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Progress\Enums\SystemProgressStatus;
use App\Domain\Prompt\Models\GeneratedPrompt;
use Illuminate\Support\Collection;

/**
 * Computes dependency-aware build order and next recommended system.
 */
final class BuildPlanService
{
    /**
     * @return array{
     *     blueprintId: int,
     *     version: int,
     *     nextSystem: ?array<string, mixed>,
     *     blockers: list<array<string, mixed>>,
     *     orderedSystems: list<array<string, mixed>>,
     *     allComplete: bool,
     * }
     */
    public function build(Blueprint $blueprint, int $userId): array
    {
        $blueprint->load([
            'systems' => fn ($query) => $query
                ->with([
                    'progress' => fn ($progress) => $progress->where('user_id', $userId),
                ])
                ->orderBy('sort_order'),
            'dependencies',
        ]);

        /** @var Collection<int, System> $systems */
        $systems = $blueprint->systems->values();

        $latestPrompts = GeneratedPrompt::query()
            ->where('user_id', $userId)
            ->whereIn('system_id', $systems->pluck('id'))
            ->orderByDesc('id')
            ->get()
            ->unique('system_id')
            ->keyBy('system_id');

        $dependsOnMap = $this->buildDependsOnMap($blueprint, $systems);
        $orderedSystems = $this->topologicalSort($systems, $dependsOnMap);
        $next = $this->resolveNextSystem($orderedSystems, $dependsOnMap, $latestPrompts);

        return [
            'blueprintId' => $blueprint->id,
            'version' => $blueprint->version,
            'nextSystem' => $next['system'],
            'blockers' => $next['blockers'],
            'orderedSystems' => $orderedSystems
                ->map(fn (System $system): array => $this->summarizeSystem($system, $latestPrompts))
                ->values()
                ->all(),
            'allComplete' => $systems->every(
                fn (System $system): bool => in_array(
                    $this->progressStatus($system),
                    [SystemProgressStatus::Completed, SystemProgressStatus::Deferred],
                    true,
                ),
            ),
        ];
    }

    /**
     * @param  Collection<int, System>  $systems
     * @return array<int, list<int>>
     */
    private function buildDependsOnMap(Blueprint $blueprint, Collection $systems): array
    {
        $validIds = $systems->pluck('id')->all();
        $map = [];

        foreach ($systems as $system) {
            $map[$system->id] = [];
        }

        foreach ($blueprint->dependencies as $dependency) {
            if ($dependency->relationship_type !== DependencyType::DependsOn) {
                continue;
            }

            if (! in_array($dependency->source_system_id, $validIds, true)
                || ! in_array($dependency->target_system_id, $validIds, true)) {
                continue;
            }

            $map[$dependency->source_system_id][] = $dependency->target_system_id;
        }

        return $map;
    }

    /**
     * @param  Collection<int, System>  $systems
     * @param  array<int, list<int>>  $dependsOnMap
     * @return Collection<int, System>
     */
    private function topologicalSort(Collection $systems, array $dependsOnMap): Collection
    {
        $inDegree = [];

        foreach ($systems as $system) {
            $inDegree[$system->id] = count($dependsOnMap[$system->id] ?? []);
        }

        $queue = $systems
            ->filter(fn (System $system): bool => ($inDegree[$system->id] ?? 0) === 0)
            ->sortBy('sort_order')
            ->values();

        $ordered = collect();

        while ($queue->isNotEmpty()) {
            /** @var System $current */
            $current = $queue->shift();
            $ordered->push($current);

            foreach ($systems as $system) {
                if (! in_array($current->id, $dependsOnMap[$system->id] ?? [], true)) {
                    continue;
                }

                $inDegree[$system->id]--;

                if ($inDegree[$system->id] === 0) {
                    $queue->push($system);
                    $queue = $queue->sortBy('sort_order')->values();
                }
            }
        }

        if ($ordered->count() < $systems->count()) {
            return $systems->sortBy('sort_order')->values();
        }

        return $ordered->values();
    }

    /**
     * @param  Collection<int, System>  $orderedSystems
     * @param  array<int, list<int>>  $dependsOnMap
     * @param  Collection<int, GeneratedPrompt>  $latestPrompts
     * @return array{system: ?array<string, mixed>, blockers: list<array<string, mixed>>}
     */
    private function resolveNextSystem(
        Collection $orderedSystems,
        array $dependsOnMap,
        Collection $latestPrompts,
    ): array {
        $unblocked = [];

        foreach ($orderedSystems as $system) {
            if (in_array($this->progressStatus($system), [SystemProgressStatus::Completed, SystemProgressStatus::Deferred], true)) {
                continue;
            }

            $blockers = $this->incompleteDependencies($system, $orderedSystems, $dependsOnMap);

            if ($blockers === []) {
                $unblocked[] = $system;
            }
        }

        if ($unblocked !== []) {
            $inProgress = collect($unblocked)->first(
                fn (System $system): bool => $this->progressStatus($system) === SystemProgressStatus::InProgress,
            );

            $next = $inProgress ?? $unblocked[0];

            return [
                'system' => $this->summarizeSystem($next, $latestPrompts),
                'blockers' => [],
            ];
        }

        foreach ($orderedSystems as $system) {
            if (in_array($this->progressStatus($system), [SystemProgressStatus::Completed, SystemProgressStatus::Deferred], true)) {
                continue;
            }

            $blockers = $this->incompleteDependencies($system, $orderedSystems, $dependsOnMap);

            if ($blockers !== []) {
                return [
                    'system' => $this->summarizeSystem($system, $latestPrompts),
                    'blockers' => $blockers,
                ];
            }
        }

        return [
            'system' => null,
            'blockers' => [],
        ];
    }

    /**
     * @param  Collection<int, System>  $orderedSystems
     * @param  array<int, list<int>>  $dependsOnMap
     * @return list<array<string, mixed>>
     */
    private function incompleteDependencies(
        System $system,
        Collection $orderedSystems,
        array $dependsOnMap,
    ): array {
        $blockers = [];

        foreach ($dependsOnMap[$system->id] ?? [] as $targetId) {
            /** @var System|null $target */
            $target = $orderedSystems->firstWhere('id', $targetId);

            if ($target === null) {
                continue;
            }

            if ($this->progressStatus($target) !== SystemProgressStatus::Completed
                && $this->progressStatus($target) !== SystemProgressStatus::Deferred) {
                $blockers[] = $this->summarizeSystem($target, collect());
            }
        }

        return $blockers;
    }

    /**
     * @param  Collection<int, GeneratedPrompt>  $latestPrompts
     * @return array<string, mixed>
     */
    private function summarizeSystem(System $system, Collection $latestPrompts): array
    {
        $prompt = $latestPrompts->get($system->id);

        return [
            'id' => $system->id,
            'slug' => $system->slug,
            'name' => $system->name,
            'category' => $system->category->value,
            'progress' => [
                'status' => $this->progressStatus($system)->value,
                'notes' => $system->progress?->notes,
            ],
            'latestPrompt' => $prompt !== null ? [
                'content' => $prompt->content,
                'implementationPath' => $prompt->implementation_path?->value ?? 'mvp',
            ] : null,
        ];
    }

    private function progressStatus(System $system): SystemProgressStatus
    {
        return $system->progress?->status ?? SystemProgressStatus::NotStarted;
    }
}
