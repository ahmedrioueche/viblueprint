<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class ArchitectureGraphResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'blueprintId' => $this->resource['blueprintId'],
            'projectId' => $this->resource['projectId'],
            'version' => $this->resource['version'],
            'status' => $this->resource['status'],
            'statusMessage' => $this->resource['statusMessage'] ?? null,
            'pollUrl' => $this->resource['pollUrl'] ?? null,
            'nodes' => $this->resource['nodes'],
            'edges' => $this->resource['edges'],
            'meta' => $this->resource['meta'],
        ];
    }
}
