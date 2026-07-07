<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class ProjectResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'templateSlug' => $this->template_slug,
            'name' => $this->name,
            'description' => $this->description,
            'frontendStack' => $this->frontend_stack?->value,
            'backendStack' => $this->backend_stack?->value,
            'databaseStack' => $this->database_stack?->value,
            'optionalFeatures' => $this->optional_features ?? [],
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
