<?php

declare(strict_types=1);

namespace App\Domain\Project\Models;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Project\Enums\BackendStack;
use App\Domain\Project\Enums\DatabaseStack;
use App\Domain\Project\Enums\FrontendStack;
use App\Domain\Project\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Builder;
use App\Models\User;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'status',
    'template_slug',
    'name',
    'description',
    'frontend_stack',
    'backend_stack',
    'database_stack',
    'optional_features',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'frontend_stack' => FrontendStack::class,
            'backend_stack' => BackendStack::class,
            'database_stack' => DatabaseStack::class,
            'optional_features' => 'array',
        ];
    }

    /**
     * @param  Builder<Project>  $query
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::Draft);
    }

    /**
     * @param  Builder<Project>  $query
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::Active);
    }

    public function isDraft(): bool
    {
        return $this->status === ProjectStatus::Draft;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function blueprints(): HasMany
    {
        return $this->hasMany(Blueprint::class)->orderByDesc('version');
    }

    public function repository(): HasOne
    {
        return $this->hasOne(\App\Domain\Repository\Models\ProjectRepository::class);
    }

    protected static function newFactory(): ProjectFactory
    {
        return ProjectFactory::new();
    }
}
