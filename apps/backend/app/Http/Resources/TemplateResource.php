<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class TemplateResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->resource['slug'],
            'name' => $this->resource['name'],
            'description' => $this->resource['description'],
            'icon' => $this->resource['icon'],
            'frontendStack' => $this->resource['frontendStack'],
            'backendStack' => $this->resource['backendStack'],
            'databaseStack' => $this->resource['databaseStack'],
            'frontendStackLabel' => $this->resource['frontendStackLabel'],
            'backendStackLabel' => $this->resource['backendStackLabel'],
            'databaseStackLabel' => $this->resource['databaseStackLabel'],
            'optionalFeatures' => $this->resource['optionalFeatures'],
            'suggestedSystems' => $this->resource['suggestedSystems'],
            'featured' => $this->resource['featured'] ?? false,
            'curator' => $this->resource['curator'] ?? 'ViBlueprint',
            'category' => $this->resource['category'] ?? 'general',
        ];
    }
}
