<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class DemoBlueprintResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'project' => $this->resource['project'],
            'graph' => $this->resource['graph'],
            'systems' => $this->resource['systems'],
        ];
    }
}
