<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Services;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Enums\DependencyType;
use App\Domain\Blueprint\Enums\SystemCategory;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Progress\Enums\SystemProgressStatus;
use App\Domain\Project\Models\Project;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Rule-based architecture health scoring for a project's latest blueprint.
 */
final class ArchitectureHealthService
{
    /**
     * @return array{score: int, grade: string, issues: list<array<string, mixed>>}
     */
    public function assess(Project $project, Blueprint $blueprint, int $userId): array
    {
        $blueprint->load([
            'systems' => fn ($query) => $query->with([
                'progress' => fn ($progress) => $progress->where('user_id', $userId),
            ]),
            'dependencies',
        ]);

        /** @var Collection<int, \App\Domain\Blueprint\Models\System> $systems */
        $systems = $blueprint->systems->values();
        $issues = [];

        if ($blueprint->status !== BlueprintStatus::Completed) {
            $issues[] = $this->issue(
                'blueprint_not_ready',
                'medium',
                'Blueprint is not completed yet — health checks may change after generation finishes.',
            );
        }

        if ($systems->isEmpty()) {
            $issues[] = $this->issue(
                'empty_blueprint',
                'high',
                'Blueprint has no systems yet.',
            );

            return $this->finalize($issues);
        }

        $features = $project->optional_features ?? [];
        $dependsOnMap = $this->buildDependsOnMap($blueprint, $systems);

        if (in_array('authentication', $features, true) && ! $this->hasMatchingSystem($systems, ['auth', 'authentication', 'login'])) {
            $issues[] = $this->issue(
                'missing_authentication',
                'high',
                'Authentication is enabled but no auth system appears in the blueprint.',
            );
        }

        if (in_array('payments', $features, true) && ! $this->hasMatchingSystem($systems, ['payment', 'billing', 'stripe', 'checkout'])) {
            $issues[] = $this->issue(
                'missing_payments',
                'high',
                'Payments are enabled but no billing or payment system appears in the blueprint.',
            );
        }

        if (! $systems->contains(fn ($system): bool => $system->category === SystemCategory::Database)
            && ! $this->hasMatchingSystem($systems, ['database', 'postgres', 'mysql', 'sql'])) {
            $issues[] = $this->issue(
                'missing_database',
                'medium',
                'No database system is defined — most apps need persistent storage.',
            );
        }

        if (($this->hasAsyncFeatures($features)) && ! $this->hasMatchingSystem($systems, ['queue', 'worker', 'job', 'redis', 'notification'])) {
            $issues[] = $this->issue(
                'async_without_workers',
                'medium',
                'Realtime or notifications are enabled but no queue/worker system is present.',
            );
        }

        $orphans = $systems->filter(function ($system) use ($dependsOnMap, $systems): bool {
            if ($systems->count() <= 1) {
                return false;
            }

            $incoming = $this->incomingCount($system->id, $dependsOnMap, $systems);
            $outgoing = count($dependsOnMap[$system->id] ?? []);

            return $incoming === 0 && $outgoing === 0;
        });

        foreach ($orphans as $orphan) {
            $issues[] = $this->issue(
                'orphan_system',
                'low',
                sprintf('"%s" has no dependency relationships — it may be disconnected from the build order.', $orphan->name),
                $orphan->id,
                $orphan->slug,
            );
        }

        if ($this->hasDependencyCycle($systems, $dependsOnMap)) {
            $issues[] = $this->issue(
                'dependency_cycle',
                'high',
                'Dependency cycle detected — some systems cannot be ordered cleanly.',
            );
        }

        if ($this->hasNoEntryPoint($systems, $dependsOnMap)) {
            $issues[] = $this->issue(
                'no_entry_point',
                'medium',
                'Every system depends on another — there is no clear starting point.',
            );
        }

        $stallIssue = $this->progressStallIssue($systems);

        if ($stallIssue !== null) {
            $issues[] = $stallIssue;
        }

        return $this->finalize($issues);
    }

    /**
     * @param  list<array<string, mixed>>  $issues
     * @return array{score: int, grade: string, issues: list<array<string, mixed>>}
     */
    private function finalize(array $issues): array
    {
        $penalty = 0;

        foreach ($issues as $issue) {
            $penalty += match ($issue['severity']) {
                'high' => 15,
                'medium' => 10,
                'low' => 5,
                default => 5,
            };
        }

        $score = max(0, min(100, 100 - $penalty));

        return [
            'score' => $score,
            'grade' => $this->gradeForScore($score),
            'issues' => $issues,
        ];
    }

