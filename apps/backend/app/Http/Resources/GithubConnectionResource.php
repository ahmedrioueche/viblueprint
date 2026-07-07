<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class GithubConnectionResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'connected' => (bool) ($this->resource['connected'] ?? false),
            'scopes' => $this->resource['scopes'] ?? [],
        ];
    }
}
