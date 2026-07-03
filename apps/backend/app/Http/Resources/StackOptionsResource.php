<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class StackOptionsResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'frontend' => $this->resource['frontend'],
            'backend' => $this->resource['backend'],
            'database' => $this->resource['database'],
            'optionalFeatures' => $this->resource['optionalFeatures'],
        ];
    }
}
