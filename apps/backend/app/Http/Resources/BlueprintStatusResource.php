<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class BlueprintStatusResource extends ApiResource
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
            'createdAt' => $this->created_at?->toIso8601String(),
            'isReference' => (bool) $this->is_reference,
        ];
    }
}
