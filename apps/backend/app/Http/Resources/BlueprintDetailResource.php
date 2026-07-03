<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class BlueprintDetailResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'projectId' => $this->project_id,
            'version' => $this->version,
            'status' => $this->status->value,
            'statusMessage' => $this->status_message,
            'generatedAt' => $this->generated_at?->toIso8601String(),
            'systems' => SystemSummaryResource::collection($this->whenLoaded('systems')),
            'dependencies' => SystemDependencyResource::collection($this->whenLoaded('dependencies')),
        ];
    }
}
