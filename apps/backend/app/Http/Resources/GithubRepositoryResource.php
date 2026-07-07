<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class GithubRepositoryResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'owner' => $this->resource['owner'],
            'name' => $this->resource['name'],
            'fullName' => $this->resource['fullName'],
            'description' => $this->resource['description'],
            'defaultBranch' => $this->resource['defaultBranch'],
            'htmlUrl' => $this->resource['htmlUrl'],
            'private' => $this->resource['private'],
            'updatedAt' => $this->resource['updatedAt'],
        ];
    }
}
