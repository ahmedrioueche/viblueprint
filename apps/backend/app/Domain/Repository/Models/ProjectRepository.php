<?php

declare(strict_types=1);

namespace App\Domain\Repository\Models;

use App\Domain\Project\Models\Project;
use App\Domain\Repository\Enums\RepositorySyncStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'user_id',
    'github_repo_id',
    'owner',
    'name',
    'full_name',
    'default_branch',
    'html_url',
    'sync_status',
    'sync_message',
    'last_synced_at',
    'analysis',
])]
class ProjectRepository extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'github_repo_id' => 'integer',
            'sync_status' => RepositorySyncStatus::class,
            'last_synced_at' => 'datetime',
            'analysis' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
