<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class SharedProjectResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'project' => $this->resource['project'],
            'graph' => (new ArchitectureGraphResource($this->resource['graph']))->resolve(),
            'readOnly' => $this->resource['readOnly'],
        ];
    }
}
