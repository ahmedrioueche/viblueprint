<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class ProjectFromTemplateResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'project' => new ProjectResource($this->resource['project']),
            'blueprint' => new BlueprintStatusResource($this->resource['blueprint']),
        ];
    }
}
