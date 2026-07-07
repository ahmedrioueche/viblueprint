<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

final class ProjectRepositoryResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'projectId' => $this->project_id,
            'githubRepoId' => $this->github_repo_id,
            'owner' => $this->owner,
            'name' => $this->name,
            'fullName' => $this->full_name,
            'defaultBranch' => $this->default_branch,
            'htmlUrl' => $this->html_url,
            'syncStatus' => $this->sync_status->value,
            'syncMessage' => $this->sync_message,
            'lastSyncedAt' => $this->last_synced_at?->toIso8601String(),
            'analysis' => $this->analysis,
        ];
    }
}
