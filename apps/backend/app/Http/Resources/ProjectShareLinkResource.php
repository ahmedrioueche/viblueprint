<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class ProjectShareLinkResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

        return [
            'id' => $this->id,
            'token' => $this->token,
            'url' => $frontendUrl.'/share/'.$this->token,
            'expiresAt' => $this->expires_at?->toIso8601String(),
            'revokedAt' => $this->revoked_at?->toIso8601String(),
            'isActive' => $this->resource->isActive(),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
