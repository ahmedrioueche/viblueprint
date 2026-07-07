<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class DashboardResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'status' => $this->resource['status'],
            'userId' => $this->resource['userId'],
            'projectHealth' => $this->resource['projectHealth'] ?? [],
        ];
    }
}