    private function gradeForScore(int $score): string
    {
        return match (true) {
            $score >= 90 => 'excellent',
            $score >= 75 => 'good',
            $score >= 55 => 'fair',
            default => 'needs_attention',
        };
    }

    /**
     * @param  Collection<int, \App\Domain\Blueprint\Models\System>  $systems
     * @param  list<string>  $needles
     */
    private function hasMatchingSystem(Collection $systems, array $needles): bool
    {
        return $systems->contains(function ($system) use ($needles): bool {
            $haystack = strtolower($system->slug.' '.$system->name);

            foreach ($needles as $needle) {
                if (str_contains($haystack, $needle)) {
                    return true;
                }
            }

            return false;
        });
    }

    /**
     * @param  list<string>  $features
     */
    private function hasAsyncFeatures(array $features): bool
    {
        return in_array('realtime', $features, true) || in_array('notifications', $features, true);
    }

    /**
     * @param  Collection<int, \App\Domain\Blueprint\Models\System>  $systems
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
     * @param  array<int, list<int>>  $dependsOnMap
     * @param  Collection<int, \App\Domain\Blueprint\Models\System>  $systems
     */
    private function incomingCount(int $systemId, array $dependsOnMap, Collection $systems): int
    {
        $count = 0;

        foreach ($systems as $system) {
            if (in_array($systemId, $dependsOnMap[$system->id] ?? [], true)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  Collection<int, \App\Domain\Blueprint\Models\System>  $systems
     * @param  array<int, list<int>>  $dependsOnMap
     */
    private function hasDependencyCycle(Collection $systems, array $dependsOnMap): bool
    {
        $inDegree = [];

        foreach ($systems as $system) {
            $inDegree[$system->id] = count($dependsOnMap[$system->id] ?? []);
        }

        $queue = $systems->filter(fn ($system): bool => ($inDegree[$system->id] ?? 0) === 0)->values();
        $visited = 0;

        while ($queue->isNotEmpty()) {
            /** @var \App\Domain\Blueprint\Models\System $current */
            $current = $queue->shift();
            $visited++;

            foreach ($systems as $system) {
                if (! in_array($current->id, $dependsOnMap[$system->id] ?? [], true)) {
                    continue;
                }

                $inDegree[$system->id]--;

                if ($inDegree[$system->id] === 0) {
                    $queue->push($system);
                }
            }
        }

        return $visited < $systems->count();
    }

    /**
     * @param  Collection<int, \App\Domain\Blueprint\Models\System>  $systems
     * @param  array<int, list<int>>  $dependsOnMap
     */
    private function hasNoEntryPoint(Collection $systems, array $dependsOnMap): bool
    {
        if ($systems->count() <= 1) {
            return false;
        }

        foreach ($systems as $system) {
            if (($dependsOnMap[$system->id] ?? []) === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  Collection<int, \App\Domain\Blueprint\Models\System>  $systems
     * @return array<string, mixed>|null
     */
    private function progressStallIssue(Collection $systems): ?array
    {
        $completed = $systems->filter(
            fn ($system): bool => ($system->progress?->status ?? SystemProgressStatus::NotStarted) === SystemProgressStatus::Completed,
        );

        if ($completed->count() === $systems->count()) {
            return null;
        }

        $latestUpdate = $systems
            ->map(fn ($system) => $system->progress?->updated_at)
            ->filter()
            ->max();

        if ($latestUpdate === null) {
            return $this->issue(
                'progress_not_started',
                'low',
                'No implementation progress recorded yet — pick a system and start building.',
            );
        }

        if (Carbon::parse($latestUpdate)->lt(now()->subDays(14))) {
            return $this->issue(
                'progress_stalled',
                'low',
                'No progress updates in the last 14 days.',
            );
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function issue(
        string $code,
        string $severity,
        string $message,
        ?int $systemId = null,
        ?string $systemSlug = null,
    ): array {
        return [
            'code' => $code,
            'severity' => $severity,
            'message' => $message,
            'systemId' => $systemId,
            'systemSlug' => $systemSlug,
        ];
    }
}
