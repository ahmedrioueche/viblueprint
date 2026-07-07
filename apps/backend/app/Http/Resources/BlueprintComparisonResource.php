<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class BlueprintComparisonResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'from' => $this->resource['from'],
            'to' => $this->resource['to'],
            'summary' => $this->resource['summary'],
            'added' => $this->resource['added'],
            'removed' => $this->resource['removed'],
            'changed' => $this->resource['changed'],
            'unchanged' => $this->resource['unchanged'],
        ];
    }
}
