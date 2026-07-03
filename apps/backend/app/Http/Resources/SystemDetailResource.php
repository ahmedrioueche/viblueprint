<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class SystemDetailResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'category' => $this->category->value,
            'what' => $this->what,
            'why' => $this->why,
            'when' => $this->when,
            'connections' => $this->connections,
            'implementation' => $this->implementation,
            'position' => [
                'x' => $this->position_x,
                'y' => $this->position_y,
            ],
            'dependencies' => $this->resource->getAttribute('dependencyItems') ?? [],
            'relatedSystems' => $this->resource->getAttribute('relatedItems') ?? [],
            'progress' => [
                'status' => $this->progress?->status?->value ?? 'not_started',
                'notes' => $this->progress?->notes,
            ],
        ];
    }
}
