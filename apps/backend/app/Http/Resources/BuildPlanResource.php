<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class BuildPlanResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'blueprintId' => $this->resource['blueprintId'],
            'version' => $this->resource['version'],
            'nextSystem' => $this->resource['nextSystem'],
            'blockers' => $this->resource['blockers'],
            'orderedSystems' => $this->resource['orderedSystems'],
            'allComplete' => $this->resource['allComplete'],
        ];
    }
}
