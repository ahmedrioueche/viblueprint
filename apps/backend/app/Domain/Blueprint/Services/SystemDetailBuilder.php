<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Services;

use App\Domain\Blueprint\Models\System;

/**
 * Builds dependency and related-system payloads for system detail responses.
 */
final class SystemDetailBuilder
{
    public function enrich(System $system): System
    {
        $system->loadMissing([
            'blueprint.project',
            'progress',
            'outgoingDependencies.targetSystem',
            'incomingDependencies.sourceSystem',
        ]);

        $dependencies = $system->outgoingDependencies
            ->map(fn ($dependency) => [
                'id' => $dependency->targetSystem->id,
                'name' => $dependency->targetSystem->name,
                'relationshipType' => $dependency->relationship_type->value,
            ])
            ->values()
            ->all();

        $related = $system->incomingDependencies
            ->map(fn ($dependency) => [
                'id' => $dependency->sourceSystem->id,
                'name' => $dependency->sourceSystem->name,
                'relationshipType' => $dependency->relationship_type->value,
            ])
            ->values()
            ->all();

        $neighborIds = collect($dependencies)
            ->pluck('id')
            ->merge(collect($related)->pluck('id'))
            ->unique()
            ->values()
            ->all();

        $system->setAttribute('dependencyItems', $dependencies);
        $system->setAttribute('relatedItems', $related);
        $system->setAttribute('neighborIds', $neighborIds);

        return $system;
    }
}
