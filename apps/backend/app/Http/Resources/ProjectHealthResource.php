<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class ProjectHealthResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'projectId' => $this->resource['projectId'],
            'blueprintId' => $this->resource['blueprintId'],
            'version' => $this->resource['version'],
            'score' => $this->resource['score'],
            'grade' => $this->resource['grade'],
            'issues' => $this->resource['issues'],
        ];
    }
}
