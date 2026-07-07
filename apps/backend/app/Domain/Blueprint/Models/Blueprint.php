<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Models;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Project\Models\Project;
use Database\Factories\BlueprintFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id',
    'version',
    'status',
    'status_message',
    'generated_at',
    'is_reference',
])]
class Blueprint extends Model
{
    /** @use HasFactory<BlueprintFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BlueprintStatus::class,
            'generated_at' => 'datetime',
            'is_reference' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function systems(): HasMany
    {
        return $this->hasMany(System::class)->orderBy('sort_order');
    }

    public function dependencies(): HasMany
    {
        return $this->hasMany(SystemDependency::class);
    }

    protected static function newFactory(): BlueprintFactory
    {
        return BlueprintFactory::new();
    }
}
