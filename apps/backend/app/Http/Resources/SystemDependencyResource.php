<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class SystemDependencyResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sourceSystemId' => $this->source_system_id,
            'targetSystemId' => $this->target_system_id,
            'relationshipType' => $this->relationship_type->value,
        ];
    }
}
