<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class SystemSummaryResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'category' => $this->category->value,
            'position' => [
                'x' => $this->position_x,
                'y' => $this->position_y,
            ],
            'progress' => [
                'status' => $this->progress?->status?->value ?? 'not_started',
                'notes' => $this->progress?->notes,
            ],
        ];
    }
}
