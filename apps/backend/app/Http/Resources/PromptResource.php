<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class PromptResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'systemId' => $this->system_id,
            'implementationPath' => $this->implementation_path,
            'content' => $this->content,
            'stackContext' => $this->stack_context,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
